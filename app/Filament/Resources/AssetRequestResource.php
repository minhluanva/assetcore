<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetRequestResource\Pages;
use App\Models\AssetRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AssetRequestResource extends Resource
{
    protected static ?string $model = AssetRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';
    
    public static function getModelLabel(): string
    {
        return __('Asset Request');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Requests & Support');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label(__('Requested By'))
                    ->relationship('user', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name ?? __('Unknown User'))
                    ->disabled()
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('asset_type')
                    ->label(__('Asset Type'))
                    ->disabled(),
                    
                Forms\Components\Select::make('status')
                    ->label(__('Status'))
                    ->options([
                        'Pending' => __('Pending'),
                        'Approved' => __('Approved'),
                        'Rejected' => __('Rejected'),
                        'Completed' => __('Completed'),
                    ])
                    ->required()
                    ->native(false),

                Forms\Components\Textarea::make('reason')
                    ->label(__('Reason / Description'))
                    ->disabled()
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('Requested By'))
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('asset_type')
                    ->label(__('Asset Type'))
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('reason')
                    ->label(__('Reason'))
                    ->limit(40)
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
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
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'Pending' => __('Pending'),
                        'Approved' => __('Approved'),
                        'Rejected' => __('Rejected'),
                        'Completed' => __('Completed'),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user']))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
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
            'index' => Pages\ListAssetRequests::route('/'),
            // 'create' => Pages\CreateAssetRequest::route('/create'), // Admin không cần tạo, chỉ duyệt
            'edit' => Pages\EditAssetRequest::route('/{record}/edit'),
        ];
    }
}
