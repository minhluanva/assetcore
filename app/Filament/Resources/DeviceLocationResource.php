<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeviceLocationResource\Pages;
use App\Filament\Resources\DeviceLocationResource\RelationManagers;
use App\Models\DeviceLocation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeviceLocationResource extends Resource
{
    protected static ?string $model = DeviceLocation::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    public static function getNavigationGroup(): ?string
    {
        return __('Infrastructure');
    }

    public static function getModelLabel(): string
    {
        return __('Device Location');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Device Locations');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('Location Name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('type')
                            ->label(__('Type'))
                            ->options([
                                'company' => __('Company'),
                                'branch' => __('Branch'),
                                'data_center' => __('Data Center'),
                                'room' => __('Server Room'),
                            ])
                            ->default('room')
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('Active'))
                            ->default(true)
                            ->required(),
                        Forms\Components\Textarea::make('description')
                            ->label(__('Description'))
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'company' => __('Company'),
                        'branch' => __('Branch'),
                        'data_center' => __('Data Center'),
                        'room' => __('Server Room'),
                        default => $state,
                    })
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('Type'))
                    ->options([
                        'company' => __('Company'),
                        'branch' => __('Branch'),
                        'data_center' => __('Data Center'),
                        'room' => __('Server Room'),
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('Active Status')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListDeviceLocations::route('/'),
            'create' => Pages\CreateDeviceLocation::route('/create'),
            'edit' => Pages\EditDeviceLocation::route('/{record}/edit'),
        ];
    }
}
