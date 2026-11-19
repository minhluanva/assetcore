<?php

namespace App\Filament\Widgets;

use App\Models\Hardware;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;

class ExpiringWarrantyWidget extends BaseWidget
{
    protected static ?int $sort = 10;
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return __('Hardware Nearing Warranty Expiration');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Hardware::query()
                    ->whereNotNull('warranty_expiration')
                    ->where('warranty_expiration', '>', now())
                    ->where('warranty_expiration', '<=', now()->addDays(90))
                    ->orderBy('warranty_expiration', 'asc')
                    ->limit(5)
            )
            ->columns([
                TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->searchable(),
                TextColumn::make('asset.asset')
                    ->label(__('Device'))
                    ->getStateUsing(fn ($record) => $record->asset?->asset ?? __('N/A')),
                TextColumn::make('IS_Code')
                    ->label(__('IS Code')),
                TextColumn::make('warranty_expiration')
                    ->label(__('Expiration Date'))
                    ->date()
                    ->sortable()
                    ->color('danger'),
                TextColumn::make('days_remaining')
                    ->label(__('Days Remaining'))
                    ->getStateUsing(fn ($record) => now()->diffInDays($record->warranty_expiration, false) . ' ' . __('days'))
                    ->badge()
                    ->color(fn ($state) => (int)$state <= 30 ? 'danger' : 'warning'),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label(__('View'))
                    ->url(fn ($record) => route('filament.admin.resources.assets.view', ['record' => $record->asset_id])),
            ]);
    }
}
