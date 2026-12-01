<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WifiAccessPointResource\Pages;
use App\Models\NetworkInfrastructure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WifiAccessPointResource extends Resource
{
    protected static ?string $model = NetworkInfrastructure::class;

    protected static ?string $navigationIcon = 'heroicon-o-wifi';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Infrastructure');
    }

    public static function getModelLabel(): string
    {
        return __('WiFi Access Point');
    }

    public static function getPluralModelLabel(): string
    {
        return __('WiFi Access Points');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) NetworkInfrastructure::getCategoryCountCached('wifi');
    }

    /**
     * Scope all queries to only show WiFi category.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('location')->where('category', 'wifi');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Basic Information'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('Name'))
                            ->placeholder('e.g. Guest room, Office-Production, Product01')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('vlan_id')
                            ->label(__('VLAN ID'))
                            ->placeholder('e.g. 10, 19, 100')
                            ->live()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('ip_address')
                            ->label(__('IP Address'))
                            ->placeholder('e.g. 192.168.19.151')
                            ->ip()
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('suggest_ip')
                                    ->icon('heroicon-m-sparkles')
                                    ->color('success')
                                    ->tooltip(__('Gợi ý IP trống theo VLAN'))
                                    ->action(function ($get, $set) {
                                        $vlanId = $get('vlan_id');
                                        $suggestedIp = \App\Services\IpamService::getNextAvailableIpForVlan($vlanId);
                                        if ($suggestedIp) {
                                            $set('ip_address', $suggestedIp);
                                            \Filament\Notifications\Notification::make()
                                                ->success()
                                                ->title(__('Đã gợi ý IP trống: ') . $suggestedIp)
                                                ->body(__('Tự động điền IP khả dụng tiếp theo trong VLAN ') . ($vlanId ?: 'mặc định') . '.')
                                                ->send();
                                        } else {
                                            \Filament\Notifications\Notification::make()
                                                ->warning()
                                                ->title(__('Không tìm thấy IP trống'))
                                                ->body(__('Tất cả các IP trong VLAN này đã được sử dụng hết.'))
                                                ->send();
                                        }
                                    })
                            )
                            ->unique(table: 'network_infrastructure', column: 'ip_address', ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('category', 'wifi')),
                        Forms\Components\TextInput::make('mac_address')
                            ->label(__('MAC Address'))
                            ->placeholder('e.g. f4:92:bf:c0:e6:f5')
                            ->maxLength(17)
                            ->unique(table: 'network_infrastructure', column: 'mac_address', ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('category', 'wifi')),
                        Forms\Components\Select::make('ap_type')
                            ->label(__('AP Type'))
                            ->options([
                                'Pro' => 'Pro',
                                'LR'  => 'LR',
                            ])
                            ->searchable()
                            ->nullable(),
                        Forms\Components\Select::make('status')
                            ->label(__('Status'))
                            ->options([
                                'active'      => __('Active'),
                                'inactive'    => __('Inactive'),
                                'maintenance' => __('Maintenance'),
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make(__('Location'))
                    ->schema([
                        \App\Filament\Support\InfrastructureFactoryHelper::getLocationFormField(),
                        Forms\Components\Select::make('area')
                            ->label(__('Area'))
                            ->options(function () {
                                // Build options from existing data + predefined list
                                $existing = NetworkInfrastructure::whereNotNull('area')
                                    ->distinct()
                                    ->pluck('area', 'area')
                                    ->toArray();

                                $predefined = [
                                    'Office'    => 'Office',
                                    'Carseat'   => 'Carseat',
                                    'Armcuff'   => 'Armcuff',
                                    'Warehouse' => 'Warehouse',
                                    'Server'    => 'Server',
                                    'MIC'       => 'MIC',
                                    'Outsite'   => 'Outsite',
                                ];

                                return array_merge($predefined, $existing);
                            })
                            ->searchable()
                            ->nullable()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('area')
                                    ->label(__('New Area Name'))
                                    ->required(),
                            ])
                            ->createOptionUsing(fn (array $data) => $data['area']),
                    ])->columns(2),

                Forms\Components\Section::make(__('Notes'))
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label(__('Notes'))
                            ->columnSpanFull(),
                    ]),

                // Hidden field to always set category = 'wifi'
                Forms\Components\Hidden::make('category')
                    ->default('wifi'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label(__('No'))
                    ->rowIndex(),
                \App\Filament\Support\InfrastructureFactoryHelper::getLocationColumn(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label(__('IP Address'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage(__('Copied!')),
                Tables\Columns\TextColumn::make('vlan_id')
                    ->label(__('VLAN ID'))
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('mac_address')
                    ->label(__('MAC Address'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('area')
                    ->label(__('Area'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Office'    => 'info',
                        'Warehouse' => 'warning',
                        'Server'    => 'danger',
                        'Carseat'   => 'success',
                        'Armcuff'   => 'gray',
                        'MIC'       => 'primary',
                        default     => 'gray',
                    })
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('ap_type')
                    ->label(__('AP Type'))
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active'      => 'success',
                        'inactive'    => 'gray',
                        'maintenance' => 'warning',
                        default       => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active'      => __('Active'),
                        'inactive'    => __('Inactive'),
                        'maintenance' => __('Maintenance'),
                        default       => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime(__('datetime_format'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                \App\Filament\Support\InfrastructureFactoryHelper::getLocationFilter(),
                Tables\Filters\SelectFilter::make('area')
                    ->label(__('Area'))
                    ->options(function () {
                        return NetworkInfrastructure::wifi()
                            ->whereNotNull('area')
                            ->distinct()
                            ->pluck('area', 'area')
                            ->toArray();
                    })
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('ap_type')
                    ->label(__('AP Type'))
                    ->options([
                        'Pro' => 'Pro',
                        'LR'  => 'LR',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active'      => __('Active'),
                        'inactive'    => __('Inactive'),
                        'maintenance' => __('Maintenance'),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    \App\Filament\Support\InfrastructureFactoryHelper::getMoveToFactoryBulkAction(),
                    Tables\Actions\BulkAction::make('export_excel')
                        ->label(__('Export Selected Excel'))
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            return \Maatwebsite\Excel\Facades\Excel::download(
                                new \App\Exports\WifiAccessPointExport($records),
                                'wifi_access_points_selected_' . now()->format('Y_m_d_His') . '.xlsx'
                            );
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->deselectAllRecordsWhenFiltered(false)
            ->defaultSort('id', 'asc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListWifiAccessPoints::route('/'),
            'create' => Pages\CreateWifiAccessPoint::route('/create'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view_any_wifi::access::point') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create_wifi::access::point') ?? false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->can('update_wifi::access::point') ?? false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->can('delete_wifi::access::point') ?? false;
    }
}
