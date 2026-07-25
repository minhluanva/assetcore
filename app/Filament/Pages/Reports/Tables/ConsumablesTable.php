<?php

namespace App\Filament\Pages\Reports\Tables;

use App\Models\WarehouseOutbound;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;

    class ConsumablesTable
{
    public static function make(Table $table, ?string $month = null, ?string $userId = null, ?string $department = null): Table
    {
        return $table
            ->query(function () use ($month, $userId, $department) {
                if (!$month) {
                    return WarehouseOutbound::query()->whereRaw('1 = 0');
                }

                $query = WarehouseOutbound::query()
                    ->with(['peripheralType', 'inbound.model', 'user'])
                    ->where('outbound_month', $month);

                if ($userId) {
                    $query->where('user_id', $userId);
                }
                if ($department) {
                    $query->where('department', $department);
                }

                return $query;
            })
            ->columns([
                TextColumn::make('peripheralType.peripherals_type')
                    ->label(__('Peripheral Type'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('inbound.model.name')
                    ->label(__('Model'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label(__('Quantity'))
                    ->sortable()
                    ->numeric(),

                TextColumn::make('unit_price')
                    ->label(__('Unit Price'))
                    ->money('VND')
                    ->sortable(),

                TextColumn::make('total_price')
                    ->label(__('Total Price'))
                    ->getStateUsing(fn($record) => $record->quantity * $record->unit_price)
                    ->money('VND')
                    ->sortable(query: fn($query, $direction) => $query->orderByRaw("(quantity * unit_price) {$direction}")),

                TextColumn::make('user.manv')
                    ->label(__('Employee ID'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(__('User Name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.department')
                    ->label(__('Department'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('outbound_date')
                    ->label(__('Outbound Date'))
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('outbound_date', 'desc');
            // ->poll('30s');
    }
}




