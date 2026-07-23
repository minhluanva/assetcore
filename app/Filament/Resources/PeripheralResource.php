<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PeripheralResource\Pages;
use App\Models\Peripheral;
use App\Models\PeripheralType;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class PeripheralResource extends Resource
{
    protected static ?string $model = Peripheral::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    public static function getModelLabel(): string
    {
        return __('Peripheral');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Peripherals');
    }

    public static function getNavigationLabel(): string
    {
        return __('Peripherals');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Manage Assets');
    }

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('asset_id')
                    ->label(__('Asset ID'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('asset.assetStatus.asset_status')
                    ->label(__('Asset Status'))
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color(fn($record) => $record->asset->assetStatus?->color?->getColor())
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('peripheralsType.peripherals_type')
                    ->label(__('Peripherals Type'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('asset.model.brand.name')
                    ->label(__('Brand'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('asset.model.name')
                    ->label(__('Model'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('specifications')
                    ->label(__('Specifications'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->limit(20)
                    ->placeholder(__('N/A')),
                TextColumn::make('IS_Code')
                    ->label(__('Serial Number'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('manufacturer')
                    ->label(__('Manufacturer'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->limit(20)
                    ->placeholder(__('N/A')),
                TextColumn::make('warranty_expiration')
                    ->label(__('Warranty Expiration'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->dateTime()
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
            ])
            ->filters([
                SelectFilter::make('peripherals_type')
                    ->label(__('Filter by Peripherals Type'))
                    ->searchable()
                    ->indicator(__('Peripherals Type'))
                    ->options(function () {
                        return PeripheralType::whereNotNull('peripherals_type')
                            ->pluck('peripherals_type', 'id')
                            ->filter(fn($value) => !is_null($value))
                            ->toArray();
                    }),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make()
                        ->url(fn(Peripheral $record) => route('filament.admin.resources.assets.edit', ['record' => $record])),
                    Tables\Actions\ViewAction::make()
                        ->url(fn(Peripheral $record) => route('filament.admin.resources.assets.view', ['record' => $record])),
                ])
                ->icon('heroicon-m-ellipsis-vertical')
                ->label(''),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('asset_id', 'desc')
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPeripherals::route('/'),
            'create' => AssetResource\Pages\CreateAsset::route('/create'),
            'view' => AssetResource\Pages\ViewAsset::route('/{record}'),
            'edit' => AssetResource\Pages\EditAsset::route('/{asset_id}/edit'),
        ];
    }
}
