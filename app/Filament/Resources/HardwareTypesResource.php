<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HardwareTypesResource\Pages;
use App\Models\HardwareType;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;


class HardwareTypesResource extends Resource
{
    protected static ?string $model = HardwareType::class;

    public static function getModelLabel(): string
    {
        return __('Hardware Type');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Hardware Types');
    }

    public static function getNavigationLabel(): string
    {
        return __('Hardware Types');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make()
                    ->columns(1)
                    ->schema([
                        TextInput::make('hardware_type')
                            ->required()
                            ->label(__("Hardware Type")),
                        Select::make('category')
                            ->label(__('Category'))
                            ->options(HardwareType::categoryOptions())
                            ->default(HardwareType::CATEGORY_COMPUTER)
                            ->required(),
                        TextInput::make('default_lifecycle')
                            ->label(__('Default Lifecycle (Years)'))
                            ->numeric()
                            ->suffix(__('Years'))
                            ->placeholder('8'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label(__('ID'))->sortable()->searchable(),
                TextColumn::make('hardware_type')
                    ->label(__('Hardware Type'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('category')
                    ->label(__('Category'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => HardwareType::categoryOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        HardwareType::CATEGORY_COMPUTER => 'primary',
                        HardwareType::CATEGORY_MONITOR => 'info',
                        HardwareType::CATEGORY_TOOL => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('default_lifecycle')
                    ->label(__('Default Lifecycle'))
                    ->suffix(' ' . __('Years'))
                    ->sortable(),
                TextColumn::make('created_at')->label(__('Created At'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
                TextColumn::make('updated_at')->label(__('Updated At'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(__('Category'))
                    ->options(HardwareType::categoryOptions()),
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
            'index' => Pages\ListHardwareTypes::route('/'),
            // 'create' => Pages\CreateHardwareTypes::route('/create'),
            'edit' => Pages\EditHardwareTypes::route('/{record}/edit'),
        ];
    }
}
