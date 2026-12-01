<?php

namespace App\Filament\Pages\Reports\Tables;

use App\Models\Assignment;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class AssetsTable
{
    public static function make(Table $table, ?string $month = null, ?string $userId = null, ?string $department = null, ?int $factoryId = null): Table
    {
        return $table
            ->query(function () use ($month, $userId, $department, $factoryId) {
                if (!$month) {
                    return Assignment::query()->whereRaw('1 = 0');
                }

                $monthParts = explode('/', $month);
                $monthNum = (int) $monthParts[0];
                $year = (int) $monthParts[1];

                $query = Assignment::query()
                    ->with(['asset.factory', 'asset.model.brand', 'asset.hardware', 'user', 'status'])
                    ->whereYear('start_date', $year)
                    ->whereMonth('start_date', $monthNum);

                if ($factoryId) {
                    $query->whereHas('asset', fn ($q) => $q->where('factory_id', $factoryId));
                }
                if ($userId) {
                    $user = \App\Models\User::find($userId);
                    if ($user) {
                        $query->where('employee_id', $user->manv);
                    }
                }
                if ($department) {
                    $query->where(function ($q) use ($department) {
                        $q->whereHas('user', fn ($uq) => $uq->where('department', $department))
                            ->orWhere('assigned_department', $department);
                    });
                }

                return $query;
            })
            ->columns([
                TextColumn::make('asset.factory.name')
                    ->label(__('Factory'))
                    ->badge()
                    ->placeholder(__('Unassigned'))
                    ->sortable(),
                TextColumn::make('asset.asset_type')
                    ->label(__('Asset Type'))
                    ->formatStateUsing(fn($state) => ucfirst($state))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.model.brand.name')
                    ->label(__('Brand'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.model.name')
                    ->label(__('Model'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.hardware.IS_Code')
                    ->label(__('Serial Number'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.hardware.mac_address')
                    ->label(__('MAC Address'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('asset.hardware.specifications')
                    ->label(__('Specifications'))
                    ->limit(50)
                    ->tooltip(fn($record) => $record->asset->hardware->specifications ?? 'N/A')
                    ->searchable(),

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

                TextColumn::make('status.assignment_status')
                    ->label(__('Status'))
                    ->badge()
                    ->color('success')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('start_date')
                    ->label(__('Receive Date'))
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('start_date', 'desc');
            // ->poll('30s');
    }
}




