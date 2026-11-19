<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeviceResource\Pages;
use App\Filament\Resources\DeviceResource\RelationManagers;
use App\Models\Device;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static ?string $navigationIcon = 'heroicon-o-server';

    public static function getNavigationGroup(): ?string
    {
        return __('Infrastructure');
    }

    public static function getModelLabel(): string
    {
        return __('Device');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Devices');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Basic Information'))
                    ->schema([
                        Forms\Components\TextInput::make('device_name')
                            ->label(__('Device Name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('device_type_id')
                            ->label(__('Device Type'))
                            ->relationship('deviceType', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('model')
                            ->label(__('Model')),
                        Forms\Components\Select::make('status')
                            ->label(__('Status'))
                            ->options([
                                'active' => __('Active'),
                                'inactive' => __('Inactive'),
                                'maintenance' => __('Maintenance'),
                                'decommissioned' => __('Decommissioned'),
                            ])
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make(__('Location & Rack'))
                    ->schema([
                        Forms\Components\Select::make('location_id')
                            ->label(__('Location'))
                            ->helperText(__('Select the location / site where this device is installed'))
                            ->options(fn() => \App\Models\DeviceLocation::active()->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateHydrated(function (Forms\Set $set, ?\App\Models\Device $record) {
                                if ($record) {
                                    $set('location_id', $record->location_id ?? $record->rack?->location_id);
                                }
                            })
                            ->afterStateUpdated(fn(Forms\Set $set) => $set('rack_id', null)),
                        Forms\Components\Select::make('rack_id')
                            ->label(__('Rack'))
                            ->helperText(__('Select the rack inside the chosen location (Leave blank for off-rack devices like Wifi, Speakers, Cameras)'))
                            ->options(function (Forms\Get $get) {
                                $locationId = $get('location_id');
                                if (!$locationId)
                                    return \App\Models\Rack::pluck('name', 'id');
                                return \App\Models\Rack::where('location_id', $locationId)->pluck('name', 'id');
                            })
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\TextInput::make('management_ip')
                            ->label(__('Management IP'))
                            ->helperText(__('IP address for device management (iLO, iDRAC, etc.)'))
                            ->ip(),
                        Forms\Components\TextInput::make('service_ip')
                            ->label(__('Service IP'))
                            ->helperText(__('IP address used by the device for running services'))
                            ->ip(),
                    ])->columns(2),

                Forms\Components\Section::make(__('Lifecycle & Purchase'))
                    ->schema([
                        Forms\Components\DatePicker::make('purchase_date')
                            ->label(__('Purchase Date'))
                            ->live()
                            ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, $state) {
                                $months = (int) $get('warranty_months');
                                if ($state && $months > 0) {
                                    $date = \Carbon\Carbon::parse($state)->addMonths($months);
                                    $set('warranty_expiration', $date->format('Y-m-d'));
                                }
                            }),
                        Forms\Components\Select::make('warranty_months')
                            ->label(__('Warranty Period'))
                            ->options([
                                6 => __('6 months'),
                                12 => __('12 months (1 year)'),
                                18 => __('18 months'),
                                24 => __('24 months (2 years)'),
                                36 => __('36 months (3 years)'),
                                48 => __('48 months (4 years)'),
                                60 => __('60 months (5 years)'),
                            ])
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, $state) {
                                $purchaseDate = $get('purchase_date');
                                $months = (int) $state;
                                if ($purchaseDate && $months > 0) {
                                    $date = \Carbon\Carbon::parse($purchaseDate)->addMonths($months);
                                    $set('warranty_expiration', $date->format('Y-m-d'));
                                }
                            }),
                        Forms\Components\DatePicker::make('warranty_expiration')
                            ->label(__('Warranty Expiration')),
                        Forms\Components\TextInput::make('vendor')
                            ->label(__('Vendor / Supplier'))
                            ->placeholder(__('e.g. FPT, Mai Hoang, CMC...')),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('Notes'))
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('device_name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('deviceType.name')
                    ->label(__('Device Type'))
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('brand')
                    ->label(__('Brand'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('model')
                    ->label(__('Model'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('location.name')
                    ->label(__('Location'))
                    ->default(fn($record) => $record->rack?->location?->name)
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('rack.name')
                    ->label(__('Rack'))
                    ->formatStateUsing(fn($state, $record) => $record->rack_id ? $state : __('Off-Rack'))
                    ->badge()
                    ->color(fn($record) => $record->rack_id ? 'info' : 'warning')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('management_ip')
                    ->label(__('Mgt IP'))
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'active' => 'success',
                        'maintenance' => 'warning',
                        'decommissioned' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('purchase_date')
                    ->label(__('Purchase Date'))
                    ->date(__('date_format'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('warranty_period_label')
                    ->label(__('Warranty Period'))
                    ->badge()
                    ->color('info')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('vendor')
                    ->label(__('Vendor'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('device_type_id')
                    ->label(__('Device Type'))
                    ->relationship('deviceType', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('location_id')
                    ->label(__('Location'))
                    ->relationship('location', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('rack_id')
                    ->label(__('Rack'))
                    ->relationship('rack', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                        'maintenance' => __('Maintenance'),
                        'decommissioned' => __('Decommissioned'),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('export_excel')
                        ->label(__('Export Selected Excel'))
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            return \Maatwebsite\Excel\Facades\Excel::download(
                                new \App\Exports\DeviceExport($records),
                                'devices_selected_' . now()->format('Y_m_d_His') . '.xlsx'
                            );
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->deselectAllRecordsWhenFiltered(false)
            ->defaultGroup('rack.name');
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
            'index' => Pages\ListDevices::route('/'),
            'create' => Pages\CreateDevice::route('/create'),
            'edit' => Pages\EditDevice::route('/{record}/edit'),
        ];
    }
}
