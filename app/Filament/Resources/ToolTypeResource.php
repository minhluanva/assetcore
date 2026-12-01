<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ToolTypeResource\Pages;
use App\Models\HardwareType;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ToolTypeResource extends Resource
{
    protected static ?string $model = HardwareType::class;

    protected static ?string $slug = 'tool-types';

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Tool Type (CCDC)');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Tool Types (CCDC)');
    }

    public static function getNavigationLabel(): string
    {
        return __('Tool Types (CCDC)');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('category', HardwareType::CATEGORY_TOOL);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('hardware_type')
                    ->label(__('Tool Type Name'))
                    ->placeholder(__('e.g., Barcode Scanner, Label Printer, UPS, Walkie-Talkie...'))
                    ->required()
                    ->maxLength(255),
                Hidden::make('category')
                    ->default(HardwareType::CATEGORY_TOOL),
                TextInput::make('default_lifecycle')
                    ->label(__('Default Lifecycle (Years)'))
                    ->numeric()
                    ->default(3)
                    ->suffix(__('Years'))
                    ->minValue(1)
                    ->maxValue(50),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label(__('ID'))->sortable(),
                TextColumn::make('hardware_type')
                    ->label(__('Tool Type Name'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('hardware_count')
                    ->label(__('Quantity'))
                    ->counts('hardware')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('default_lifecycle')
                    ->label(__('Default Lifecycle'))
                    ->suffix(' ' . __('Years'))
                    ->placeholder(__('N/A'))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageToolTypes::route('/'),
        ];
    }
}
