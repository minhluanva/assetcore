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

class ViewOutboundDetails extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = WarehouseOutboundResource::class;

    protected static string $view = 'filament.resources.warehouse-outbound-resource.pages.view-outbound-details';

    public $peripheralTypeId;
    public $materialId;
    public $userId;
    public $outboundMonth;
    public $peripheralTypeName;
    public $materialName;
    public $userName;

    public function mount(int|string $record): void
    {
        $request = request();
        $this->peripheralTypeId = $request->query('peripheral_type_id');
        $this->materialId = $request->query('material_id');
        $this->userId = $request->query('user_id');
        $this->outboundMonth = $request->query('outbound_month');

        if ($this->peripheralTypeId) {
            $peripheralType = \App\Models\PeripheralType::find($this->peripheralTypeId);
            $this->peripheralTypeName = $peripheralType->peripherals_type ?? 'N/A';
        }

        if ($this->materialId) {
            $material = \App\Models\Material::find($this->materialId);
            $this->materialName = $material ? "{$material->material_code} - {$material->material_name}" : 'N/A';
        }

        if ($this->userId) {
            $user = \App\Models\User::find($this->userId);
            $this->userName = $user ? "{$user->manv} - {$user->name}" : 'N/A';
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                WarehouseOutbound::query()
                    ->where('peripheral_type_id', $this->peripheralTypeId)
                    ->where('user_id', $this->userId)
                    ->where('outbound_month', $this->outboundMonth)
                    ->when($this->materialId, function ($query) {
                        $query->where(function ($q) {
                            $q->where('material_id', $this->materialId)
                                ->orWhereHas('inbound', fn ($q2) => $q2->where('material_id', $this->materialId));
                        });
                    })
                    ->orderBy('outbound_date', 'asc')
            )
            ->columns([
                TextColumn::make('id')
                    ->label(__('ID'))
                    ->sortable(),

                TextColumn::make('inbound.warehouse_month')
                    ->label(__('Lot Inbound Month'))
                    ->formatStateUsing(fn ($state, $record) => $record->inbound_id ? $state : '—')
                    ->default('—')
                    ->sortable(),

                TextColumn::make('inbound.warehouse_date')
                    ->label(__('Lot Inbound Date'))
                    ->date(__('date_format'))
                    ->formatStateUsing(fn ($state, $record) => $record->inbound_id ? $state : '—')
                    ->default('—')
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label(__('Quantity'))
                    ->sortable()
                    ->summarize(Sum::make()),

                TextColumn::make('unit_price')
                    ->label(__('Unit Price'))
                    ->money('VND')
                    ->sortable(),

                TextColumn::make('total_price')
                    ->label(__('Total Price'))
                    ->getStateUsing(fn($record) => $record->quantity * $record->unit_price)
                    ->money('VND'),

                TextColumn::make('outbound_date')
                    ->label(__('Outbound Date'))
                    ->date(__('date_format'))
                    ->sortable(),

                // TextColumn::make('inbound.supplier')
                //     ->label(__('Vendor'))
                //     ->formatStateUsing(fn ($state, $record) => $record->inbound_id ? ($state ?? '—') : '—')
                //     ->default('—'),

                TextColumn::make('notes')
                    ->label(__('Notes'))
                    ->limit(50),
            ])
            ->defaultSort('outbound_date', 'asc');
    }
}
