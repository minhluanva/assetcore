<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LifecycleResource\Pages;
use App\Models\Lifecycle;
use Filament\Resources\Resource;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;

class LifecycleResource extends Resource
{
    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('Lifecycle');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Lifecycles');
    }

    public static function getNavigationLabel(): string
    {
        return __('Lifecycles');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    protected static ?int $navigationSort = 6;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label(__('ID'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('asset.id')
                    ->label(__('Asset ID'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->sortable()
                    ->searchable()
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('asset.asset_type')
                    ->label(__('Asset Type'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('asset.asset')
                    ->label(__('Asset'))
                    ->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->orWhereHas('asset.model.brand', function ($query) use ($search) {
                            $query->where('brands.name', 'like', "%{$search}%");
                        })
                            ->orWhereHas('asset.model', function ($query) use ($search) {
                                $query->where('models.name', 'like', "%{$search}%");
                            });
                    })
                    ->placeholder(__('N/A'))
                    ->url(fn(Lifecycle $record): string => route('filament.admin.resources.assets.view', ['record' => $record->asset_id])),
                TextColumn::make('asset.software.licenseType.license_type')
                    ->label(__('Subscription Type'))
                    ->sortable()
                    ->searchable()
                    ->placeholder(__('Hardware Asset')),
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
                TextColumn::make('lifecycle_status')
                    ->tooltip(__('Lifecycle Status is determined by the asset type and lifecycle dates'))
                    ->label(__('Lifecycle Status'))
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->getStateUsing(fn(Lifecycle $record): string => $record->lifecycle_status_sql ?? $record->getLifecycleStatus())
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Active' => 'success',
                        'Nearing Retirement' => 'warning',
                        'End of Life (EOL)' => 'danger',
                        'Renewal Due' => 'warning',
                        'Expired' => 'danger',
                        'Inactive' => 'gray',
                        'Retirement Date Not Set' => 'gray',
                        'Unknown' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => __($state)),
                TextColumn::make('acquisition_date')
                    ->label(__('Acquisition Date'))
                    ->date('M d, Y')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('retirement_date')
                    ->label(__('Retirement Date'))
                    ->getStateUsing(function (Lifecycle $record): string {
                        return $record->retirement_date
                            ? Carbon::parse($record->retirement_date)->format('M d, Y') . ' (' . Carbon::parse($record->retirement_date)->diffForHumans() . ')'
                            : __('Not Set');
                    })
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),


                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('asset_status')
                    ->label(__('Filter by Asset Status'))
                    ->indicator(__('Asset Status'))
                    ->relationship('asset.assetStatus', 'asset_status'),
                SelectFilter::make('license_type')
                    ->label(__('Filter by License Type'))
                    ->indicator(__('License Type'))
                    ->relationship('asset.software.licenseType', 'license_type'),
                SelectFilter::make('lifecycle_status')
                    ->label(__('Filter by Lifecycle Status'))
                    ->indicator(__('Lifecycle Status'))
                    ->options(Lifecycle::getLifecycleStatusOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->withLifecycleStatus($data['value']);
                    }),

            ])
            ->actions([
                //
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ])
            ->modifyQueryUsing(function (Builder $query) {
                $query->with(['asset.software.licenseType', 'asset.assetStatus.color', 'asset.model.brand'])
                    ->leftJoin('assets as _a', '_a.id', '=', 'lifecycles.asset_id')
                    ->leftJoin('software as _sw', '_sw.asset_id', '=', '_a.id')
                    ->leftJoin('license_types as _lt', '_lt.id', '=', '_sw.license_type')
                    ->select('lifecycles.*')
                    ->addSelect(Lifecycle::getStatusSqlExpression('lifecycles', '_a'));
            })
            ->defaultSort('id', 'desc')
            ->deferLoading();
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLifecycles::route('/'),
        ];
    }
}
