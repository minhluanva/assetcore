<?php

namespace App\Filament\Resources\WarehouseInboundResource\Pages;

use App\Filament\Resources\WarehouseInboundResource;
use App\Models\Material;
use App\Models\WarehouseInbound;
use App\Services\WarehouseService;
use Filament\Resources\Pages\Page;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Filters\Filter;
use Filament\Forms;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
class ViewWarehouseInbound extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = WarehouseInboundResource::class;

    protected static string $view = 'filament.resources.warehouse-inbound-resource.pages.view-warehouse-inbound';

    public $peripheralTypeId;
    public $materialId;
    public $peripheralTypeName;
    public $materialName;

    public int $totalInboundQty = 0;
    public int $totalOutboundQty = 0;
    public int $availableQty = 0;
    public float $avgUnitPrice = 0;
    public float $availableValue = 0;

    public function mount(int|string $record): void
    {
        // Resolve by actual record id so View works from list (grouped MIN id), monthly table (raw id), or after create (first record id)
        $inbound = WarehouseInbound::find($record);
        if (!$inbound) {
            return;
        }

        $this->peripheralTypeId = $inbound->peripheral_type_id;
        $this->materialId = $inbound->material_id;

        $peripheralType = \App\Models\PeripheralType::find($this->peripheralTypeId);
        $material = Material::find($this->materialId);

        $this->peripheralTypeName = $peripheralType->peripherals_type ?? 'N/A';
        $this->materialName = $material ? "{$material->material_code} - {$material->material_name}" : 'N/A';

        $this->totalInboundQty = (int) WarehouseInbound::query()
            ->where('peripheral_type_id', $this->peripheralTypeId)
            ->where('material_id', $this->materialId)
            ->sum('quantity');

$this->totalOutboundQty = WarehouseInbound::getTotalOutboundByMaterial(
            $this->peripheralTypeId,
            $this->materialId
        );

        $this->availableQty = WarehouseInbound::getAvailableStockByMaterial(
            $this->peripheralTypeId,
            $this->materialId
        );

        $service = new WarehouseService();
        $this->avgUnitPrice = $service->getAverageUnitPrice($this->peripheralTypeId, $this->materialId);
        $this->availableValue = $this->availableQty * $this->avgUnitPrice;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create_lot')
                ->label(__('Add lot'))
                ->icon('heroicon-o-plus')
                ->form([
                    \Filament\Forms\Components\Hidden::make('peripheral_type_id')
                        ->default(fn () => $this->peripheralTypeId)
                        ->required(),
                    \Filament\Forms\Components\Hidden::make('material_id')
                        ->default(fn () => $this->materialId)
                        ->required(),
                    \Filament\Forms\Components\TextInput::make('quantity')
                        ->label(__('Quantity'))
                        ->numeric()
                        ->required()
                        ->minValue(1),
                    \Filament\Forms\Components\TextInput::make('total_price')
                        ->label(__('Total amount'))
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->prefix('₫')
                        ->helperText(__('Enter total invoice amount')),
                    \Filament\Forms\Components\TextInput::make('warehouse_month')
                        ->label(__('Inbound month (MM/YYYY)'))
                        ->required()
                        ->placeholder('01/2025')
                        ->maxLength(10)
                        ->default(fn () => now()->format('m/Y')),
                    \Filament\Forms\Components\DatePicker::make('warehouse_date')
                        ->label(__('Inbound date'))
                        ->required()
                        ->default(now()),
                    \Filament\Forms\Components\Select::make('vendor_id')
                        ->label(__('Vendor'))
                        ->options(fn() => \App\Models\Vendor::pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    \Filament\Forms\Components\Textarea::make('notes')
                        ->label(__('Notes'))
                        ->nullable()
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    WarehouseInbound::create($data);
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                WarehouseInbound::query()
                    ->where('peripheral_type_id', $this->peripheralTypeId)
                    ->where('material_id', $this->materialId)
                    ->select('warehouse_inbound.*')
                    ->orderBy('warehouse_date', 'asc')
            )
            ->filters([
                Filter::make('warehouse_date_range')
                    ->label(__('Date range'))
                    ->form([
                        Forms\Components\DatePicker::make('from')->label(__('From')),
                        Forms\Components\DatePicker::make('until')->label(__('To')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('warehouse_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('warehouse_date', '<=', $date));
                    }),
            ], \Filament\Tables\Enums\FiltersLayout::Dropdown)
            ->filtersFormColumns(1)
            ->columns([
                // TextColumn::make('id')
                //     ->label(__('ID'))
                //     ->sortable(),

                TextColumn::make('warehouse_month')
                    ->label(__('Inbound month'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),

                TextColumn::make('warehouse_date')
                    ->label(__('Inbound date'))
                    ->date(__('date_format'))
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label(__('Inbound qty (lot)'))
                    ->sortable()
                    ->summarize(Sum::make()),

                TextColumn::make('total_outbound_qty')
                    ->label(__('Issued (cumulative)'))
                    ->getStateUsing(fn () => $this->totalOutboundQty)
                    ->badge()
                    ->color('warning'),

                TextColumn::make('available_qty')
                    ->label(__('Available'))
                    ->getStateUsing(fn () => $this->availableQty)
                    ->badge()
                    ->color('success'),

                TextColumn::make('unit_price')
                    ->label(__('Avg unit price'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->getStateUsing(fn($record) => $record->quantity > 0 ? $record->total_price / $record->quantity : 0)
                    ->money('VND')
                    ->sortable(),

                TextColumn::make('total_price')
                    ->label(__('Total amount'))
                    ->toggleable(isToggledHiddenByDefault: true)                  
                    ->money('VND')
                    ->sortable(),

                TextColumn::make('total_price_with_vat')
                    ->label(__('Total (8% VAT)'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->getStateUsing(fn($record) => $record->total_price * 1.08)
                    ->money('VND'),

                TextColumn::make('vendor.name')
                    ->label(__('Vendor'))
                    ->default('—'),

                TextColumn::make('notes')
                    ->label(__('Notes'))
                    ->limit(50),
            ])
            ->actions([
                ActionGroup::make([
                    Tables\Actions\EditAction::make()
                        ->label(__('Edit'))
                        ->url(fn (WarehouseInbound $record) => WarehouseInboundResource::getUrl('edit', ['record' => $record])),

                    Tables\Actions\DeleteAction::make()
                        ->label(__('Delete'))
                        ->requiresConfirmation()
                        ->after(function (WarehouseInbound $record): void {
                            (new WarehouseService())->updateStockQuantity($record->peripheral_type_id);

                            Notification::make()
                                ->success()
                                ->title(__('Deleted'))
                                ->body(__('Inbound lot deleted and stock snapshot updated.'))
                                ->send();
                        }),
                ])
                ->icon('heroicon-m-ellipsis-vertical') // icon 3 chấm dọc
                ->label('') // ẩn chữ, chỉ hiện icon
            ])
            ->defaultSort('warehouse_date', 'asc');
    }
}

