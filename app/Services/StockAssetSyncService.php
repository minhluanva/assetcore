<?php

namespace App\Services;

use App\Helpers\AssetStatusResolver;
use App\Models\Asset;
use App\Models\AssetStatus;
use App\Models\Assignment;
use App\Models\AssignmentStatus;
use App\Models\Hardware;
use App\Models\HardwareType;
use App\Models\Lifecycle;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WarehouseInbound;
use App\Models\WarehouseOutbound;
use App\Observers\AssetObserver;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAssetSyncService
{
    public function resolveLatestInbound(int $peripheralTypeId, ?int $materialId): ?WarehouseInbound
    {
        return WarehouseInbound::query()
            ->where('peripheral_type_id', $peripheralTypeId)
            ->when($materialId !== null, fn ($q) => $q->where('material_id', $materialId))
            ->orderByDesc('warehouse_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param iterable<int, WarehouseOutbound> $outbounds
     * @return array<int, int> map [outbound_id => created_asset_count]
     */
    public function getCreatedCountsByOutbound(iterable $outbounds): array
    {
        $ids = collect($outbounds)->pluck('id')->filter()->unique()->values()->all();
        if (empty($ids)) {
            return [];
        }

        return Asset::query()
            ->whereIn('warehouse_outbound_id', $ids)
            ->selectRaw('warehouse_outbound_id, COUNT(*) as total')
            ->groupBy('warehouse_outbound_id')
            ->pluck('total', 'warehouse_outbound_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /**
     * @param iterable<int, WarehouseOutbound> $outbounds
     */
    public function remainingSlots(iterable $outbounds): int
    {
        $list = collect($outbounds)->filter(fn ($ob) => $ob->status === WarehouseOutbound::STATUS_ACTIVE);
        if ($list->isEmpty()) {
            return 0;
        }

        $counts = $this->getCreatedCountsByOutbound($list);
        $remaining = 0;

        foreach ($list as $ob) {
            $used = (int) ($counts[$ob->id] ?? 0);
            $remaining += max(0, (int) $ob->quantity - $used);
        }

        return $remaining;
    }

    /**
     * @param array<int, array<string, mixed>> $rawUnits
     * @return array<int, array{IS_Code: string, Asset_Code: ?string}>
     */
    public function validateUnits(array $rawUnits): array
    {
        $units = [];
        $seenAssetCodes = [];

        foreach ($rawUnits as $index => $row) {
            $isCode = trim((string) ($row['IS_Code'] ?? ''));
            $assetCodeRaw = trim((string) ($row['Asset_Code'] ?? ''));
            $assetCode = $assetCodeRaw !== '' ? $assetCodeRaw : null;

            if ($isCode === '') {
                throw ValidationException::withMessages([
                    'asset_units' => __('Row :row is missing IS Code.', ['row' => $index + 1]),
                ]);
            }

            if ($assetCode !== null) {
                $lower = mb_strtolower($assetCode);
                if (isset($seenAssetCodes[$lower])) {
                    throw ValidationException::withMessages([
                        'asset_units' => __('Duplicate Asset Code in batch: :code', ['code' => $assetCode]),
                    ]);
                }
                $seenAssetCodes[$lower] = $assetCode;
            }

            $units[] = [
                'IS_Code' => $isCode,
                'Asset_Code' => $assetCode,
            ];
        }

        if (empty($units)) {
            throw ValidationException::withMessages([
                'asset_units' => __('Please enter at least one device unit.'),
            ]);
        }

        if (!empty($seenAssetCodes)) {
            $existing = Asset::query()
                ->whereIn('Asset_Code', array_values($seenAssetCodes))
                ->pluck('Asset_Code')
                ->all();

            if (!empty($existing)) {
                throw ValidationException::withMessages([
                    'asset_units' => __('Asset Code already exists in system: :codes', [
                        'codes' => implode(', ', $existing),
                    ]),
                ]);
            }
        }

        return $units;
    }

    /**
     * Create tracked Hardware Assets + active Assignments from one or more WarehouseOutbound records.
     *
     * @param WarehouseOutbound|iterable<int, WarehouseOutbound> $outbounds
     * @param array<string, mixed> $payload
     * @return Collection<int, Asset>
     */
    public function createAssetsFromOutbounds(WarehouseOutbound|iterable $outbounds, array $payload): Collection
    {
        $outboundList = ($outbounds instanceof WarehouseOutbound
            ? collect([$outbounds])
            : collect($outbounds))
            ->filter(fn ($ob) => $ob instanceof WarehouseOutbound && $ob->status === WarehouseOutbound::STATUS_ACTIVE)
            ->sortBy('id')
            ->values();

        if ($outboundList->isEmpty()) {
            throw ValidationException::withMessages([
                'asset_units' => __('No active outbound records available to convert.'),
            ]);
        }

        $units = $this->validateUnits((array) ($payload['asset_units'] ?? []));

        return DB::transaction(function () use ($outboundList, $units, $payload): Collection {
            $existingCounts = $this->getCreatedCountsByOutbound($outboundList);
            $slotQueue = [];

            foreach ($outboundList as $ob) {
                $free = max(0, (int) $ob->quantity - (int) ($existingCounts[$ob->id] ?? 0));
                for ($i = 0; $i < $free; $i++) {
                    $slotQueue[] = $ob;
                }
            }

            if (count($units) > count($slotQueue)) {
                throw ValidationException::withMessages([
                    'asset_units' => __('Requested :need device(s), but only :avail unconverted outbound slot(s) remain.', [
                        'need' => count($units),
                        'avail' => count($slotQueue),
                    ]),
                ]);
            }

            /** @var WarehouseOutbound $first */
            $first = $outboundList->first();
            $first->loadMissing(['peripheralType', 'material', 'user.factory', 'inbound']);

            $pt = $first->peripheralType;
            $hwTypeId = (int) ($payload['asset_hardware_type'] ?? $pt?->default_hardware_type_id ?? 0);
            $hwType = HardwareType::find($hwTypeId);
            if (!$hwType) {
                throw ValidationException::withMessages([
                    'asset_hardware_type' => __('Please select a valid Hardware / Tool Type.'),
                ]);
            }

            $user = $first->user;
            $category = $hwType->category ?: HardwareType::CATEGORY_COMPUTER;
            $assignTarget = ($category === HardwareType::CATEGORY_COMPUTER)
                ? 'user'
                : ($payload['assign_target'] ?? 'user');

            $employeeId = ($assignTarget === 'department')
                ? null
                : (filled($user?->manv) ? (string) $user->manv : null);

            $assignedDept = filled($payload['assigned_department'] ?? null)
                ? trim((string) $payload['assigned_department'])
                : ($user?->department ?: ($first->department ?: null));

            $assignedLoc = ($category !== HardwareType::CATEGORY_COMPUTER && filled($payload['assigned_location'] ?? null))
                ? trim((string) $payload['assigned_location'])
                : null;

            $factoryId = !empty($payload['asset_factory_id'])
                ? (int) $payload['asset_factory_id']
                : ($user?->factory_id ?: null);

            $specs = filled($payload['asset_specifications'] ?? null)
                ? trim((string) $payload['asset_specifications'])
                : (string) ($first->material?->material_name ?? $pt?->peripherals_type ?? '');

            $latestInbound = $first->inbound ?: $this->resolveLatestInbound($first->peripheral_type_id, $first->material_id);
            $vendorId = !empty($payload['vendor_id'])
                ? (int) $payload['vendor_id']
                : ($latestInbound?->vendor_id ?: null);

            $pendingAssetStatusId = AssetStatus::findByEnglishName('Pending')?->id ?? 2;
            $activeAssignStatusId = AssignmentStatus::findByEnglishName('Active')?->id ?? 1;

            $lifecycleYears = (int) ($hwType->default_lifecycle ?: ($pt?->default_lifecycle ?: 0));
            $createdAssets = collect();

            foreach ($units as $idx => $unit) {
                /** @var WarehouseOutbound $ob */
                $ob = $slotQueue[$idx];
                $acqDate = Carbon::parse($ob->outbound_date ?: now())->toDateString();
                $retDate = $lifecycleYears > 0
                    ? Carbon::parse($acqDate)->addYears($lifecycleYears)->toDateString()
                    : null;

                $slipTag = $ob->warehouse_outbound ?: ('#' . $ob->id);
                $remarkText = filled($payload['remarks'] ?? null)
                    ? trim((string) $payload['remarks'])
                    : __('Issued from stock (:slip)', ['slip' => $slipTag]);

                $asset = Asset::create([
                    'asset_type' => 'hardware',
                    'asset_status' => $pendingAssetStatusId,
                    'factory_id' => $factoryId,
                    'warehouse_outbound_id' => $ob->id,
                    'department' => $assignedDept,
                    'area' => $assignedLoc,
                    'Asset_Code' => $unit['Asset_Code'],
                    'remarks' => $remarkText,
                ]);

                Hardware::create([
                    'asset_id' => $asset->id,
                    'hardware_type' => $hwType->id,
                    'IS_Code' => $unit['IS_Code'],
                    'Asset_Code' => $unit['Asset_Code'],
                    'specifications' => $specs !== '' ? $specs : null,
                    'warranty_expiration' => $retDate,
                    'remarks' => $remarkText,
                ]);

                Lifecycle::create([
                    'asset_id' => $asset->id,
                    'acquisition_date' => $acqDate,
                    'retirement_date' => $retDate,
                ]);

                $inboundForUnit = $ob->inbound ?: $latestInbound;
                if (!empty($vendorId)) {
                    Purchase::create([
                        'asset_id' => $asset->id,
                        'vendor_id' => $vendorId,
                        'purchase_order_no' => $inboundForUnit?->invoice_code ?: $inboundForUnit?->receipt_number,
                        'purchase_order_date' => $acqDate,
                        'purchase_order_amount' => (float) ($ob->unit_price ?: ($inboundForUnit?->unit_price ?: 0)),
                        'requestor' => $user?->name,
                    ]);
                }

                if ($employeeId !== null || filled($assignedDept) || filled($assignedLoc)) {
                    Assignment::create([
                        'asset_id' => $asset->id,
                        'employee_id' => $employeeId,
                        'assigned_department' => $assignedDept,
                        'assigned_location' => $assignedLoc,
                        'assignment_status' => $activeAssignStatusId,
                        'start_date' => $acqDate,
                        'end_date' => null,
                        'remarks' => $remarkText,
                    ]);
                }

                AssetStatusResolver::sync($asset);
                $createdAssets->push($asset->fresh(['hardware', 'factory', 'assetStatus']));
            }

            AssetObserver::flushCaches();

            return $createdAssets;
        });
    }
}
