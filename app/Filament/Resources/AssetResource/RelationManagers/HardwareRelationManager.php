<?php

namespace App\Filament\Resources\AssetResource\RelationManagers;

use App\Models\AssetStatus;
use App\Models\Software;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Forms;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use App\Models\Hardware;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class HardwareRelationManager extends RelationManager
{
    protected static string $relationship = 'installedHardware';

    protected static ?string $title = 'Installed On Hardware';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Installed On Hardware');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->asset_type === 'software';
    }

    /**
     * Bảng AssetStatus rất nhỏ và ít đổi, nên load 1 lần cho cả bảng
     * thay vì AssetStatus::find() lặp lại cho mỗi dòng (N+1).
     */
    protected static ?\Illuminate\Support\Collection $assetStatuses = null;

    protected static function assetStatuses(): \Illuminate\Support\Collection
    {
        return static::$assetStatuses ??= AssetStatus::pluck('asset_status', 'id');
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
                TextColumn::make('asset.model.name')
                    ->label(__('Model'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('asset.asset_status')
                    ->label(__('Asset Status'))
                    ->sortable()
                    ->searchable()
                    ->getStateUsing(fn (Hardware $record): string => static::assetStatuses()->get($record->asset->asset_status) ?? __('N/A'))
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('hardware_type')
                    ->label(__('Hardware Type'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('IS_Code')
                    ->label(__('Serial Number'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('manufacturer')
                    ->label(__('Manufacturer'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('mac_address')
                    ->label(__('MAC Address'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('warranty_expiration')
                    ->label(__('Warranty Expiration'))
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ]);
    }
}