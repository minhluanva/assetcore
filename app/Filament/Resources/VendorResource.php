<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VendorResource\Pages;
use App\Filament\Resources\VendorResource\RelationManagers;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;


class VendorResource extends Resource
{
    protected static ?string $model = Vendor::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function getModelLabel(): string
    {
        return __('Vendor');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Vendors');
    }

    public static function getNavigationLabel(): string
    {
        return __('Vendors');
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
                Section::make(__('Vendor Information'))
                    ->icon('heroicon-o-shopping-cart')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('Name'))
                            ->inlineLabel()
                            ->required()
                            ->placeholder(__('Gigahertz Computers'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('url')
                            ->label(__('Website URL'))
                            ->inlineLabel()
                            ->placeholder(__('www.gigahertzcomputers.com'))
                            ->maxLength(255)
                            ->prefix('https://')
                            ->default(null),
                        Forms\Components\TextInput::make('contact_person')
                            ->label(__('Contact Person'))
                            ->inlineLabel()
                            ->placeholder(__('Juan Dela Cruz'))
                            ->maxLength(255),

                    ]),
                Section::make(__('Address Information'))
                    ->icon('heroicon-o-map-pin')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('address_1')
                            ->label(__('Address 1'))
                            ->inlineLabel()
                            ->required()
                            ->placeholder(__('No. 123, Street, City'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('address_2')
                            ->label(__('Address 2'))
                            ->inlineLabel()
                            ->placeholder(__('Barangay, District'))
                            ->maxLength(255)
                            ->default(null),
                        Forms\Components\TextInput::make('city')
                            ->label(__('City'))
                            ->inlineLabel()
                            ->placeholder(__('Paranaque City'))
                            ->maxLength(255),
                    ]),

                Section::make(__('Contact Information'))
                    ->icon('heroicon-o-phone')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('email')
                            ->label(__('Email'))
                            ->inlineLabel()
                            ->email()
                            ->placeholder(__('juandelacruz@gmail.com'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('mobile_number')
                            ->label(__('Mobile Number'))
                            ->inlineLabel()
                            ->placeholder(__('09123456789'))
                            ->numeric(),
                        Forms\Components\TextInput::make('tel_no_1')
                            ->label(__('Telephone #1'))
                            ->inlineLabel()
                            ->tel()
                            ->placeholder(__('123-4567'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('tel_no_2')
                            ->label(__('Telephone #2'))
                            ->inlineLabel()
                            ->tel()
                            ->placeholder(__('765-4321'))
                            ->maxLength(255)
                            ->default(null),
                    ]),
                Forms\Components\Textarea::make('remarks')
                    ->label(__('Remarks'))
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
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Vendor Name'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('contact_person')
                    ->label(__('Contact Person'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('address_1')
                    ->label(__('Address 1'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('address_2')
                    ->label(__('Address 2'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('city')
                    ->label(__('City'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('tel_no_1')
                    ->label(__('Telephone #1'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('tel_no_2')
                    ->label(__('Telephone #2'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('mobile_number')
                    ->label(__('Mobile Number'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('Email'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('url')
                    ->label(__('Website URL'))
                    ->sortable()
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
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
            ])
            ->deferLoading();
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
            'index' => Pages\ListVendors::route('/'),
            // 'create' => Pages\CreateVendor::route('/create'),
            'edit' => Pages\EditVendor::route('/{record}/edit'),
        ];
    }
}
