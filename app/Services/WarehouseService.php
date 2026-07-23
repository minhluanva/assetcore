<?php

// app/Services/WarehouseService.php
namespace App\Services;

use App\Models\WarehouseInbound;
use App\Models\WarehouseOutbound;
use App\Models\PeripheralType;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class WarehouseService
{
    /**
     * Đơn giá bình quân gia quyền tại thời điểm hiện tại cho (peripheral_type_id, material_id).
     * Công thức: (Tổng giá trị nhập - Tổng giá trị đã xuất) / (Tổng SL nhập - Tổng SL đã xuất)
     */
    public function getAverageUnitPrice(int $peripheralTypeId, ?int $materialId): float
    {
        $inboundStats = WarehouseInbound::where('peripheral_type_id', $peripheralTypeId)
            ->when($materialId !== null, fn($q) => $q->where('material_id', $materialId))
            ->selectRaw('SUM(total_price) as total_value, SUM(quantity) as total_qty')
            ->first();

        $inboundValue = (float) ($inboundStats->total_value ?? 0);
        $inboundQty = (float) ($inboundStats->total_qty ?? 0);

        $outboundStats = WarehouseOutbound::active()
            ->where('peripheral_type_id', $peripheralTypeId)
            ->where(function ($q) use ($materialId) {
                if ($materialId !== null) {
                    $q->where('material_id', $materialId)
                        ->orWhereHas('inbound', fn($q2) => $q2->where('material_id', $materialId));
                } else {
                    $q->whereNull('material_id')->whereNotNull('inbound_id')
                        ->whereHas('inbound');
                }
            })
            ->selectRaw('SUM(quantity * unit_price) as total_value, SUM(quantity) as total_qty')
            ->first();

        $outboundValue = (float) ($outboundStats->total_value ?? 0);
        $outboundQty = (float) ($outboundStats->total_qty ?? 0);

        $remainingQty = $inboundQty - $outboundQty;
        if ($remainingQty <= 0) {
            return 0;
        }
        $remainingValue = $inboundValue - $outboundValue;
        return (float) ($remainingValue / $remainingQty);
    }

    /**
     * Gán thiết bị cho user với logic bình quân gia quyền (đơn giá trung bình).
     * Xuất 1 record với unit_price = đơn giá TB hiện tại, không gắn lô cụ thể.
     *
     * @param int $peripheral_type_id - Loại thiết bị
     * @param int|null $material_id - Material (nullable nếu không phân theo material)
     * @param int $quantity - Số lượng cần gán
     * @param int $user_id - ID của user
     * @param string $outbound_month - Tháng xuất (01/2025)
     * @param string|null $notes - Ghi chú
     *
     * @return array - Danh sách các record đã xuất (1 record)
     */
    public function assignToUserWithAverage(
        int $peripheral_type_id,
        ?int $material_id,
        int $quantity,
        int $user_id,
        string $outbound_month,
        ?string $notes = null,
        ?string $warehouse_outbound = null,
        Carbon|string|null $outbound_date = null
    ): array {
        PeripheralType::query()->findOrFail($peripheral_type_id);
        $user = User::query()->findOrFail($user_id);
        $department = $user->department ?? null;

        $available = WarehouseInbound::getAvailableStockByMaterial($peripheral_type_id, $material_id);
        if ($available < $quantity) {
            throw new Exception("Không đủ hàng trong kho. Cần: {$quantity}, tồn: {$available}");
        }

        $avgUnitPrice = $this->getAverageUnitPrice($peripheral_type_id, $material_id);

        $date = $outbound_date instanceof Carbon
            ? $outbound_date
            : ($outbound_date ? Carbon::parse($outbound_date) : now());

        $outbound = WarehouseOutbound::create([
            'peripheral_type_id' => $peripheral_type_id,
            'inbound_id' => null,
            'material_id' => $material_id,
            'warehouse_outbound' => $warehouse_outbound,
            'quantity' => $quantity,
            'unit_price' => round($avgUnitPrice, 2),
            'user_id' => $user_id,
            'department' => $department,
            'outbound_month' => $outbound_month,
            'outbound_date' => $date->toDateString(),
            'notes' => $notes,
        ]);

        $this->updateStockQuantity($peripheral_type_id);

        return [$outbound];
    }

    /**
     * @deprecated Dùng assignToUserWithAverage (bình quân gia quyền)
     * Gán thiết bị cho user với logic FIFO
     */
    public function assignToUserWithFIFO(
        int $peripheral_type_id,
        int $quantity,
        int $user_id,
        string $outbound_month,
        ?string $notes = null
    ): array {
        return $this->assignToUserWithAverage(
            $peripheral_type_id,
            null,
            $quantity,
            $user_id,
            $outbound_month,
            $notes
        );
    }

    /**
     * @deprecated Dùng distributeWithAverage (bình quân gia quyền)
     * Xuất hàng với logic FIFO
     */
    public function distributeWithFIFO(
        int $peripheral_type_id,
        int $quantity,
        string $department,
        string $outbound_month,
        ?string $notes = null
    ): array {
        $avgUnitPrice = $this->getAverageUnitPrice($peripheral_type_id, null);
        $available = WarehouseInbound::getAvailableStockByMaterial($peripheral_type_id, null);
        if ($available < $quantity) {
            throw new Exception("Không đủ hàng trong kho. Cần: {$quantity}, tồn: {$available}");
        }
        $outbound = WarehouseOutbound::create([
            'peripheral_type_id' => $peripheral_type_id,
            'inbound_id' => null,
            'material_id' => null,
            'quantity' => $quantity,
            'unit_price' => round($avgUnitPrice, 2),
            'department' => $department,
            'outbound_month' => $outbound_month,
            'outbound_date' => now()->toDateString(),
            'notes' => $notes,
        ]);
        $this->updateStockQuantity($peripheral_type_id);
        return [$outbound];
    }

    /**
     * Cập nhật số lượng tồn kho
     */
    /**
     * Cập nhật tồn kho (chỉ tính phiếu xuất active) vào peripherals_types.quantity_in_stock.
     */
    public function updateStockQuantity(int $peripheral_type_id): void
    {
        // 1. Update PeripheralType level (legacy/aggregate)
        $totalInbound = WarehouseInbound::where('peripheral_type_id', $peripheral_type_id)
            ->sum('quantity');

        $totalOutbound = WarehouseOutbound::active()
            ->where('peripheral_type_id', $peripheral_type_id)
            ->sum('quantity');

        PeripheralType::where('id', $peripheral_type_id)->update([
            'quantity_in_stock' => $totalInbound - $totalOutbound,
        ]);

        // 2. Update Material level (granular)
        $materials = \App\Models\Material::where('peripheral_type_id', $peripheral_type_id)->get();
        foreach ($materials as $material) {
            $inboundMat = WarehouseInbound::where('material_id', $material->id)->sum('quantity');
            $outboundMat = WarehouseOutbound::active()->where('material_id', $material->id)->sum('quantity');

            $material->update([
                'current_stock' => $inboundMat - $outboundMat
            ]);
        }
    }

    /**
     * Lấy chi phí xuất theo bộ phận và tháng
     */
    public function getOutboundCostByDepartmentMonth(
        ?string $month = null,
        ?string $department = null
    ): array {
        $locale = app()->getLocale();
        $query = WarehouseOutbound::active()
            ->join('peripherals_types', 'warehouse_outbound.peripheral_type_id', '=', 'peripherals_types.id')
            ->selectRaw("
                department,
                peripherals_types.peripherals_type as type_name,
                SUM(quantity) as total_qty,
                SUM(quantity * unit_price) as total_cost
            ");

        if ($month) {
            $query->where('outbound_month', $month);
        }

        if ($department) {
            $query->where('department', $department);
        }

        $results = $query->groupBy('department', 'type_name')->get();

        $final = [];
        foreach ($results as $row) {
            if (!isset($final[$row->department])) {
                $final[$row->department] = [
                    'items' => [],
                    'total_cost' => 0,
                ];
            }
            $final[$row->department]['items'][$row->type_name] = [
                'quantity' => (int) $row->total_qty,
                'cost' => (float) $row->total_cost,
            ];
            $final[$row->department]['total_cost'] += (float) $row->total_cost;
        }

        return $final;
    }

    /**
     * Lấy báo cáo tồn kho theo tháng
     */
    public function getStockReport(string $month): array
    {
        $locale = app()->getLocale();

        // Optimized Inbound Stats
        $inboundStats = WarehouseInbound::where('warehouse_month', $month)
            ->join('peripherals_types', 'warehouse_inbound.peripheral_type_id', '=', 'peripherals_types.id')
            ->selectRaw("
                peripherals_types.peripherals_type as type_name,
                SUM(quantity) as total_qty,
                SUM(total_price) as total_cost
            ")
            ->groupBy('type_name')
            ->get();

        // Optimized Outbound Stats
        $outboundStats = WarehouseOutbound::active()->where('outbound_month', $month)
            ->join('peripherals_types', 'warehouse_outbound.peripheral_type_id', '=', 'peripherals_types.id')
            ->selectRaw("
                peripherals_types.peripherals_type as type_name,
                warehouse_outbound.status,
                SUM(quantity) as total_qty,
        SUM(quantity * unit_price) as total_cost
    ")
            ->groupBy('type_name', 'warehouse_outbound.status')
            ->get();

        $report = [];

        foreach ($inboundStats as $stat) {
            $report[$stat->type_name] = [
                'inbound_qty' => (int) $stat->total_qty,
                'outbound_qty' => 0,
                'inbound_cost' => (float) $stat->total_cost,
                'outbound_cost' => 0,
            ];
        }

        foreach ($outboundStats as $stat) {
            if (!isset($report[$stat->type_name])) {
                $report[$stat->type_name] = [
                    'inbound_qty' => 0,
                    'outbound_qty' => 0,
                    'inbound_cost' => 0,
                    'outbound_cost' => 0,
                ];
            }
            $report[$stat->type_name]['outbound_qty'] += (int) $stat->total_qty;
            $report[$stat->type_name]['outbound_cost'] += (float) $stat->total_cost;
        }

        return $report;
    }
}