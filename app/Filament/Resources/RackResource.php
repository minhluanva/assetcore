<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RackResource\Pages;
use App\Filament\Resources\RackResource\RelationManagers;
use App\Models\Rack;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RackResource extends Resource
{
    protected static ?string $model = Rack::class;

    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    public static function getNavigationGroup(): ?string
    {
        return __('Infrastructure');
    }

    public static function getModelLabel(): string
    {
        return __('Rack');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Racks');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('Rack Name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('location_id')
                            ->label(__('Location'))
                            ->relationship('location', 'name', fn (Builder $query) => $query->active())
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('position_detail')
                            ->label(__('Detailed Position / Room'))
                            ->placeholder(__('e.g. Server Room 2nd Floor, Row B'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('total_u_slots')
                            ->label(__('Total U Slots'))
                            ->numeric()
                            ->default(42)
                            ->required(),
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
                Tables\Columns\TextColumn::make('location.name')
                    ->label(__('Location'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('position_detail')
                    ->label(__('Detailed Position / Room'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_u_slots')
                    ->label(__('Total Capacity'))
                    ->suffix(' U')
                    ->sortable(),
                Tables\Columns\TextColumn::make('used_u_slots')
                    ->label(__('Used Capacity'))
                    ->suffix(' U')
                    ->state(fn (Rack $record): int => $record->used_u_slots)
                    ->color(fn (int $state, Rack $record): string => $state >= $record->total_u_slots ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('remaining_u_slots')
                    ->label(__('Remaining'))
                    ->suffix(' U')
                    ->state(fn (Rack $record): int => $record->remaining_u_slots),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('location_id')
                    ->label(__('Location'))
                    ->relationship('location', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ReplicateAction::make()
                    ->label(__('Nhân bản'))
                    ->excludeAttributes([])
                    ->beforeReplicaSaved(function (Rack $replica) {
                        $replica->name = $replica->name . ' (Copy)';
                    }),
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
            'index' => Pages\ListRacks::route('/'),
            'create' => Pages\CreateRack::route('/create'),
            'edit' => Pages\EditRack::route('/{record}/edit'),
        ];
    }
}
