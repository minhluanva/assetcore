<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\AssetRequestResource\Pages;
use App\Models\AssetRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AssetRequestResource extends Resource
{
    protected static ?string $model = AssetRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';

    protected static bool $shouldRegisterNavigation = false;
    
    public static function canAccess(): bool
    {
        return true;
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
    
    public static function getNavigationLabel(): string
    {
        return __('My Asset Requests');
    }
    
    public static function getModelLabel(): string
    {
        return __('Asset Request');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('user_id')
                    ->default(fn () => Auth::id()),
                    
                Forms\Components\Hidden::make('status')
                    ->default('Pending'),

                Forms\Components\Select::make('asset_type')
                    ->label(__('Asset Type Needed'))
                    ->options([
                        'Laptop' => __('Laptop'),
                        'Monitor' => __('Monitor'),
                        'Keyboard' => __('Keyboard'),
                        'Mouse' => __('Mouse'),
                        'Software License' => __('Software License'),
                        'Other' => __('Other'),
                    ])
                    ->required()
                    ->columnSpanFull(),

                Forms\Components\Textarea::make('reason')
                    ->label(__('Reason / Description'))
                    ->placeholder(__('Please explain why you need this asset...'))
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                // Chỉ hiển thị yêu cầu của chính user đang đăng nhập
                return $query->where('user_id', Auth::id());
            })
            ->columns([
                Tables\Columns\TextColumn::make('asset_type')
                    ->label(__('Asset Type'))
                    ->formatStateUsing(fn ($state) => __($state))
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('reason')
                    ->label(__('Reason'))
                    ->limit(50)
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => __($state))
                    ->color(fn (string $state): string => match ($state) {
                        'Pending' => 'warning',
                        'Approved' => 'success',
                        'Rejected' => 'danger',
                        'Completed' => 'gray',
                        default => 'primary',
                    })
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Requested At'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (AssetRequest $record) => $record->status === 'Pending'),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (AssetRequest $record) => $record->status === 'Pending'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => false), // Ngăn xoá hàng loạt
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListAssetRequests::route('/'),
            'create' => Pages\CreateAssetRequest::route('/create'),
            'edit' => Pages\EditAssetRequest::route('/{record}/edit'),
        ];
    }
}
