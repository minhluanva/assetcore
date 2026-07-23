<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Project;
use App\Models\CostCode;
use App\Models\Division;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\CostCodeResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\CostCodeResource\RelationManagers;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;

class CostCodeResource extends Resource
{
    public static function getModelLabel(): string
    {
        return __('Cost Code');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Cost Codes');
    }

    public static function getNavigationLabel(): string
    {
        return __('Cost Codes');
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
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->inlineLabel()
                    ->placeholder(__('Optional'))
                    ->columnSpanFull(),
                Select::make('division_id')
                    ->label(__('Division'))
                    ->relationship('division', 'name', fn($query) => $query->orderBy('name'))
                    ->required()
                    ->createOptionForm([
                        Forms\Components\TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->inlineLabel()
                            ->unique('divisions', 'name')
                            ->validationMessages([
                                'unique' => __('This division name already exists in the system.'),
                            ])
                            ->placeholder(__('Industrial Projects Division'))
                            ->columnSpanFull(),
                    ])
                    ->getSearchResultsUsing(
                        fn(string $search) => Division::where('name', 'like', "%{$search}%")
                            ->limit(50)
                            ->pluck('name', 'id')
                    )
                    ->getOptionLabelUsing(fn($value): ?string => Division::where('id', $value)->first()?->name)
                    ->createOptionUsing(function (array $data) {
                        $division = Division::create($data);
                        return $division->id;
                    })
                    ->searchable()
                    ->preload()
                    ->inlineLabel()
                    ->columnSpanFull(),
                Toggle::make('active')
                    ->label(__('Active'))
                    ->inlineLabel()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('ID'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(true),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(true),
                Tables\Columns\TextColumn::make('division.name')
                    ->label(__('Division'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('active')
                    ->label(__('Active'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->searchable()
                    ->toggleable(true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->dateTime()
                    ->sortable()
                    ->searchable()
                    ->toggleable(true),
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
            'index' => Pages\ListCostCodes::route('/'),
        ];
    }
}
