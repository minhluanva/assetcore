<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LicenseTypesResource\Pages;
use App\Models\LicenseType;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;


class LicenseTypesResource extends Resource
{

    protected static ?string $model = LicenseType::class;

    public static function getModelLabel(): string
    {
        return __('License Type');
    }

    public static function getPluralModelLabel(): string
    {
        return __('License Types');
    }

    public static function getNavigationLabel(): string
    {
        return __('License Types');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make()
                    ->columns(1)
                    ->schema([
                        TextInput::make('license_type')
                            ->required()
                            ->label(__("License Type")),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label(__('ID'))->sortable()->searchable(),
                TextColumn::make('license_type')
                    ->label(__('License Type'))
                    ->sortable()
                    ->searchable(),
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
            'index' => Pages\ListLicenseTypes::route('/'),
            // 'create' => Pages\CreateLicenseTypes::route('/create'),
            'edit' => Pages\EditLicenseTypes::route('/{record}/edit'),
        ];
    }
}
