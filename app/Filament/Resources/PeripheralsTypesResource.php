<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PeripheralsTypesResource\Pages;
use App\Models\PeripheralType;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Resources\Concerns\Translatable;

class PeripheralsTypesResource extends Resource
{
    use Translatable;

    protected static ?string $model = PeripheralType::class;

    public static function getModelLabel(): string
    {
        return __('Peripheral Type');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Peripheral Types');
    }

    public static function getNavigationLabel(): string
    {
        return __('Peripheral Types');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('peripherals_type')
                            ->required()
                            ->label(__("Peripheral Type")),
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('icon')
                                    ->label(__('Icon'))
                                    ->options([
                                        'heroicon-o-beaker' => __('Beaker (Ink)'),
                                        'heroicon-o-bolt' => __('Bolt (Cable)'),
                                        'heroicon-o-cursor-arrow-rays' => __('Cursor (Mouse)'),
                                        'heroicon-o-cpu-chip' => __('CPU (RAM/Hardware)'),
                                        'heroicon-o-server-stack' => __('Server (Drive)'),
                                        'heroicon-o-link' => __('Link (Cable)'),
                                        'heroicon-o-command-line' => __('Keyboard'),
                                        'heroicon-o-device-phone-mobile' => __('Mobile'),
                                        'heroicon-o-computer-desktop' => __('Desktop'),
                                        'heroicon-o-printer' => __('Printer'),
                                        'heroicon-o-question-mark-circle' => __('Other'),
                                    ])
                                    ->searchable(),
                                Forms\Components\ColorPicker::make('bg_color')
                                    ->label(__('Background Color')),
                            ]),
                        Forms\Components\TextInput::make('default_lifecycle')
                            ->label(__('Default Lifecycle (Years)'))
                            ->numeric()
                            ->suffix(__('Years'))
                            ->placeholder('8'),
                    ]),
                Forms\Components\Section::make(__('Asset Management Mapping'))
                    ->description(__('If items of this type should be tracked as fixed Assets (Computers, Monitors, Tools/CCDC) when issued from Stock Out, select the target category. Leave blank for consumables.'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('asset_category')
                            ->label(__('Target Asset Category'))
                            ->options(\App\Models\HardwareType::categoryOptions())
                            ->placeholder(__('Consumable only (No Asset created)'))
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(fn (callable $set) => $set('default_hardware_type_id', null)),
                        Forms\Components\Select::make('default_hardware_type_id')
                            ->label(__('Default Hardware / Tool Type'))
                            ->options(fn (Forms\Get $get) => $get('asset_category')
                                ? \App\Models\HardwareType::getOptionsByCategory($get('asset_category'))
                                : [])
                            ->placeholder(__('Select default type'))
                            ->searchable()
                            ->nullable()
                            ->visible(fn (Forms\Get $get) => !empty($get('asset_category'))),
                    ]),
                Forms\Components\Section::make(__('Inventory Suggestion Settings'))
                    ->description(__('Configure the minimum stock threshold that triggers a restock suggestion for all materials of this type. Leave blank to use each material\'s own minimum stock.'))
                    ->schema([
                        Forms\Components\TextInput::make('suggestion_min_stock')
                            ->label(__('Suggestion Min Stock (by Type)'))
                            ->numeric()
                            ->minValue(0)
                            ->nullable()
                            ->placeholder(__('Leave blank = use each material\'s own min stock'))
                            ->helperText(__('When stock of any material of this type drops to or below this number, a restock suggestion will be triggered (unless the material has \'Is Recurring\' disabled).')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('icon')
                    ->label(__('Icon')),
                TextColumn::make('id')->label(__('ID'))->sortable()->searchable(),
                TextColumn::make('peripherals_type')
                    ->label(__('Peripheral Type'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\ColorColumn::make('bg_color')
                    ->label(__('Color')),
                TextColumn::make('default_lifecycle')
                    ->label(__('Default Lifecycle'))
                    ->suffix(' ' . __('Years'))
                    ->sortable(),
                TextColumn::make('asset_category')
                    ->label(__('Asset Category'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state
                        ? (\App\Models\HardwareType::categoryOptions()[$state] ?? $state)
                        : __('Consumable'))
                    ->color(fn (?string $state): string => match ($state) {
                        'computer' => 'info',
                        'monitor' => 'primary',
                        'tool' => 'success',
                        default => 'gray',
                    })
                    ->placeholder(__('Consumable')),
                TextColumn::make('defaultHardwareType.hardware_type')
                    ->label(__('Default Hardware Type'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('suggestion_min_stock')
                    ->label(__('Suggestion Min Stock'))
                    ->placeholder(__('Per-material'))
                    ->sortable(),
                TextColumn::make('created_at')->label(__('Created At'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
                TextColumn::make('updated_at')->label(__('Updated At'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListPeripheralsTypes::route('/'),
            // 'create' => Pages\CreatePeripheralsTypes::route('/create'),
            'edit' => Pages\EditPeripheralsTypes::route('/{record}/edit'),
        ];
    }
}
