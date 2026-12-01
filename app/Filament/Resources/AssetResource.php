<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetResource\Pages;
use App\Models\Asset;
use App\Models\AssetStatus;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\AssetResource\RelationManagers\AssignmentsRelationManager;
use App\Filament\Resources\AssetResource\RelationManagers\HandoversRelationManager;
use App\Filament\Resources\AssignmentResource;
use App\Filament\Resources\AssetResource\RelationManagers\HardwareRelationManager;
use App\Filament\Resources\AssetResource\RelationManagers\SoftwareRelationmanager;
use App\Models\Lifecycle;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms;
use Filament\Tables\Actions\ActionGroup;

class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static bool $shouldRegisterNavigation = false;  //ẩn Asset

    protected static ?array $assetStatusOptions = null;

    public static function getAssetStatusOptions(): array
    {
        if (self::$assetStatusOptions === null) {
            self::$assetStatusOptions = \App\Models\AssetStatus::pluck('asset_status', 'id')->toArray();
        }
        return self::$assetStatusOptions;
    }

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';

    public static function getModelLabel(): string
    {
        return __('Asset');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Assets');
    }

    public static function getNavigationLabel(): string
    {
        return __('Assets');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Manage Assets');
    }

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('index')
                    ->label(__('No'))
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->rowIndex(), // 🔥 auto 1,2,3...
                // TextColumn::make('id')
                //     ->label('Asset ID')
                //     ->sortable()
                //     ->toggleable(isToggledHiddenByDefault: false)
                //     ->searchable(query: function (Builder $query, string $search): Builder {
                //         return $query->orWhere('assets.id', 'like', "%{$search}%");
                //     })
                //     ->placeholder('N/A'),
                TextColumn::make('Asset_Code')
                    ->label(__('Asset Code'))
                    ->default(__('N/A'))
                    ->formatStateUsing(function ($state, $record) {
                        $displayState = $state ?: __('N/A');
                        $isCode = $record->hardware?->IS_Code;
                        if ($isCode) {
                            return new \Illuminate\Support\HtmlString("
                                <div class='leading-tight'>
                                    <span class='text-sm font-medium'>{$displayState}</span><br>
                                    <span class='text-xs text-gray-500'>{$isCode}</span>
                                </div>
                            ");
                        }
                        return $displayState;
                    })
                    ->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where('assets.Asset_Code', 'like', "%{$search}%")
                            ->orWhere('hardware.IS_Code', 'like', "%{$search}%");
                    })
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->placeholder(__('N/A')),
                TextColumn::make('asset_type')
                    ->label(__('Asset Type'))
                    ->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where('assets.asset_type', 'like', "%{$search}%");
                    })
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                TextColumn::make('model.brand.name')
                    ->label(__('Brand'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                TextColumn::make('model.name')
                    ->label(__('Model'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                TextColumn::make('factory.name')
                    ->label(__('Factory'))
                    ->badge()
                    ->placeholder(__('Unassigned'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\SelectColumn::make('asset_status')
                    ->label(__('Asset Status'))
                    ->options(fn() => static::getAssetStatusOptions())
                    ->sortable()
                    ->searchable()
                    ->rules(['required']),
                TextColumn::make('details')
                    ->label(__('Cấu hình (RAM, SSD...)'))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->orWhere('hardware.specifications', 'like', "%{$search}%")
                            ->orWhere('software.version', 'like', "%{$search}%")
                            ->orWhere('peripherals.specifications', 'like', "%{$search}%");
                    })
                    ->getStateUsing(fn($record) => $record->details)
                    ->limit(30)
                    ->tooltip(fn($record) => $record->details)
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->placeholder(__('N/A'))
                    ->extraAttributes(['class' => 'leading-tight text-xs']),
                TextColumn::make('remarks')
                    ->label(__('Ghi chú'))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where('assets.remarks', 'like', "%{$search}%");
                    })
                    ->limit(70)
                    ->wrap()
                    ->tooltip(fn($record) => $record->remarks)
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->placeholder(__('N/A'))
                    ->extraAttributes(['class' => 'leading-tight text-xs']),
                TextColumn::make('lifecycle.usage_years')
                    ->label(__('Usage Age'))
                    ->formatStateUsing(function ($state, $record) {
                        $acquisitionDate = $record->lifecycle?->acquisition_date;
                        if (!$acquisitionDate) return __('N/A');
                        
                        $exactMonths = \Carbon\Carbon::parse($acquisitionDate)->diffInMonths(now(), true);
                        $months = round($exactMonths);
                        
                        if ($months < 1) {
                            return '< 1 ' . __('month');
                        } elseif ($months < 12) {
                            return $months . ' ' . __('months');
                        }
                        
                        $years = round($exactMonths / 12, 1);
                        return $years . ' ' . __('years');
                    })
                    ->sortable(query: function (Builder $query, string $direction) {
                        return $query->orderBy(
                            \App\Models\Lifecycle::select('acquisition_date')
                                ->whereColumn('lifecycles.asset_id', 'assets.id')
                                ->limit(1),
                            $direction === 'asc' ? 'desc' : 'asc' // Ngày mua càng cũ thì số năm sử dụng càng cao
                        );
                    })
                    ->color(fn($record): ?string => match (true) {
                        !$record->lifecycle?->lifecycle_duration => null, // No color if duration not set
                        $record->lifecycle?->usage_years >= $record->lifecycle->lifecycle_duration => 'danger',
                        $record->lifecycle?->usage_years >= ($record->lifecycle->lifecycle_duration - 3) => 'warning',
                        default => 'success',
                    })
                    ->badge()
                    ->placeholder(__('N/A')),
                TextColumn::make('lifecycle_status')
                    ->label(__('Lifecycle Status'))
                    ->tooltip(__('Lifecycle Status is determined by the asset type and lifecycle dates'))
                    ->getStateUsing(fn($record): string => $record->lifecycle_status_sql ?? ($record->lifecycle?->getLifecycleStatus() ?? 'Unknown'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Active' => 'success',
                        'Nearing Retirement' => 'warning',
                        'End of Life (EOL)' => 'danger',
                        'Renewal Due' => 'warning',
                        'Expired' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => __($state))
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('currentAssignment.user.name')
                    ->label(__('Current Holder'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->placeholder(__('In Stock'))
                    ->toggleable(),
                TextColumn::make('lifecycle.acquisition_date')
                    ->label(__('Acquisition Date'))
                    ->date(__('date_format'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->orWhere('assets.created_at', 'like', "%{$search}%");
                    })
                    ->placeholder(__('N/A')),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->orWhere('assets.updated_at', 'like', "%{$search}%");
                    })
                    ->placeholder(__('N/A')),
            ])
            ->filters([
                SelectFilter::make('factory_id')
                    ->label(__('Factory / Location'))
                    ->indicator(__('Factory'))
                    ->searchable()
                    ->preload()
                    ->options(fn () => \App\Models\DeviceLocation::getSelectOptions()),
                SelectFilter::make('asset_status')
                    ->label(__('Filter by Asset Status'))
                    ->searchable()
                    ->indicator(__('Asset Status'))
                    ->options(fn () => static::getAssetStatusOptions())
                    ->preload(),
                SelectFilter::make('lifecycle_status')
                    ->label(__('Filter by Lifecycle Status'))
                    ->indicator(__('Lifecycle Status'))
                    ->options(Lifecycle::getLifecycleStatusOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->whereHas('lifecycle', fn(Builder $lifecycleQuery) => $lifecycleQuery->withLifecycleStatus($data['value']));
                    }),
                Tables\Filters\TernaryFilter::make('is_in_stock')
                    ->label(__('In Stock'))
                    ->placeholder(__('All Assets'))
                    ->trueLabel(__('Only In Stock'))
                    ->falseLabel(__('Only Assigned'))
                    ->queries(
                        true: fn (Builder $query) => $query->where('asset_status', 1)
                            ->whereDoesntHave('assignments', fn ($q) => $q->whereNull('end_date')),
                        false: fn (Builder $query) => $query->whereHas('assignments', fn ($q) => $q->whereNull('end_date')),
                    ),
            ])


            ->actions([
                ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->label(''),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('move_to_factory')
                        ->label(__('Move to Factory'))
                        ->icon('heroicon-o-building-office-2')
                        ->color('primary')
                        ->deselectRecordsAfterCompletion()
                        ->form([
                            Forms\Components\Select::make('factory_id')
                                ->label(__('Destination Factory / Location'))
                                ->options(fn () => \App\Models\DeviceLocation::getSelectOptions())
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data): void {
                            $ids = $records->pluck('id')->filter()->values()->all();
                            if (empty($ids)) {
                                return;
                            }
                            $factoryId = (int) $data['factory_id'];
                            $factoryName = \App\Models\DeviceLocation::find($factoryId)?->name ?? '';
                            Asset::whereIn('id', $ids)->update([
                                'factory_id' => $factoryId,
                                'updated_at' => now(),
                            ]);
                            \App\Observers\AssetObserver::flushCaches();
                            Notification::make()
                                ->title(__('Moved to :factory', ['factory' => $factoryName]))
                                ->success()
                                ->send();
                        }),
                    Tables\Actions\BulkAction::make('create_maintenance_plan')
                        ->label(__('Schedule Maintenance Plan'))
                        ->icon('heroicon-o-wrench-screwdriver')
                        ->color('warning')
                        ->form([
                            Forms\Components\DatePicker::make('scheduled_date')
                                ->label(__('Scheduled Maintenance Date'))
                                ->default(now()->addDays(7))
                                ->required(),

                            Forms\Components\Select::make('priority')
                                ->label(__('Priority Level'))
                                ->options([
                                    'Low' => __('Low'),
                                    'Medium' => __('Medium'),
                                    'High' => __('High'),
                                    'Critical' => __('Critical'),
                                ])
                                ->default('Medium')
                                ->required(),

                            Forms\Components\Textarea::make('issue_description')
                                ->label(__('Maintenance Description / Notes'))
                                ->default(__('Routine hardware maintenance, cleaning, and inspection.'))
                                ->rows(3)
                                ->required(),

                            Forms\Components\Toggle::make('send_notification')
                                ->label(__('Send Email Notification to Assigned Users?'))
                                ->default(true)
                                ->helperText(__('Ask for confirmation: If enabled, an email notification will be sent to the user currently assigned to each asset.')),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $createdCount = 0;

                            foreach ($records as $asset) {
                                $user = $asset->currentAssignment?->user;

                                $ticket = \App\Models\SupportTicket::create([
                                    'type' => 'maintenance',
                                    'user_id' => $user?->id ?? auth()->id(),
                                    'asset_id' => $asset->id,
                                    'scheduled_date' => $data['scheduled_date'],
                                    'issue_description' => $data['issue_description'],
                                    'priority' => $data['priority'],
                                    'status' => 'Open',
                                    'mail_sent' => false,
                                ]);

                                if (! empty($data['send_notification']) && $user && $user->email) {
                                    try {
                                        $user->notify(new \App\Notifications\FlexibleNotification([
                                            'via' => ['mail'],
                                            'title' => __('Maintenance Plan Scheduled'),
                                            'message' => __('Your assigned device (:code - :name) is scheduled for maintenance on :date.', [
                                                'code' => $asset->Asset_Code ?? 'N/A',
                                                'name' => $asset->asset ?? 'Device',
                                                'date' => \Carbon\Carbon::parse($data['scheduled_date'])->format('d/m/Y'),
                                            ]),
                                            'actionLabel' => __('View Tickets'),
                                            'actionUrl' => url('/user/support-tickets'),
                                            'type' => 'info',
                                        ]));
                                        $ticket->update(['mail_sent' => true]);
                                    } catch (\Throwable $e) {
                                        Log::error("Failed sending maintenance email to user {$user->id}: " . $e->getMessage());
                                    }
                                }

                                $createdCount++;
                            }

                            Notification::make()
                                ->title(__('Maintenance Plan Created'))
                                ->body(__('Successfully created maintenance tickets for :count assets.', ['count' => $createdCount]))
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])

            ->defaultSort('assets.id', 'desc')
            ->modifyQueryUsing(function (Builder $query) {
                $query->with(['factory', 'assetStatus.color', 'currentAssignment.user', 'model.brand', 'lifecycle'])
                    ->leftJoin('hardware', 'assets.id', '=', 'hardware.asset_id')
                    ->leftJoin('software', 'assets.id', '=', 'software.asset_id')
                    ->leftJoin('peripherals', 'assets.id', '=', 'peripherals.asset_id')
                    ->leftJoin('lifecycles', 'lifecycles.asset_id', '=', 'assets.id')
                    ->leftJoin('license_types as _lt', '_lt.id', '=', 'software.license_type')
                    ->select(
                        'assets.*',
                        'hardware.specifications as hardware_specifications',
                        'software.version as software_version',
                        'peripherals.specifications as peripherals_specifications',
                    )
                    ->addSelect(Lifecycle::getStatusSqlExpression('lifecycles', 'assets'));
            })
            ->deferLoading();
    }

    public static function getRelations(): array
    {
        return [
            AssignmentsRelationManager::class,
            HandoversRelationManager::class,
            // SoftwareRelationmanager::class,
            // HardwareRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssets::route('/'),
            'create' => Pages\SelectAssetType::route('/create'),
            'create-hardware' => Pages\CreateHardwareAsset::route('/create-hardware'),
            'create-software' => Pages\CreateSoftwareAsset::route('/create-software'),
            'create-peripherals' => Pages\CreatePeripheralsAsset::route('/create-peripherals'),
            'view' => Pages\ViewAsset::route('/{record}'),
            'edit' => Pages\EditAsset::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [
            'Asset_Code', 
            'remarks',
            'currentAssignment.user.name',
            'currentAssignment.user.id_num',
            'hardware.IS_Code',
            'hardware.mac_address'
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()
            ->with(['currentAssignment.user', 'assetStatus', 'hardware']);
    }

    public static function getGlobalSearchResultTitle(\Illuminate\Database\Eloquent\Model $record): string
    {
        /** @var \App\Models\Asset $record */
        return $record->Asset_Code . ' - ' . $record->asset;
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        /** @var \App\Models\Asset $record */
        $details = [
            'Type' => __(ucfirst($record->asset_type)),
            'Status' => $record->assetStatus?->asset_status ?? __('N/A'),
        ];

        if ($record->currentAssignment?->user) {
            $employeeId = $record->currentAssignment->user->manv ?: $record->currentAssignment->user->id_num;
            $details['Holder'] = $record->currentAssignment->user->name . ' (' . $employeeId . ')';
        }

        return $details;
    }

    public static function getGlobalSearchResultUrl(\Illuminate\Database\Eloquent\Model $record): ?string
    {
        if (! AssignmentResource::hasPage('edit') || ! AssignmentResource::canEdit($record)) {
            return null;
        }

        /** @var \App\Models\Asset $record */
        $recordKey = $record->currentAssignment?->id ?: 'asset_' . $record->id;

        return AssignmentResource::getUrl('edit', ['record' => $recordKey]);
    }
}
