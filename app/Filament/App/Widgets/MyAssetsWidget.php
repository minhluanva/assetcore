<?php

namespace App\Filament\App\Widgets;

use App\Models\Assignment;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Auth;

class MyAssetsWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    protected static bool $isLazy = true;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Assignment::query()
                    ->currentlyInUse(Auth::user()->manv)
                    ->with(['asset.factory', 'asset.model.brand', 'asset.hardware.hardwareType', 'status'])
            )
            ->heading(__('Assets in Use'))
            ->description(__('List of devices assigned to you'))
            ->columns([
                TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->weight('bold')
                    ->copyable(),
                TextColumn::make('asset.factory.name')
                    ->label(__('Factory'))
                    ->badge()
                    ->placeholder(__('N/A')),
                TextColumn::make('asset.hardware.hardwareType.hardware_type')
                    ->label(__('Type'))
                    ->badge()
                    ->color('primary')
                    ->placeholder(__('N/A')),
                TextColumn::make('asset.asset')
                    ->label(__('Device Name')),
                TextColumn::make('asset.hardware.specifications')
                    ->label(__('Specifications'))
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->asset?->hardware?->specifications)
                    ->placeholder(__('N/A')),
                TextColumn::make('start_date')
                    ->label(__('Received Date'))
                    ->date(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label(__('Details'))
                    ->icon('heroicon-o-eye')
                    ->url(fn($record) => route('filament.app.resources.assignments.index')), // Point to the list since view is redirected
            ]);
    }
}
