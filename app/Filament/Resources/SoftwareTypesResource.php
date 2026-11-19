<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SoftwareTypesResource\Pages;
use App\Filament\Resources\SoftwareTypesResource\RelationManagers;
use App\Models\SoftwareType;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;


class SoftwareTypesResource extends Resource
{
    protected static ?string $model = SoftwareType::class;

    public static function getModelLabel(): string
    {
        return __('Software Type');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Software Types');
    }

    public static function getNavigationLabel(): string
    {
        return __('Software Types');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make()
                    ->columns(1)
                    ->schema([
                        TextInput::make('software_type')
                            ->required()
                            ->label(__("Software Type")),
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
                TextColumn::make('software_type')
                    ->label(__('Software Type'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('default_lifecycle')
                    ->label(__('Default Lifecycle'))
                    ->suffix(' ' . __('Years'))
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
            'index' => Pages\ListSoftwareTypes::route('/'),
            // 'create' => Pages\CreateSoftwareTypes::route('/create'),
            'edit' => Pages\EditSoftwareTypes::route('/{record}/edit'),
        ];
    }
}
