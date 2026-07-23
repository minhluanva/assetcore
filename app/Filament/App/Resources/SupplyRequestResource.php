<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\SupplyRequestResource\Pages;
use App\Models\SupplyRequest;
use App\Models\Material;
use App\Models\PeripheralType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SupplyRequestResource extends Resource
{
    protected static ?string $model = SupplyRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function getNavigationLabel(): string
    {
        return __('Supply Requests');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Supply Requests');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Requests & Support');
    }

    public static function canViewAny(): bool
    {
        return true;
    }

    public static function canView(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return $record->user_id === Auth::id();
    }

    public static function canCreate(): bool
    {
        return true;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return $record->user_id === Auth::id() && $record->status === 'pending';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Category')
                        ->label(__('Category'))
                        ->description(__('Select supply category'))
                        ->schema([
                            Forms\Components\ViewField::make('peripheral_type_id')
                                ->view('filament.app.forms.components.category-selector')
                                ->required()
                                ->columnSpanFull(),
                        ]),
                    Forms\Components\Wizard\Step::make('Material')
                        ->label(__('Material & Quantity'))
                        ->description(__('Select items and set quantity'))
                        ->schema([
                            // The cart field manages multiple items: cart[material_id] = qty
                            Forms\Components\ViewField::make('cart')
                                ->view('filament.app.forms.components.material-selector')
                                ->default([])
                                ->required()
                                ->columnSpanFull(),
                        ]),
                    Forms\Components\Wizard\Step::make('Confirm')
                        ->label(__('Confirm'))
                        ->description(__('Review and submit request'))
                        ->schema([
                            Forms\Components\Placeholder::make('summary')
                                ->label(__('Checkout Summary'))
                                ->content(function (Forms\Get $get) {
                                    $cart = $get('cart');
                                    if (empty($cart) || !is_array($cart)) return __('No items selected.');
                                    
                                    $html = "<div class='space-y-4'>";
                                    foreach ($cart as $matId => $qty) {
                                        $mat = \App\Models\Material::find($matId);
                                        if (!$mat) continue;
                                        
                                        $name = is_array($mat->material_name) ? ($mat->material_name[app()->getLocale()] ?? $mat->material_name['en'] ?? '') : $mat->material_name;
                                        
                                        $html .= "
                                        <div class='p-4 bg-primary-50 rounded-xl border border-primary-100 flex items-center justify-between'>
                                            <div>
                                                <div class='font-bold text-gray-800 text-lg'>{$name}</div>
                                                <div class='text-sm text-gray-500'>Mã: {$mat->material_code}</div>
                                            </div>
                                            <div class='text-right'>
                                                <div class='font-black text-2xl text-primary-600'>{$qty} <span class='text-sm text-primary-400 font-normal'>{$mat->unit}</span></div>
                                            </div>
                                        </div>";
                                    }
                                    $html .= "</div>";
                                    return new \Illuminate\Support\HtmlString($html);
                                })
                                ->columnSpanFull(),
                            Forms\Components\Textarea::make('notes')
                                ->label(__('User Notes'))
                                ->placeholder(__('E.g. I need this urgently for the new project...'))
                                ->rows(3)
                                ->columnSpanFull(),
                        ])->columns(1),
                ])
                ->columnSpanFull()
                ->skippable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('material.material_name')
                    ->label(__('Material'))
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => is_array($state) ? ($state[app()->getLocale()] ?? $state['en'] ?? '') : $state),
                Tables\Columns\TextColumn::make('quantity')
                    ->label(__('Qty Req.'))
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('approved_quantity')
                    ->label(__('Qty Appr.'))
                    ->numeric()
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => __($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('user_note')
                    ->label(__('Your Note'))
                    ->wrap()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('is_note')
                    ->label(__('IS Feedback'))
                    ->wrap()
                    ->placeholder('-'),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->where('user_id', Auth::id())
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at'))
            ->filters([
                Tables\Filters\SelectFilter::make('year')
                    ->label(__('Year'))
                    ->options(function (): array {
                        $years = SupplyRequest::query()
                            ->where('user_id', Auth::id())
                            ->selectRaw('YEAR(created_at) as year')
                            ->distinct()
                            ->orderByDesc('year')
                            ->pluck('year')
                            ->filter()
                            ->map(fn ($year) => (string) $year)
                            ->values();

                        return $years->combine($years)->toArray();
                    })
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query) => $query->whereYear('created_at', (int) $data['value'])
                    )),
                Tables\Filters\SelectFilter::make('month')
                    ->label(__('Month'))
                    ->options([
                        '1' => __('January'),
                        '2' => __('February'),
                        '3' => __('March'),
                        '4' => __('April'),
                        '5' => __('May'),
                        '6' => __('June'),
                        '7' => __('July'),
                        '8' => __('August'),
                        '9' => __('September'),
                        '10' => __('October'),
                        '11' => __('November'),
                        '12' => __('December'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query) => $query->whereMonth('created_at', (int) $data['value'])
                    )),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label(__('View details'))
                    ->icon('heroicon-o-eye')
                    ->modalHeading(__('Supply Request Details'))
                    ->infolist([
                        Section::make(__('Request Information'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label(__('Date'))
                                    ->dateTime('d/m/Y H:i'),
                                TextEntry::make('status')
                                    ->label(__('Status'))
                                    ->badge()
                                    ->formatStateUsing(fn(string $state): string => __($state))
                                    ->color(fn(string $state): string => match ($state) {
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        default => 'gray',
                                    }),
                                TextEntry::make('material.material_name')
                                    ->label(__('Material'))
                                    ->columnSpanFull()
                                    ->formatStateUsing(fn($state) => is_array($state) ? ($state[app()->getLocale()] ?? $state['en'] ?? '') : $state),
                                TextEntry::make('quantity')
                                    ->label(__('Requested Quantity'))
                                    ->numeric(),
                                TextEntry::make('approved_quantity')
                                    ->label(__('Approved Quantity'))
                                    ->placeholder('-')
                                    ->numeric(),
                            ]),
                        Section::make(__('Notes & Feedback'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('user_note')
                                    ->label(__('Your Note'))
                                    ->placeholder(__('No notes provided.'))
                                    ->prose(),
                                TextEntry::make('is_note')
                                    ->label(__('IS Feedback'))
                                    ->placeholder(__('No feedback yet.'))
                                    ->prose(),
                            ]),
                    ]),
                Tables\Actions\DeleteAction::make()
                    ->hidden(fn ($record) => $record->status !== 'pending'),
            ])
            ->defaultPaginationPageOption(5)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSupplyRequests::route('/'),
        ];
    }
}
