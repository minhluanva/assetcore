<?php

namespace App\Filament\Support;

use App\Filament\Resources\AssetResource\Forms\CommonFormComponents;
use App\Filament\Resources\AssignmentResource;
use App\Filament\Resources\MonitorResource;
use App\Filament\Resources\ToolResource;
use App\Models\DeviceLocation;
use App\Models\HardwareType;
use App\Models\Material;
use App\Models\PeripheralType;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WarehouseOutbound;
use App\Services\StockAssetSyncService;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Notifications\Notification;
use Filament\Tables;
use Illuminate\Support\Collection;

class StockAssetFormHelper
{
    public static function targetResourceUrl(?string $category): ?string
    {
        return match ($category) {
            HardwareType::CATEGORY_COMPUTER => AssignmentResource::getUrl('index'),
            HardwareType::CATEGORY_MONITOR => MonitorResource::getUrl('index'),
            HardwareType::CATEGORY_TOOL => ToolResource::getUrl('index'),
            default => null,
        };
    }

    public static function syncUnitsState(int $targetCount, callable $get, callable $set): void
    {
        $count = max(1, min(100, $targetCount));
        $current = array_values((array) ($get('asset_units') ?? []));
        $next = [];

        for ($i = 0; $i < $count; $i++) {
            $existing = $current[$i] ?? [];
            $next[] = [
                'IS_Code' => $existing['IS_Code'] ?? '',
                'Asset_Code' => $existing['Asset_Code'] ?? null,
            ];
        }

        $set('asset_units', $next);
    }

    public static function prefillFromSelection(
        mixed $peripheralTypeId,
        mixed $materialId,
        mixed $userId,
        mixed $quantity,
        callable $get,
        callable $set,
        bool $autoToggle = true
    ): void {
        $pt = $peripheralTypeId ? PeripheralType::find((int) $peripheralTypeId) : null;

        if (!$pt || !$pt->isTrackableAsset()) {
            if ($autoToggle) {
                $set('register_as_asset', false);
            }
            $set('asset_category', null);
            return;
        }

        if ($autoToggle) {
            $set('register_as_asset', true);
        }
        $set('asset_category', $pt->asset_category);

        if ($pt->default_hardware_type_id) {
            $set('asset_hardware_type', $pt->default_hardware_type_id);
        } else {
            $opts = HardwareType::getTypeIdsByCategory($pt->asset_category);
            $set('asset_hardware_type', $opts[0] ?? null);
        }

        if ($materialId) {
            $material = Material::find((int) $materialId);
            if ($material) {
                $set('asset_specifications', $material->material_name);
            }
            $inbound = app(StockAssetSyncService::class)->resolveLatestInbound((int) $peripheralTypeId, (int) $materialId);
            if ($inbound?->vendor_id) {
                $set('vendor_id', $inbound->vendor_id);
            }
        }

        if ($userId) {
            $user = User::find((int) $userId);
            if ($user) {
                if (empty($get('assigned_department'))) {
                    $set('assigned_department', $user->department);
                }
                if (empty($get('asset_factory_id')) && $user->factory_id) {
                    $set('asset_factory_id', $user->factory_id);
                }
            }
        }

        static::syncUnitsState(max(1, (int) ($quantity ?: 1)), $get, $set);
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    public static function buildRegistrationSchema(bool $isModalContext = false): array
    {
        $isVisible = fn (Forms\Get $get): bool => $isModalContext
            ? true
            : (!empty($get('asset_category')) && (bool) $get('register_as_asset'));

        $components = [];

        if (!$isModalContext) {
            $components[] = Forms\Components\Toggle::make('register_as_asset')
                ->label(__('Also register in Asset Management (No duplicate entry needed)'))
                ->helperText(__('Automatically creates tracked Computer / Monitor / Tool records assigned to this recipient right after Stock Out.'))
                ->default(false)
                ->live()
                ->visible(fn (Forms\Get $get): bool => !empty($get('asset_category')))
                ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                    if ($state) {
                        static::syncUnitsState(max(1, (int) ($get('quantity') ?: 1)), $get, $set);
                    }
                })
                ->columnSpanFull();
        }

        $components[] = Forms\Components\Hidden::make('asset_category');

        $components[] = Forms\Components\Section::make(__('Asset Management Registration'))
            ->icon('heroicon-o-cpu-chip')
            ->description(__('Pre-filled from Stock Out. You only need to confirm Factory and enter IS Code / Asset Code.'))
            ->visible($isVisible)
            ->columns(2)
            ->schema([
                Forms\Components\Select::make('asset_hardware_type')
                    ->label(__('Hardware / Tool Type'))
                    ->options(fn (Forms\Get $get) => $get('asset_category')
                        ? HardwareType::getOptionsByCategory((string) $get('asset_category'))
                        : HardwareType::orderBy('hardware_type')->pluck('hardware_type', 'id')->all())
                    ->required($isVisible)
                    ->searchable()
                    ->preload(),

                Forms\Components\Select::make('asset_factory_id')
                    ->label(__('Factory / Location'))
                    ->options(fn () => DeviceLocation::getSelectOptions())
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->placeholder(__('Select Factory / Location')),

                Forms\Components\TextInput::make('asset_specifications')
                    ->label(__('Device Name / Specs'))
                    ->required($isVisible)
                    ->maxLength(500)
                    ->columnSpanFull(),

                Forms\Components\Radio::make('assign_target')
                    ->label(__('Assign To'))
                    ->options([
                        'user' => __('Selected User'),
                        'department' => __('Department / Area (Shared)'),
                    ])
                    ->default('user')
                    ->inline()
                    ->live()
                    ->visible(fn (Forms\Get $get) => in_array($get('asset_category'), [
                        HardwareType::CATEGORY_MONITOR,
                        HardwareType::CATEGORY_TOOL,
                    ], true)),

                Forms\Components\Select::make('vendor_id')
                    ->label(__('Vendor (Auto from Stock In)'))
                    ->options(fn () => Vendor::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->nullable(),

                Forms\Components\TextInput::make('assigned_department')
                    ->label(__('Assigned Department'))
                    ->datalist(fn () => CommonFormComponents::getDepartmentDatalistOptions())
                    ->visible(fn (Forms\Get $get) => in_array($get('asset_category'), [
                        HardwareType::CATEGORY_MONITOR,
                        HardwareType::CATEGORY_TOOL,
                    ], true)),

                Forms\Components\TextInput::make('assigned_location')
                    ->label(__('Area / Position / Line'))
                    ->placeholder(__('e.g., Line 1, QC Desk, Meeting Room...'))
                    ->visible(fn (Forms\Get $get) => in_array($get('asset_category'), [
                        HardwareType::CATEGORY_MONITOR,
                        HardwareType::CATEGORY_TOOL,
                    ], true)),

                Forms\Components\Repeater::make('asset_units')
                    ->label(__('Device Codes (1 row per unit)'))
                    ->minItems(1)
                    ->defaultItems(1)
                    ->reorderable(false)
                    ->addable(false)
                    ->deletable($isModalContext)
                    ->columns(2)
                    ->columnSpanFull()
                    ->hintAction(
                        FormAction::make('generate_codes')
                            ->label(__('Auto-fill prefix codes'))
                            ->icon('heroicon-o-sparkles')
                            ->modalHeading(__('Generate Sequential Codes'))
                            ->modalWidth('md')
                            ->form([
                                Forms\Components\TextInput::make('is_prefix')
                                    ->label(__('IS Code Prefix'))
                                    ->placeholder('IS-DEV-')
                                    ->required(),
                                Forms\Components\TextInput::make('asset_prefix')
                                    ->label(__('Asset Code Prefix (Optional)'))
                                    ->placeholder('AST-2026-'),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('start_number')
                                            ->label(__('Start Number'))
                                            ->numeric()
                                            ->default(1)
                                            ->minValue(1)
                                            ->required(),
                                        Forms\Components\TextInput::make('pad_digits')
                                            ->label(__('Digits Padding'))
                                            ->numeric()
                                            ->default(2)
                                            ->minValue(1)
                                            ->maxValue(6)
                                            ->required(),
                                    ]),
                            ])
                            ->action(function (array $data, Forms\Components\Repeater $component): void {
                                $items = (array) ($component->getState() ?? []);
                                $isPrefix = trim((string) ($data['is_prefix'] ?? ''));
                                $assetPrefix = trim((string) ($data['asset_prefix'] ?? ''));
                                $seq = max(1, (int) ($data['start_number'] ?? 1));
                                $pad = max(1, (int) ($data['pad_digits'] ?? 2));

                                foreach ($items as $uuid => $row) {
                                    $num = str_pad((string) $seq, $pad, '0', STR_PAD_LEFT);
                                    $items[$uuid]['IS_Code'] = $isPrefix . $num;
                                    if ($assetPrefix !== '') {
                                        $items[$uuid]['Asset_Code'] = $assetPrefix . $num;
                                    }
                                    $seq++;
                                }

                                $component->state($items);
                            })
                    )
                    ->schema([
                        Forms\Components\TextInput::make('IS_Code')
                            ->label('IS Code')
                            ->placeholder('SN / IS-...')
                            ->required($isVisible),
                        Forms\Components\TextInput::make('Asset_Code')
                            ->label(__('Asset Code'))
                            ->placeholder(__('Leave blank = Pending'))
                            ->nullable(),
                    ]),
            ]);

        return $components;
    }

    /**
     * Resolve active WarehouseOutbound models for either a grouped table row or a single record.
     *
     * @return Collection<int, WarehouseOutbound>
     */
    public static function resolveOutboundsForRecord($record, bool $isGroupedRecord = true): Collection
    {
        if ($isGroupedRecord && !empty($record->outbound_ids)) {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string) $record->outbound_ids))));
            if (!empty($ids)) {
                return WarehouseOutbound::query()
                    ->with(['peripheralType', 'material', 'user.factory', 'inbound'])
                    ->where('status', WarehouseOutbound::STATUS_ACTIVE)
                    ->whereIn('id', $ids)
                    ->orderBy('id')
                    ->get();
            }
        }

        if ($record instanceof WarehouseOutbound && $record->id) {
            return collect([$record->loadMissing(['peripheralType', 'material', 'user.factory', 'inbound'])]);
        }

        return WarehouseOutbound::query()
            ->with(['peripheralType', 'material', 'user.factory', 'inbound'])
            ->where('status', WarehouseOutbound::STATUS_ACTIVE)
            ->where('peripheral_type_id', $record->peripheral_type_id)
            ->where('user_id', $record->user_id)
            ->where('outbound_month', $record->outbound_month)
            ->when($record->material_id ?? null, fn ($q) => $q->where('material_id', $record->material_id))
            ->orderBy('id')
            ->get();
    }

    public static function makeConvertAction(string $name = 'convert_to_assets', bool $isGroupedRecord = true): Tables\Actions\Action
    {
        return Tables\Actions\Action::make($name)
            ->label(__('Convert to Assets'))
            ->icon('heroicon-o-arrow-right-circle')
            ->color('primary')
            ->modalWidth('3xl')
            ->modalHeading(function ($record) use ($isGroupedRecord): string {
                $outbounds = static::resolveOutboundsForRecord($record, $isGroupedRecord);
                $rem = app(StockAssetSyncService::class)->remainingSlots($outbounds);
                return __('Convert Stock Out to Assets (:count remaining)', ['count' => $rem]);
            })
            ->visible(function ($record) use ($isGroupedRecord): bool {
                $cat = $isGroupedRecord
                    ? ($record->target_asset_category ?? null)
                    : ($record->peripheralType?->asset_category ?? null);

                if (empty($cat)) {
                    return false;
                }

                if ($isGroupedRecord && isset($record->total_quantity, $record->created_assets_count)) {
                    return ((int) $record->total_quantity - (int) $record->created_assets_count) > 0;
                }

                $outbounds = static::resolveOutboundsForRecord($record, $isGroupedRecord);
                return app(StockAssetSyncService::class)->remainingSlots($outbounds) > 0;
            })
            ->fillForm(function ($record) use ($isGroupedRecord): array {
                $outbounds = static::resolveOutboundsForRecord($record, $isGroupedRecord);
                $first = $outbounds->first();
                if (!$first) {
                    return [];
                }

                $service = app(StockAssetSyncService::class);
                $remaining = max(1, $service->remainingSlots($outbounds));
                $pt = $first->peripheralType;
                $cat = $pt?->asset_category;
                $hwTypeId = $pt?->default_hardware_type_id
                    ?: (HardwareType::getTypeIdsByCategory((string) $cat)[0] ?? null);
                $latestInbound = $first->inbound ?: $service->resolveLatestInbound($first->peripheral_type_id, $first->material_id);

                $units = [];
                for ($i = 0; $i < $remaining; $i++) {
                    $units[] = ['IS_Code' => '', 'Asset_Code' => null];
                }

                return [
                    'asset_category' => $cat,
                    'asset_hardware_type' => $hwTypeId,
                    'asset_factory_id' => $first->user?->factory_id,
                    'asset_specifications' => $first->material?->material_name ?? $pt?->peripherals_type ?? '',
                    'assign_target' => 'user',
                    'vendor_id' => $latestInbound?->vendor_id,
                    'assigned_department' => $first->user?->department ?: $first->department,
                    'assigned_location' => null,
                    'asset_units' => $units,
                ];
            })
            ->form(fn () => static::buildRegistrationSchema(isModalContext: true))
            ->action(function (array $data, $record) use ($isGroupedRecord): void {
                $outbounds = static::resolveOutboundsForRecord($record, $isGroupedRecord);
                $created = app(StockAssetSyncService::class)->createAssetsFromOutbounds($outbounds, $data);

                $targetUrl = static::targetResourceUrl($data['asset_category'] ?? null);
                $notif = Notification::make()
                    ->success()
                    ->title(__('Assets Created Successfully'))
                    ->body(__('Created :count tracked asset(s) from Stock Out.', ['count' => $created->count()]));

                if ($targetUrl) {
                    $notif->actions([
                        \Filament\Notifications\Actions\Action::make('view_assets')
                            ->label(__('View Assets'))
                            ->url($targetUrl),
                    ]);
                }

                $notif->send();
            });
    }
}
