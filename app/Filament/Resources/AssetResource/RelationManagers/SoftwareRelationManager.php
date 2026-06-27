<?php

namespace App\Filament\Resources\AssetResource\RelationManagers;

use App\Models\AssetStatus;
use App\Models\Hardware;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Forms;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use App\Models\Software;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class SoftwareRelationManager extends RelationManager
{
    protected static string $relationship = 'installedSoftware';

    protected static ?string $title = 'Installed Software';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Installed Software');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->asset_type === 'hardware';
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('asset.id')
                    ->label(__('Asset ID'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('asset.model.brand.name')
                    ->label(__('Brand'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('asset.asset_status')
                    ->label(__('Asset Status'))
                    ->sortable()
                    ->searchable()
                    ->getStateUsing(function (Software $record): string {  // Changed from Hardware to Software
                        Log::info("Here!", $record->toArray());
                        $assetStatus = AssetStatus::find($record->asset->asset_status);
                        return $assetStatus ? $assetStatus->asset_status : __('N/A');
                    })
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('version')
                    ->label(__('Version'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('license_key')
                    ->label(__('License Key'))
                    ->searchable(),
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
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Tables\Actions\DeleteBulkAction::make(),
                    // Tables\Actions\DetachAction::make(),
                ]),
            ]);
    }
}
