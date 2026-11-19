<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaterialResource\Pages;
use App\Filament\Resources\MaterialResource\RelationManagers;
use App\Models\Material;
use App\Models\PeripheralType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;


class MaterialResource extends Resource
{
    public static function getModelLabel(): string
    {
        return __('Material');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Materials');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Warehouse Management');
    }

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('peripheral_type_id')
                    ->label(__('Peripheral Type'))
                    ->relationship('peripheralType', 'peripherals_type')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->helperText(__('E.g. SSD → Drive, ink → Cartridge. Used to filter materials when creating warehouse inbound.')),
                Forms\Components\Select::make('divisions')
                    ->label(__('Division (Dành cho bộ phận)'))
                    ->relationship('divisions', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->placeholder(__('Dùng chung (Tất cả)')),
                Forms\Components\Placeholder::make('current_image')
                    ->label(__('Current Image'))
                    ->content(function (?Material $record): HtmlString {
                        if (blank($record?->image)) {
                            return new HtmlString('<span class="text-sm text-gray-500">N/A</span>');
                        }

                        $url = e(Storage::disk('public')->url($record->image));

                        return new HtmlString('<img src="' . $url . '" alt="Current image" style="max-height: 140px; border-radius: 8px;" />');
                    })
                    ->visible(fn(?Material $record): bool => filled($record?->image))
                    ->columnSpanFull(),
                Forms\Components\FileUpload::make('image')
                    ->label(__('Product Image'))
                    ->image()
                    ->previewable(false)
                    ->disk('public')
                    ->directory('materials')
                    ->fetchFileInformation(false)
                    ->formatStateUsing(fn() => null)
                    ->dehydrated(fn($state): bool => filled($state))
                    ->maxSize(2048)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('material_code')
                    ->label(__('Material Code'))
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->default('IS-')
                    ->rule('starts_with:IS-')
                    ->helperText(__('Material code, must start with IS-. The \"IS-\" part is already entered, you only need to type the rest.')),
                Forms\Components\TextInput::make('material_name')
                    ->label(__('Material Name'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('unit')
                    ->label(__('Unit'))
                    ->required()
                    ->maxLength(50),
                Forms\Components\Textarea::make('description')
                    ->label(__('Description'))
                    ->maxLength(65535)
                    ->placeholder(__('Optional')),
                Forms\Components\Section::make(__('Inventory Suggestion Settings'))
                    ->description(__('Configure how the system suggests restocking for this material.'))
                    ->schema([
                        Forms\Components\Toggle::make('is_recurring')
                            ->label(__('Is Recurring?'))
                            ->helperText(__('Enable this if the item is used regularly and needs automatic restock suggestions.'))
                            ->default(true)
                            ->live(),
                        Forms\Components\TextInput::make('suggestion_threshold_months')
                            ->label(__('Analysis Period (Months)'))
                            ->numeric()
                            ->default(3)
                            ->minValue(1)
                            ->maxValue(12)
                            ->suffix(__('Months'))
                            ->helperText(__('Number of previous months to analyze usage frequency.'))
                            ->visible(fn (Forms\Get $get) => $get('is_recurring')),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['peripheralType']))
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label(__('Image'))
                    ->circular(),
                Tables\Columns\TextColumn::make('peripheralType.peripherals_type')
                    ->label(__('Peripheral Type'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('material_name')
                    ->label(__('Material'))
                    ->sortable()
                    ->searchable(query: function ($query, string $search) {
                        return $query->where('material_name', 'like', "%{$search}%")
                                     ->orWhere('material_code', 'like', "%{$search}%");
                    })
                    ->formatStateUsing(fn($state, $record) => new \Illuminate\Support\HtmlString("
                        <div class='leading-tight'>
                            <span class='text-sm font-medium'>{$state}</span><br>
                            <span class='text-xs text-gray-500'>{$record->material_code}</span>
                        </div>
                    ")),
                Tables\Columns\TextColumn::make('unit')
                    ->label(__('Unit'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('description')
                    ->label(__('Description'))
                    ->placeholder(__('N/A'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->url(fn($record) => static::getUrl('edit', ['record' => $record])),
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
            'index' => Pages\ListMaterials::route('/'),
            'edit' => Pages\EditMaterial::route('/{record}/edit'),
        ];
    }
}
