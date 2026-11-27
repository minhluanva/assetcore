<?php

namespace App\Filament\Resources;
use App\Filament\Resources\HardwareResource\Pages;
use App\Models\Hardware;
use App\Models\HardwareType;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Actions\ActionGroup;
class HardwareResource extends Resource
{
    protected static ?string $model = Hardware::class;

    protected static bool $shouldRegisterNavigation = false; //ẩn Hardware

    protected static ?string $navigationIcon = 'heroicon-o-server-stack';

    public static function getModelLabel(): string
    {
        return __('Hardware');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Hardware');
    }

    public static function getNavigationLabel(): string
    {
        return __('Hardware');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Manage Assets');
    }

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'asset.assetStatus.color',
                'hardwareType',
                'asset.model',
                'asset.currentAssignment.user'
            ]))
            ->columns([
                // TextColumn::make('asset_id')->label('Asset ID')
                //     ->sortable()
                //     ->searchable()
                //     ->copyable()
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->placeholder('N/A'),
                // TextColumn::make('id')->label('Hardware ID')
                //     ->sortable()
                //     ->searchable()
                //     ->copyable()
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->placeholder('N/A'),
                TextColumn::make('index')
                    ->label(__('No'))
                    ->rowIndex()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset / IS Code'))
                    ->formatStateUsing(function ($state, $record) {
                        $isCode = $record->IS_Code;
                        return new \Illuminate\Support\HtmlString("
                            <div class='leading-tight'>
                                <span class='text-sm font-medium'>{$state}</span><br>
                                <span class='text-xs text-gray-500'>{$isCode}</span>
                            </div>
                        ");
                    })
                    ->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('asset', function ($q) use ($search) {
                            $q->where('Asset_Code', 'like', "%{$search}%");
                        })->orWhere('hardware.IS_Code', 'like', "%{$search}%");
                    })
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
                TextColumn::make('hardwareType.hardware_type')
                    ->label(__('Hardware Type'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                // TextColumn::make('asset.model.brand.name')
                //     ->searchable()
                //     ->sortable()
                //     ->label('Brand')
                //     ->copyable()
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->placeholder('N/A'),
                TextColumn::make('asset.model.name')
                    ->searchable()
                    ->sortable()
                    ->label(__('Model'))
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                TextColumn::make('specifications')
                    ->searchable()
                    ->sortable()
                    ->label(__('Specifications'))
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(fn($record) => $record->specifications)
                    ->limit(70)
                    ->placeholder(__('N/A'))
                    ->extraAttributes(['class' => 'leading-tight text-xs']),

                // TextColumn::make('manufacturer')
                //     ->searchable()
                //     ->sortable()
                //     ->copyable()
                //     ->label('Manufacturer')
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->limit(20)
                //     ->placeholder('N/A'),
                // TextColumn::make('mac_address')
                //     ->searchable()
                //     ->sortable()
                //     ->label('MAC Address')
                //     ->copyable()
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->limit(20)
                //     ->placeholder('N/A'),
                // TextColumn::make('accessories')
                //     ->searchable()
                //     ->sortable()
                //     ->label('Accessories')
                //     ->copyable()
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->limit(20)
                //     ->placeholder('N/A'),
                // TextColumn::make('warranty_expiration')
                //     ->sortable()
                //     ->searchable()
                //     ->label('Warranty Expiration')
                //     ->copyable()
                //     ->copyMessage('Copied!')
                //     ->tooltip('Click to copy')
                //     ->placeholder('N/A'),
                TextColumn::make('asset.currentAssignment.user.name')
                    ->label(__('Current Holder'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->placeholder(__('In Stock'))
                    ->toggleable(),
                TextColumn::make('bitlocker_status')
                    ->label(__('BitLocker Status'))
                    ->getStateUsing(fn (Hardware $record) => $record->resolveEffectiveBitlockerDisplay($record->asset?->asset_status)['label'])
                    ->badge()
                    ->color(fn (Hardware $record) => $record->resolveEffectiveBitlockerDisplay($record->asset?->asset_status)['color'])
                    ->tooltip(function (Hardware $record) {
                        $resolved = $record->resolveEffectiveBitlockerDisplay($record->asset?->asset_status);
                        if ($resolved['status'] === 'enabled') {
                            return $resolved['drives_summary'] ? __('Drive') . ': ' . $resolved['drives_summary'] : null;
                        }
                        return $resolved['reason'] ? __('Reason') . ': ' . $resolved['reason'] : null;
                    })
                    ->description(function (Hardware $record) {
                        $resolved = $record->resolveEffectiveBitlockerDisplay($record->asset?->asset_status);
                        if ($resolved['status'] === 'enabled') {
                            if (!$resolved['drives_summary']) {
                                return null;
                            }
                            $safeSummary = e($resolved['drives_summary']);
                            return new \Illuminate\Support\HtmlString("<span class='text-[11px] font-medium text-emerald-600 dark:text-emerald-400 leading-tight block mt-0.5'>{$safeSummary}</span>");
                        }
                        if (empty($resolved['reason'])) {
                            return null;
                        }
                        $limited = e(\Illuminate\Support\Str::limit($resolved['reason'], 32));
                        return new \Illuminate\Support\HtmlString("<span class='text-[11px] italic text-amber-600 dark:text-amber-400 leading-tight block mt-0.5'>{$limited}</span>");
                    })
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('bitlocker_recovery_key')
                    ->label(__('BitLocker Key'))
                    ->getStateUsing(function (Hardware $record) {
                        $canView = Hardware::canUserViewBitlockerKey();
                        return $record->formatBitlockerKeysForDisplay($canView);
                    })
                    ->copyable(fn ($state) => !empty($state) && Hardware::canUserViewBitlockerKey())
                    ->extraAttributes(['class' => 'whitespace-pre-line font-mono text-xs'])
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                TextColumn::make('updated_at')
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
                SelectFilter::make('asset_status')
                    ->label(__('Filter by Asset Status'))
                    ->indicator(__('Asset Status'))
                    ->relationship('asset.assetStatus', 'asset_status'),
                SelectFilter::make('hardware_type')
                    ->label(__('Filter by Hardware Type'))
                    ->searchable()
                    ->indicator(__('Hardware Type'))
                    ->options(function () {
                        return HardwareType::whereNotNull('hardware_type')
                            ->pluck('hardware_type', 'id')
                            ->filter(fn($value) => !is_null($value))
                            ->toArray();
                    }),
                SelectFilter::make('bitlocker_status')
                    ->label(__('Filter by BitLocker Status'))
                    ->indicator(__('BitLocker'))
                    ->options([
                        'enabled' => __('Enabled'),
                        'disabled' => __('Disabled'),
                    ]),
            ])
            
->actions([
    ActionGroup::make([
        Tables\Actions\ViewAction::make()
            ->url(fn (Hardware $record) => route(
                'filament.admin.resources.assets.view',
                ['record' => $record]
            )),

        Tables\Actions\EditAction::make()
            ->url(fn (Hardware $record) => route(
                'filament.admin.resources.assets.edit',
                ['record' => $record]
            )),
    ])
    ->icon('heroicon-m-ellipsis-vertical') // icon 3 chấm
    ->label(''), // không hiện chữ, chỉ hiện icon
])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('asset_id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHardware::route('/'),
            'create' => AssetResource\Pages\CreateAsset::route('/create'),
            'view' => AssetResource\Pages\ViewAsset::route('/{record}'),
            'edit' => AssetResource\Pages\EditAsset::route('/{asset_id}/edit'),
        ];
    }
}
