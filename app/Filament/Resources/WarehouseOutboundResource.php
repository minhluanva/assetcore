<?php

// app/Filament/App/Resources/WarehouseOutboundResource.php
namespace App\Filament\Resources;
use App\Services\Excel\MaterialExportTemplateExport;
use App\Filament\Resources\WarehouseOutboundResource\Pages;
use App\Filament\Support\StockNavigation;
use App\Models\WarehouseOutbound;
use App\Models\PeripheralType;
use App\Services\WarehouseService;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Notifications\Notification;
use Filament\Tables\Actions;
use Filament\Tables\Actions\ActionGroup;
use Illuminate\Database\Eloquent\Collection;
class WarehouseOutboundResource extends Resource
{
    protected static ?string $model = WarehouseOutbound::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    public static function getModelLabel(): string
    {
        return __('Stock Out');
    }

    public static function getNavigationLabel(): string
    {
        return __('Stock Out');
    }

    public static function getNavigationGroup(): ?string
    {
        return StockNavigation::MODULE_LABEL;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    protected static ?int $navigationSort = 2;
    /**
     * Format: PXK[MM][NNN]_IS (e.g. PXK04001_IS)
     * - MM: month (01-12)
     * - NNN: sequence in the month (001, 002...) - same day uses the same code, different day increments
     */
    public static function generateOutboundCode(Carbon|string|null $outboundDate = null): string
    {
        $date = $outboundDate instanceof Carbon
            ? $outboundDate
            : ($outboundDate ? Carbon::parse($outboundDate) : now());

        $month = $date->format('m');  // 01, 02, ... 12
        $prefix = 'PXK' . $month;  // PXK03, PXK04...

        $baseQuery = fn() => \App\Models\WarehouseOutbound::query()
            ->where('status', \App\Models\WarehouseOutbound::STATUS_ACTIVE)
            ->whereYear('outbound_date', $date->year)
            ->whereMonth('outbound_date', $date->month)
            ->where('warehouse_outbound', 'like', $prefix . '%');

        // Cùng ngày đã có phiếu → dùng lại mã đó
        $existingForDay = $baseQuery()
            ->whereDate('outbound_date', $date->toDateString())
            ->orderBy('warehouse_outbound', 'asc')
            ->value('warehouse_outbound');

        if ($existingForDay) {
            return $existingForDay;
        }

        $last = $baseQuery()
            ->orderBy('warehouse_outbound', 'desc')
            ->value('warehouse_outbound');

        $nextNumber = $last
            ? (int) substr($last, strlen($prefix), 3) + 1
            : 1;

        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT) . '_IS';
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('peripheral_type_id')
                    ->label(__('Peripheral Type'))
                    ->options(
                        PeripheralType::all()->mapWithKeys(fn($t) => [$t->id => $t->peripherals_type])
                    )
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                        $set('material_id', null);
                        if ($state) {
                            $stock = \App\Models\WarehouseInbound::getTotalStockByPeripheralType($state);
                            $set('available_stock', $stock);
                        }
                        \App\Filament\Support\StockAssetFormHelper::prefillFromSelection(
                            $state,
                            null,
                            $get('user_id'),
                            $get('quantity'),
                            $get,
                            $set
                        );
                    }),

                Forms\Components\Select::make('material_id')
                    ->label(__('Material'))
                    ->options(function (Forms\Get $get) {
                        $peripheralTypeId = $get('peripheral_type_id');
                        if (!$peripheralTypeId)
                            return [];
                        $materialIds = \App\Models\WarehouseInbound::where('peripheral_type_id', $peripheralTypeId)
                            ->whereNotNull('material_id')
                            ->distinct()
                            ->pluck('material_id');
                        return \App\Models\Material::whereIn('id', $materialIds)
                            ->get()
                            ->mapWithKeys(fn($m) => [$m->id => $m->material_code . ' - ' . $m->material_name]);
                    })
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                        $peripheralTypeId = $get('peripheral_type_id');
                        if ($peripheralTypeId && $state) {
                            $stock = \App\Models\WarehouseInbound::getAvailableStockByMaterial($peripheralTypeId, $state);
                            $set('available_stock', $stock);
                        }
                        \App\Filament\Support\StockAssetFormHelper::prefillFromSelection(
                            $peripheralTypeId,
                            $state,
                            $get('user_id'),
                            $get('quantity'),
                            $get,
                            $set,
                            autoToggle: false
                        );
                    }),
                Forms\Components\TextInput::make('warehouse_outbound')
                    ->label(__('Outbound Slip No.'))
                    ->default(fn(Forms\Get $get) => static::generateOutboundCode($get('outbound_date')))
                    ->disabled()
                    ->dehydrated(), // lưu xuống DB dù disabled
                Forms\Components\TextInput::make('available_stock')
                    ->label(__('Available Stock'))
                    ->disabled()
                    ->dehydrated(),

                Forms\Components\TextInput::make('quantity')
                    ->label(__('Quantity'))
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->live(debounce: 350)
                    ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                        if ($get('register_as_asset')) {
                            \App\Filament\Support\StockAssetFormHelper::syncUnitsState(max(1, (int) $state), $get, $set);
                        }
                    })
                    ->maxValue(function (Forms\Get $get) {
                        $peripheralTypeId = $get('peripheral_type_id');
                        $materialId = $get('material_id');
                        if ($peripheralTypeId && $materialId) {
                            return \App\Models\WarehouseInbound::getAvailableStockByMaterial($peripheralTypeId, $materialId);
                        }
                        return null; // ← đổi 0 thành null
                    })
                    ->helperText(function (Forms\Get $get) {
                        $peripheralTypeId = $get('peripheral_type_id');
                        $materialId = $get('material_id');
                        if ($peripheralTypeId && $materialId) {
                            $stock = \App\Models\WarehouseInbound::getAvailableStockByMaterial($peripheralTypeId, $materialId);
                            return __("Current stock: :stock units", ['stock' => $stock]);
                        }
                        return __("Please select peripheral type and material first");
                    }),

                Forms\Components\Select::make('user_id')
                    ->label(__('User'))
                    ->placeholder(__('Search by ID, name, or department'))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                        if ($state) {
                            $user = \App\Models\User::find($state);
                            if ($user) {
                                $set('department', $user->department ?? __('N/A'));
                                if ($user->department) {
                                    $set('assigned_department', $user->department);
                                }
                                if ($user->factory_id) {
                                    $set('asset_factory_id', $user->factory_id);
                                }
                            }
                        }
                    })
                    ->getSearchResultsUsing(function (string $search) {
                        return \App\Models\User::searchByTerm($search)
                            ->get()
                            ->mapWithKeys(function ($user) {
                                return [$user->id => \App\Models\User::toSelectOption($user)];
                            })
                            ->toArray();
                    })
                    ->getOptionLabelUsing(function ($value) {
                        $user = \App\Models\User::find($value);
                        if ($user) {
                            $label = "{$user->manv} - {$user->name}";
                            if ($user->department) {
                                $label .= " ({$user->department})";
                            }
                            return $label;
                        }
                        return null;
                    })
                    ->required(),

                Forms\Components\Hidden::make('department')
                    ->default(function (Forms\Get $get) {
                        $userId = $get('user_id');
                        if ($userId) {
                            $user = \App\Models\User::find($userId);
                            return $user->department ?? __('N/A');
                        }
                        return __('N/A');
                    })
                    ->dehydrated(),

                Forms\Components\TextInput::make('outbound_month')
                    ->label(__('Outbound month (MM/YYYY)'))
                    ->required()
                    ->placeholder(__('01/2025'))
                    ->maxLength(10)
                    ->default(fn() => now()->format('m/Y')),

                Forms\Components\DatePicker::make('outbound_date')
                    ->label(__('Outbound date'))
                    ->required()
                    ->default(now())
                    ->live()
                    ->afterStateUpdated(function ($state, Forms\Set $set) {
                        $set('warehouse_outbound', static::generateOutboundCode($state));
                        if ($state) {
                            $set('outbound_month', \Carbon\Carbon::parse($state)->format('m/Y'));
                        }
                    }),

                Forms\Components\Textarea::make('notes')
                    ->label(__('Notes'))
                    ->nullable(),

                ...\App\Filament\Support\StockAssetFormHelper::buildRegistrationSchema(isModalContext: false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                // Group theo peripheral_type_id, material_id, user_id, outbound_month (LEFT JOIN để gồm cả outbound không gắn lô - bình quân).
                // Bọc trong subquery alias 'warehouse_outbound' để Filament khi thêm WHERE warehouse_outbound.id IN (...) vẫn đúng.
                $assetCountsSub = \App\Models\Asset::query()
                    ->selectRaw('warehouse_outbound_id, COUNT(*) as asset_cnt')
                    ->whereNotNull('warehouse_outbound_id')
                    ->groupBy('warehouse_outbound_id');

                $subQuery = WarehouseOutbound::query()
                    ->selectRaw("
                        MIN(wo.id) as id,
                        wo.peripheral_type_id,
                        pt.peripherals_type as peripheral_type_name,
                        pt.asset_category as target_asset_category,
                        pt.default_hardware_type_id,
                        COALESCE(wo.material_id, wi.material_id) as material_id,
                        m.material_code,
                        m.material_name,
                        wo.user_id,
                        u.manv as user_manv,
                        u.name as user_name,
                        wo.outbound_month,
                        wo.department,
                        MIN(wo.outbound_date) as first_outbound_date,
                        MAX(wo.outbound_date) as last_outbound_date,
                        SUM(wo.quantity) as total_quantity,
                        COALESCE(SUM(ac.asset_cnt), 0) as created_assets_count,
                        SUM(wo.quantity * wo.unit_price) as total_value,
                        AVG(wo.unit_price) as avg_unit_price,
                        COUNT(*) as lot_count,
                        GROUP_CONCAT(DISTINCT wo.id ORDER BY wo.id SEPARATOR ',') as outbound_ids,
                        GROUP_CONCAT(DISTINCT wo.inbound_id ORDER BY wo.outbound_date SEPARATOR ',') as inbound_ids
                    ")
                    ->from('warehouse_outbound as wo')
                    ->where('wo.status', WarehouseOutbound::STATUS_ACTIVE)
                    ->leftJoin('warehouse_inbound as wi', 'wo.inbound_id', '=', 'wi.id')
                    ->leftJoin('peripherals_types as pt', 'wo.peripheral_type_id', '=', 'pt.id')
                    ->leftJoin('users as u', 'wo.user_id', '=', 'u.id')
                    ->leftJoin('materials as m', 'm.id', '=', \DB::raw('COALESCE(wo.material_id, wi.material_id)'))
                    ->leftJoinSub($assetCountsSub, 'ac', 'ac.warehouse_outbound_id', '=', 'wo.id')
                    ->groupBy(
                        'wo.peripheral_type_id',
                        'pt.peripherals_type',
                        'pt.asset_category',
                        'pt.default_hardware_type_id',
                        \DB::raw('COALESCE(wo.material_id, wi.material_id)'),
                        'm.material_code',
                        'm.material_name',
                        'wo.user_id',
                        'u.manv',
                        'u.name',
                        'wo.outbound_month',
                        'wo.department'
                    );

                // IMPORTANT: Không tạo query mới ở đây, để giữ nguyên các điều kiện filter/sort/pagination Filament đã apply vào $query.
                return $query
                    ->fromSub($subQuery, 'warehouse_outbound')
                    ->orderBy('last_outbound_date', 'desc');
            })
            ->columns([
                TextColumn::make('id')
                    ->label(__('ID'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),

                TextColumn::make('peripheral_type_name')
                    ->label(__('Peripheral Types'))
                    ->formatStateUsing(function ($state) {
                        $decoded = json_decode($state, true);
                        if (is_array($decoded)) {
                            return $decoded[app()->getLocale()] ?? $decoded[config('app.fallback_locale')] ?? $state;
                        }
                        return $state;
                    })
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('peripheral_type_name', $direction);
                    })
                    ->searchable(query: function ($query, string $search) {
                        return $query->where('peripheral_type_name', 'like', "%{$search}%");
                    }),

                TextColumn::make('material_name')
                    ->label(__('Material'))
                    ->default(__(' - '))
                    ->formatStateUsing(fn($state, $record) => new \Illuminate\Support\HtmlString("
                        <div class='leading-tight'>
                            <span class='text-sm font-medium'>{$state}</span><br>
                            <span class='text-xs text-gray-500'>{$record->material_code}</span>
                        </div>
                    "))
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('material_name', $direction);
                    })
                    ->searchable(query: function ($query, string $search) {
                        return $query->where('material_name', 'like', "%{$search}%")
                            ->orWhere('material_code', 'like', "%{$search}%");
                    }),

                TextColumn::make('total_quantity')
                    ->label(__('Total Quantity'))
                    ->color('danger')
                    ->badge()
                    ->getStateUsing(fn($record) => $record->total_quantity ?? 0)
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('total_quantity', $direction);
                    })
                    ->summarize(Sum::make()),

                TextColumn::make('asset_sync_status')
                    ->label(__('Assets'))
                    ->badge()
                    ->getStateUsing(function ($record): ?string {
                        if (empty($record->target_asset_category)) {
                            return null;
                        }
                        $total = (int) ($record->total_quantity ?? 0);
                        $created = (int) ($record->created_assets_count ?? 0);
                        if ($created >= $total && $total > 0) {
                            return __('Synced :created/:total', ['created' => $created, 'total' => $total]);
                        }
                        return __('Pending :created/:total', ['created' => $created, 'total' => $total]);
                    })
                    ->color(function ($record): string {
                        if (empty($record->target_asset_category)) {
                            return 'gray';
                        }
                        $total = (int) ($record->total_quantity ?? 0);
                        $created = (int) ($record->created_assets_count ?? 0);
                        if ($created >= $total && $total > 0) {
                            return 'success';
                        }
                        return $created > 0 ? 'info' : 'warning';
                    })
                    ->placeholder(__('Consumable'))
                    ->url(function ($record): ?string {
                        if (empty($record->target_asset_category)) {
                            return null;
                        }
                        $created = (int) ($record->created_assets_count ?? 0);
                        return $created > 0
                            ? \App\Filament\Support\StockAssetFormHelper::targetResourceUrl($record->target_asset_category)
                            : null;
                    }),

                TextColumn::make('avg_unit_price')
                    ->label(__('Avg Unit Price'))
                    ->getStateUsing(fn($record) => $record->avg_unit_price ?? 0)
                    ->money('VND')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('avg_unit_price', $direction);
                    }),

                TextColumn::make('total_value')
                    ->label(__('Total Stock Value'))
                    ->getStateUsing(fn($record) => $record->total_value ?? 0)
                    ->money('VND')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('total_value', $direction);
                    }),

                TextColumn::make('total_value_with_vat')
                    ->label(__('Total Amount (8% VAT)'))
                    ->getStateUsing(fn($record) => (($record->total_value ?? 0) * 1.08))
                    ->money('VND')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('lot_count')
                    ->label(__('Lot Number'))
                    ->badge()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn($state) => "{$state} " . __('lot(s)'))
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('lot_count', $direction);
                    }),

                TextColumn::make('user_manv')
                    ->label(__('Employee ID'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('user_manv', $direction);
                    })
                    ->searchable(query: function ($query, string $search) {
                        return $query->where('user_manv', 'like', "%{$search}%");
                    })
                    ->default(__(' - ')),

                TextColumn::make('user_name')
                    ->label(__('User'))
                    ->formatStateUsing(fn($state, $record) => new \Illuminate\Support\HtmlString("
                        <div class='leading-tight'>
                            <span class='text-sm font-medium'>{$state}</span><br>
                            <span class='text-xs text-gray-500'>{$record->department}</span>
                        </div>
                    "))
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('user_name', $direction);
                    })
                    ->searchable(query: function ($query, string $search) {
                        return $query->where('user_name', 'like', "%{$search}%")
                            ->orWhere('department', 'like', "%{$search}%");
                    })
                    ->default(__(' - ')),

                TextColumn::make('outbound_month')
                    ->label(__('Month'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('outbound_month', $direction);
                    })
                    ->searchable(query: function ($query, string $search) {
                        return $query->where('outbound_month', 'like', "%{$search}%");
                    }),

                TextColumn::make('first_outbound_date')
                    ->label(__('First Outbound Date'))
                    ->getStateUsing(fn($record) => $record->first_outbound_date)
                    ->date(__('date_format'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('first_outbound_date', $direction);
                    }),

                TextColumn::make('last_outbound_date')
                    ->label(__('Last Outbound Date'))
                    ->getStateUsing(fn($record) => $record->last_outbound_date)
                    ->date('d/m/Y')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('last_outbound_date', $direction);
                    }),

                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime(__('datetime_format'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('peripheral_type_id')
                    ->label(__('Peripheral type'))
                    ->options(
                        PeripheralType::all()->mapWithKeys(fn($t) => [$t->id => $t->peripherals_type])
                    )
                    ->searchable(),

                SelectFilter::make('user_id')
                    ->label(__('User'))
                    ->searchable()
                    ->getSearchResultsUsing(fn(string $search): array => static::searchUsers($search))
                    ->getOptionLabelUsing(fn($value): ?string => static::getUserOptionLabel($value)),

                SelectFilter::make('department')
                    ->label(__('Department'))
                    ->options(
                        WarehouseOutbound::distinct()
                            ->pluck('department')
                            ->mapWithKeys(fn($dept) => [$dept => $dept])
                    ),

                SelectFilter::make('outbound_year')
                    ->label(__('Year'))
                    ->options(function () {
                        $years = WarehouseOutbound::query()
                            ->selectRaw("SUBSTRING_INDEX(outbound_month, '/', -1) as y")
                            ->distinct()
                            ->pluck('y');
                        return $years->sortDesc()->values()->mapWithKeys(fn($y) => [$y => $y]);
                    })
                    ->query(function ($query, array $data) {
                        $value = $data['value'] ?? null;
                        if (!blank($value)) {
                            $query->whereRaw("SUBSTRING_INDEX(outbound_month, '/', -1) = ?", [$value]);
                        }
                    }),

                SelectFilter::make('outbound_month')
                    ->label(__('Month/Year'))
                    ->options(
                        WarehouseOutbound::distinct()
                            ->pluck('outbound_month')
                            ->mapWithKeys(fn($month) => [$month => $month])
                            ->sortKeys()
                    )
                    ->query(function ($query, array $data) {
                        $value = $data['value'] ?? null;
                        if (!blank($value)) {
                            $query->where('outbound_month', $value);
                        }
                    }),
            ])


            ->actions([
                \App\Filament\Support\StockAssetFormHelper::makeConvertAction('convert_to_assets', true)
                    ->button()
                    ->size('xs'),
                ActionGroup::make([
                    Actions\Action::make('view_details')
                        ->label(__('View Details'))
                        ->icon('heroicon-o-eye')
                        ->color('info')
                        ->url(function ($record) {
                            return WarehouseOutboundResource::getUrl('view', ['record' => $record->id]);
                        }),
                    Actions\Action::make('cancel_outbound')
                        ->label(__('Cancel Outbound'))
                        ->icon('heroicon-o-x-circle')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading(__('Cancel Outbound'))
                        ->modalDescription(__('The outbound slip will be marked as canceled, not included in stock. Data will be saved for reconciliation. Are you sure?'))
                        ->action(function ($record) {
                            $q = \App\Models\WarehouseOutbound::where('peripheral_type_id', $record->peripheral_type_id)
                                ->where('user_id', $record->user_id)
                                ->where('outbound_month', $record->outbound_month)
                                ->where('status', WarehouseOutbound::STATUS_ACTIVE);
                            $inboundIds = array_filter(explode(',', $record->inbound_ids ?? ''));
                            if (!empty($inboundIds)) {
                                $q->whereIn('inbound_id', $inboundIds);
                            } else {
                                $q->whereNull('inbound_id')->where('material_id', $record->material_id);
                            }
                            $q->update(['status' => WarehouseOutbound::STATUS_CANCELED]);
                            (new \App\Services\WarehouseService())->updateStockQuantity($record->peripheral_type_id);
                            Notification::make()
                                ->success()
                                ->title(__('Outbound has been canceled'))
                                ->body(__('The outbound slip has been canceled. Stock has been updated.'))
                                ->send();
                        }),
                    Actions\EditAction::make()
                        ->label(__('Edit'))
                        ->icon('heroicon-o-pencil-square')
                        ->url(fn($record) => WarehouseOutboundResource::getUrl('edit', ['record' => $record->id])),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->label('')
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('export_excel')
                    ->label(__('Export Excel'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function (Collection $records) {
                        $month = $records->first()->outbound_month;

                        // Build group criteria from selected grouped rows
                        $selectedGroups = $records->map(fn($r) => [
                            'peripheral_type_id' => $r->peripheral_type_id,
                            'material_id' => $r->material_id ?? null,
                            'user_id' => $r->user_id,
                            'outbound_month' => $r->outbound_month,
                        ])->values()->toArray();

                        return (new MaterialExportTemplateExport($month, $selectedGroups))
                            ->download('bang_ke_xuat_' . str_replace('/', '_', $month) . '.xlsx');
                    }),
                Tables\Actions\BulkActionGroup::make([
                    // Không dùng DeleteBulkAction: chỉ hủy phiếu (action "Hủy phiếu" từng dòng) để tồn kho đúng.
                ]),
            ])
            ->defaultSort('last_outbound_date', 'desc')
            ->deferLoading();
    }

    protected static function searchUsers(string $search): array
    {
        return \App\Models\User::searchByTerm($search)
            ->whereNotNull('manv')
            ->get()
            ->mapWithKeys(fn($user): array => [
                $user->id => \App\Models\User::toSelectOption($user),
            ])
            ->toArray();
    }

    protected static function getUserOptionLabel($value): ?string
    {
        if (!$value) {
            return null;
        }

        $user = \App\Models\User::query()->find($value);

        return $user ? static::formatUserOption($user) : null;
    }

    protected static function formatUserOption(\App\Models\User $user): string
    {
        $label = "{$user->manv} - {$user->name}";

        if ($user->department) {
            $label .= " ({$user->department})";
        }

        return $label;
    }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouseOutbounds::route('/'),
            'create' => Pages\CreateWarehouseOutbound::route('/create'),
            'view' => Pages\ViewWarehouseOutbound::route('/{record}'),
            'edit' => Pages\EditWarehouseOutbound::route('/{record}/edit'),
        ];
    }
}