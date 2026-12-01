<?php

namespace App\Filament\Resources\WarehouseOutboundResource\Pages;

use App\Filament\Resources\WarehouseOutboundResource;
use App\Models\WarehouseOutbound;
use Filament\Resources\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Actions;
use Filament\Forms;
use Illuminate\Support\HtmlString;

class ViewWarehouseOutbound extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = WarehouseOutboundResource::class;

    protected static string $view = 'filament.resources.warehouse-outbound-resource.pages.view-warehouse-outbound';

    // Data loaded from the anchor record
    public $peripheralTypeId;
    public $materialId;
    public $userId;
    public $outboundMonth;
    public $peripheralTypeName;
    public $materialCode;
    public $materialName;
    public $userName;
    public $userManv;
    public $department;
    public $receiptCode;
    public $totalQuantity;
    public $totalValue;

    public function mount(int|string $record): void
    {
        // Load the anchor record (the MIN(id) from the group, or the direct record)
        $outbound = WarehouseOutbound::with(['peripheralType', 'material', 'user'])->findOrFail($record);

        $this->peripheralTypeId = $outbound->peripheral_type_id;
        $this->materialId       = $outbound->material_id;
        $this->userId           = $outbound->user_id;
        $this->outboundMonth    = $outbound->outbound_month;

        // Peripheral Type Name
        if ($outbound->peripheralType) {
            $pt = $outbound->peripheralType->peripherals_type;
            $locale = app()->getLocale();
            $this->peripheralTypeName = is_array($pt)
                ? ($pt[$locale] ?? $pt['en'] ?? '')
                : $pt;
        }

        // Material
        if ($outbound->material) {
            $mn = $outbound->material->material_name;
            $locale = app()->getLocale();
            $this->materialCode = $outbound->material->material_code;
            $this->materialName = is_array($mn) ? ($mn[$locale] ?? $mn['en'] ?? '') : $mn;
        }

        // User
        if ($outbound->user) {
            $this->userManv   = $outbound->user->manv;
            $this->userName   = $outbound->user->name;
            $this->department = $outbound->user->department ?? $outbound->department;
        }

        // Aggregate data for this group
        $stats = WarehouseOutbound::where('peripheral_type_id', $this->peripheralTypeId)
            ->where('user_id', $this->userId)
            ->where('outbound_month', $this->outboundMonth)
            ->when($this->materialId, fn($q) => $q->where('material_id', $this->materialId))
            ->selectRaw('MIN(warehouse_outbound) as receipt_code, SUM(quantity) as total_qty, SUM(quantity * unit_price) as total_val')
            ->first();

        $this->receiptCode   = $stats->receipt_code ?? '—';
        $this->totalQuantity = $stats->total_qty ?? 0;
        $this->totalValue    = $stats->total_val ?? 0;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('← Back'))
                ->url(WarehouseOutboundResource::getUrl('index'))
                ->color('gray'),
        ];
    }

    public function getTitle(): string
    {
        return __('Outbound Details') . ($this->receiptCode && $this->receiptCode !== '—' ? ' — ' . $this->receiptCode : '');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                WarehouseOutbound::active()
                    ->with(['peripheralType', 'material', 'user'])
                    ->withCount('assets')
                    ->where('peripheral_type_id', $this->peripheralTypeId)
                    ->where('user_id', $this->userId)
                    ->where('outbound_month', $this->outboundMonth)
                    ->when($this->materialId, fn($q) => $q->where('material_id', $this->materialId))
                    ->orderBy('outbound_date', 'asc')
            )
            ->columns([
                // TextColumn::make('id')
                //     ->label(__('ID'))
                //     ->toggleable(isToggledHiddenByDefault: true)
                //     ->sortable(),

                TextColumn::make('warehouse_outbound')
                    ->label(__('Receipt No.'))
                    ->default('—')
                    ->badge()
                    ->color('info'),

                TextColumn::make('material.material_code')
                    ->label(__('Material Code'))
                    ->default('—'),

                TextColumn::make('outbound_date')
                    ->label(__('Outbound Date'))
                    ->date(__('date_format'))
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label(__('Quantity'))
                    ->sortable()
                    ->summarize(Sum::make()->label(__('Total'))),

                TextColumn::make('assets_count')
                    ->label(__('Assets'))
                    ->badge()
                    ->getStateUsing(function ($record): ?string {
                        if (empty($record->peripheralType?->asset_category)) {
                            return null;
                        }
                        $total = (int) $record->quantity;
                        $created = (int) ($record->assets_count ?? $record->assets()->count());
                        return $created >= $total && $total > 0
                            ? __('Synced :created/:total', ['created' => $created, 'total' => $total])
                            : __('Pending :created/:total', ['created' => $created, 'total' => $total]);
                    })
                    ->color(function ($record): string {
                        if (empty($record->peripheralType?->asset_category)) {
                            return 'gray';
                        }
                        $total = (int) $record->quantity;
                        $created = (int) ($record->assets_count ?? $record->assets()->count());
                        return $created >= $total && $total > 0 ? 'success' : ($created > 0 ? 'info' : 'warning');
                    })
                    ->placeholder(__('Consumable')),

                // TextColumn::make('unit_price')
                //     ->label(__('Unit Price'))
                //     ->money('VND')
                //     ->sortable(),

                // TextColumn::make('total_price')
                //     ->label(__('Total Price'))
                //     ->getStateUsing(fn($record) => $record->quantity * $record->unit_price)
                //     ->money('VND')
                //     ->summarize(
                //         Tables\Columns\Summarizers\Summarizer::make()
                //             ->label(__('Grand Total'))
                //             ->using(fn(\Illuminate\Database\Query\Builder $query) =>
                //                 $query->sum(\DB::raw('quantity * unit_price'))
                //             )
                //             ->money('VND')
                //     ),

                TextColumn::make('inbound.warehouse_month')
                    ->label(__('Lot Inbound Month'))
                    ->formatStateUsing(fn($state, $record) => $record->inbound_id ? ($state ?? '—') : '—')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->default('—'),

                // TextColumn::make('inbound.supplier')
                //     ->label(__('Vendor'))
                //     ->formatStateUsing(fn($state, $record) => $record->inbound_id ? ($state ?? '—') : '—')
                //     ->default('—'),

                TextColumn::make('notes')
                    ->label(__('Notes'))
                    ->limit(60)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->default('—'),
            ])
            ->actions([
                \App\Filament\Support\StockAssetFormHelper::makeConvertAction('convert_to_assets', false)
                    ->button()
                    ->size('xs'),
                Tables\Actions\EditAction::make()
                    ->form([
                        Forms\Components\Select::make('user_id')
                            ->label(__('User'))
                            ->placeholder(__('Search by ID, name, or department'))
                            ->searchable()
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
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $user = \App\Models\User::find($state);
                                    if ($user) {
                                        $set('department', $user->department ?? __('N/A'));
                                    }
                                }
                            }),
                        Forms\Components\Hidden::make('department'),
                        Forms\Components\DatePicker::make('outbound_date')
                            ->label(__('Outbound Date'))
                            ->displayFormat(__('date_format'))
                            ->native(false)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $set('outbound_month', \Carbon\Carbon::parse($state)->format('m/Y'));
                                    // Synchronize receipt code with the new date
                                    $newCode = \App\Filament\Resources\WarehouseOutboundResource::generateOutboundCode($state);
                                    $set('warehouse_outbound', $newCode);
                                }
                            }),
                        Forms\Components\Hidden::make('outbound_month'),
                        Forms\Components\TextInput::make('warehouse_outbound')
                            ->label(__('Outbound Slip No.'))
                            ->required()
                            ->helperText(__('Will be updated automatically if the date changes.')),
                        Forms\Components\TextInput::make('quantity')
                            ->label(__('Quantity'))
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('Notes')),
                    ])
                    ->after(function ($record) {
                        (new \App\Services\WarehouseService())->updateStockQuantity($record->peripheral_type_id);
                    })
                    ->successRedirectUrl(fn ($record) => WarehouseOutboundResource::getUrl('view', ['record' => $record->id])),
                Tables\Actions\Action::make('cancel')
                    ->label(__('Cancel'))
                    ->icon('heroicon-o-x-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->update(['status' => WarehouseOutbound::STATUS_CANCELED]);
                        (new \App\Services\WarehouseService())->updateStockQuantity($record->peripheral_type_id);
                        
                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('Outbound has been canceled'))
                            ->send();

                        // Check if there are still active records in this group
                        $stillHasActive = WarehouseOutbound::active()
                            ->where('peripheral_type_id', $record->peripheral_type_id)
                            ->where('user_id', $record->user_id)
                            ->where('outbound_month', $record->outbound_month)
                            ->when($record->material_id, fn($q) => $q->where('material_id', $record->material_id))
                            ->exists();

                        if ($stillHasActive) {
                            return redirect(WarehouseOutboundResource::getUrl('view', ['record' => $record->id]));
                        }

                        return redirect(WarehouseOutboundResource::getUrl('index'));
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('update_date')
                    ->label(__('Update Date'))
                    ->icon('heroicon-o-calendar')
                    ->form([
                        Forms\Components\DatePicker::make('outbound_date')
                            ->label(__('New Outbound Date'))
                            ->displayFormat(__('date_format'))
                            ->native(false)
                            ->required()
                            ->default(now()),
                    ])
                    ->action(function (\Illuminate\Support\Collection $records, array $data) {
                        $date = $data['outbound_date'];
                        $month = \Carbon\Carbon::parse($date)->format('m/Y');
                        $newCode = \App\Filament\Resources\WarehouseOutboundResource::generateOutboundCode($date);

                        foreach ($records as $record) {
                            $record->update([
                                'outbound_date' => $date,
                                'outbound_month' => $month,
                                'warehouse_outbound' => $newCode,
                            ]);
                        }

                        (new \App\Services\WarehouseService())->updateStockQuantity($records->first()->peripheral_type_id);

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('Records updated successfully'))
                            ->send();

                        if ($records->isNotEmpty()) {
                            return redirect(WarehouseOutboundResource::getUrl('view', ['record' => $records->first()->id]));
                        }
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->defaultSort('outbound_date', 'asc');
    }
}
