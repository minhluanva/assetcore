<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SoftwareResource\Pages;
use App\Models\AssetStatus;
use App\Models\Software;
use App\Models\LicenseType;
use App\Models\SoftwareType;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Log;
use Filament\Tables\Actions\ActionGroup;
class SoftwareResource extends Resource
{
    protected static ?string $model = Software::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    public static function getModelLabel(): string
    {
        return __('Software');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Software');
    }

    public static function getNavigationLabel(): string
    {
        return __('Software');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Manage Assets');
    }

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => $query->with([
                'softwareType',
                'asset.assetStatus.color',
                'asset.model.brand',
                'licenseType'
            ]))
            ->columns([
                // TextColumn::make('asset.id')
                //     ->label('Asset ID')
                //     ->sortable()
                //     ->searchable()
                //     ->copyable()
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->placeholder('N/A'),
                // TextColumn::make('id')->label('Software ID')
                //     ->sortable()
                //     ->searchable()
                //     ->copyable()
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->placeholder('N/A'),
                TextColumn::make('softwareType.software_type')
                    ->label(__('Software Type'))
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

                TextColumn::make('asset.model.brand.name')
                    ->searchable()
                    ->sortable()
                    ->label(__('Brand'))
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('version')
                    ->label(__('Version'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),

                TextColumn::make('license_key')
                    ->label(__('License Key'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                // ->limit(10),
                TextColumn::make('licenseType.license_type')
                    ->label(__('License Type'))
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
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->dateTime()
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('asset_status')
                    ->label(__('Filter by Asset Status'))
                    ->indicator(__('Asset Status'))
                    ->relationship('asset.assetStatus', 'asset_status'),
                SelectFilter::make('software_type')
                    ->label(__('Filter by Software Type'))
                    ->searchable()
                    ->indicator(__('Software Type'))
                    ->options(function () {
                        return SoftwareType::whereNotNull('software_type')
                            ->pluck('software_type', 'id')
                            ->filter(fn($value) => !is_null($value))
                            ->toArray();
                    }),
                SelectFilter::make('license_type')
                    ->label(__('Filter by License Type'))
                    ->searchable()
                    ->indicator(__('License Type'))
                    ->options(function () {
                        return LicenseType::whereNotNull('license_type')
                            ->pluck('license_type', 'id')
                            ->filter(fn($value) => !is_null($value))
                            ->toArray();
                    }),
            ])


            ->actions([
                ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->url(fn(Software $record) => route(
                            'filament.admin.resources.assets.view',
                            ['record' => $record]
                        )),

                    Tables\Actions\EditAction::make()
                        ->url(fn(Software $record) => route(
                            'filament.admin.resources.assets.edit',
                            ['record' => $record]
                        )),
                ])
                    ->icon('heroicon-m-ellipsis-vertical') // icon 3 chấm
                    ->label('')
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
            'index' => Pages\ListSoftware::route('/'),
            'create' => AssetResource\Pages\CreateAsset::route('/create'),
            'view' => AssetResource\Pages\ViewAsset::route('/{record}'),
            'edit' => AssetResource\Pages\EditAsset::route('/{asset_id}/edit'),
        ];
    }
}
