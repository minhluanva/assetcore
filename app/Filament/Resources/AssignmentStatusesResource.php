<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssignmentStatusesResource\Pages;
use App\Models\AssignmentStatus;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

use Illuminate\Database\Eloquent\Builder;

class AssignmentStatusesResource extends Resource
{
    protected static ?string $model = AssignmentStatus::class;

    public static function getModelLabel(): string
    {
        return __('Assignment Status');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Assignment Statuses');
    }

    public static function getNavigationLabel(): string
    {
        return __('Assignment Statuses');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make()
                    ->columns(1)
                    ->schema([
                        TextInput::make('assignment_status')
                            ->required()
                            ->label(__("Assignment Status")),
                        Select::make('color_id')
                            ->relationship('color', 'name')
                            ->label(__("Color"))
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label(__('ID'))->sortable()->searchable(),
                TextColumn::make('assignment_status')
                    ->label(__('Assignment Status'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('color.name')
                    ->label(__('Color'))
                    ->sortable()
                    ->searchable()
                    ->placeholder(__('N/A')),
                TextColumn::make('created_at')->label(__('Created At'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
                TextColumn::make('updated_at')->label(__('Updated At'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->url(fn ($record) => static::getUrl('edit', ['record' => $record])),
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
            'index' => Pages\ListAssignmentStatuses::route('/'),
            'edit'  => Pages\EditAssignmentStatuses::route('/{record}/edit'),
        ];
    }
}
