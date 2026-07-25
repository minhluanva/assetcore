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
                            ->helperText(__('Select the server room / site where this device is installed'))
                            ->options(fn () => \App\Models\DeviceLocation::active()->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateHydrated(function (Forms\Set $set, ?\App\Models\Device $record) {
                                if ($record && $record->rack) {
                                    $set('location_id', $record->rack->location_id);
                                }
                            })
                            ->dehydrated(false)
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('rack_id', null)),
                        Forms\Components\Select::make('rack_id')
                            ->label(__('Rack'))
                            ->helperText(__('Select the rack inside the chosen location'))
                            ->options(function (Forms\Get $get) {
                                $locationId = $get('location_id');
                                if (!$locationId) return \App\Models\Rack::pluck('name', 'id');
                                return \App\Models\Rack::where('location_id', $locationId)->pluck('name', 'id');
                            })
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('management_ip')
                            ->label(__('Management IP'))
                            ->helperText(__('IP address for device management (iLO, iDRAC, etc.)'))
                            ->ip(),
                        Forms\Components\TextInput::make('service_ip')
                            ->label(__('Service IP'))
                            ->helperText(__('IP address used by the device for running services'))
                            ->ip(),
                    ])->columns(2),

                Forms\Components\Section::make(__('Lifecycle & Notes'))
                    ->schema([
                        Forms\Components\DatePicker::make('warranty_expiration')
                            ->label(__('Warranty Expiration')),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('Notes'))
                            ->columnSpanFull(),
                    ])->columns(2),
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
                Tables\Columns\TextColumn::make('rack.name')
                    ->label(__('Rack'))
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
                Tables\Columns\TextColumn::make('warranty_expiration')
                    ->label(__('Warranty'))
                    ->date(__('date_format'))
                    ->color(fn($state) => $state && \Carbon\Carbon::parse($state)->isPast() ? 'danger' : null)
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('device_type_id')
                    ->label(__('Device Type'))
                    ->relationship('deviceType', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status')),
                Tables\Filters\SelectFilter::make('rack_id')
                    ->label(__('Rack'))
                    ->relationship('rack', 'name'),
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
