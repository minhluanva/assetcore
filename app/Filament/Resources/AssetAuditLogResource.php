<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetAuditLogResource\Pages;
use App\Models\AssetAuditLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AssetAuditLogResource extends Resource
{
    protected static ?string $model = AssetAuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Security');
    }

    public static function getModelLabel(): string
    {
        return __('Audit Log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Audit Logs');
    }

    public static function getNavigationLabel(): string
    {
        return __('Audit Logs');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->hasRole('super_admin') || $user->hasRole('Admin') || $user->can('view_any_asset'));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'asset.hardware']))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Time'))
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('Performed By'))
                    ->searchable()
                    ->placeholder(__('System')),
                TextColumn::make('action')
                    ->label(__('Action'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => AssetAuditLog::actionOptions()[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'bitlocker_updated', 'bitlocker_imported' => 'success',
                        'bitlocker_config_updated' => 'info',
                        'asset_deleted' => 'danger',
                        'qr_printed' => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset / IS Code'))
                    ->formatStateUsing(function ($state, AssetAuditLog $record) {
                        if (!$record->asset) {
                            return $record->asset_id ? "#{$record->asset_id}" : __('N/A');
                        }
                        $code = $record->asset->Asset_Code ?: 'N/A';
                        $is = $record->asset->hardware?->IS_Code;
                        return $is ? "{$code} ({$is})" : $code;
                    })
                    ->searchable(query: function ($query, string $search) {
                        return $query->whereHas('asset', function ($q) use ($search) {
                            $q->where('Asset_Code', 'like', "%{$search}%")
                                ->orWhereHas('hardware', fn ($hq) => $hq->where('IS_Code', 'like', "%{$search}%"));
                        });
                    })
                    ->url(fn (AssetAuditLog $record) => $record->asset ? AssetResource::getUrl('view', ['record' => $record->asset]) : null),
                TextColumn::make('description')
                    ->label(__('Details'))
                    ->wrap()
                    ->searchable(),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label(__('Action'))
                    ->options(AssetAuditLog::actionOptions()),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([15, 25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssetAuditLogs::route('/'),
        ];
    }
}
