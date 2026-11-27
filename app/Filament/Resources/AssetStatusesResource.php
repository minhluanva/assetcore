<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetStatusesResource\Pages;
use App\Models\AssetStatus;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

use Illuminate\Database\Eloquent\Builder;

class AssetStatusesResource extends Resource
{
    protected static ?string $model = AssetStatus::class;

    public static function getModelLabel(): string
    {
        return __('Asset Status');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Asset Statuses');
    }

    public static function getNavigationLabel(): string
    {
        return __('Asset Statuses');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make()
                    ->columns(1)
                    ->schema([
                        TextInput::make('asset_status')
                            ->label(__("Asset Status"))
                            ->required(),
                        Select::make('color_id')
                            ->relationship('color', 'name')
                            ->label(__("Color"))
                            ->required(),
                        \Filament\Forms\Components\Toggle::make('requires_bitlocker')
                            ->label(__('Requires BitLocker'))
                            ->helperText(__('Include computers with this status in BitLocker coverage statistics.'))
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label(__('ID'))->sortable()->searchable(),
                TextColumn::make('asset_status')
                    ->label(__('Asset Status'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('color.name')
                    ->label(__('Color'))
                    ->sortable()
                    ->searchable()
                    ->placeholder(__('N/A')),
                Tables\Columns\ToggleColumn::make('requires_bitlocker')
                    ->label(__('Requires BitLocker'))
                    ->sortable(),
                TextColumn::make('created_at')->label(__('Created At'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
                TextColumn::make('updated_at')->label(__('Updated At'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->url(fn($record) => static::getUrl('edit', ['record' => $record])),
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
            'index' => Pages\ListAssetStatuses::route('/'),
            'edit' => Pages\EditAssetStatuses::route('/{record}/edit'),
        ];
    }
}
