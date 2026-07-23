<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupportTicketResource\Pages;
use App\Models\SupportTicket;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SupportTicketResource extends Resource
{
    protected static ?string $model = SupportTicket::class;

    protected static ?string $navigationIcon = 'heroicon-o-lifebuoy';

    public static function getModelLabel(): string
    {
        return __('Support Ticket');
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
                    ->label(__('Reported By'))
                    ->relationship('user', 'name')
                    ->getOptionLabelFromRecordUsing(fn($record) => $record->name ?? __('Unknown User'))
                    ->disabled()
                    ->columnSpanFull(),

                Forms\Components\Select::make('asset_id')
                    ->label(__('Asset'))
                    ->relationship('asset', 'Asset_Code')
                    ->getOptionLabelFromRecordUsing(function ($record) {
                        $code = $record->Asset_Code ?? __('Unknown Asset');
                        $name = $record->asset ?? '';
                        return $name ? "$code - $name" : $code;
                    })
                    ->disabled()
                    ->columnSpanFull(),

                Forms\Components\Select::make('priority')
                    ->label(__('Priority Level'))
                    ->options([
                        'Low' => __('Low'),
                        'Medium' => __('Medium'),
                        'High' => __('High'),
                        'Critical' => __('Critical'),
                    ])
                    ->required(),

                Forms\Components\Select::make('status')
                    ->label(__('Status'))
                    ->options([
                        'Open' => __('Open'),
                        'In Progress' => __('In Progress'),
                        'Resolved' => __('Resolved'),
                        'Closed' => __('Closed'),
                    ])
                    ->required(),

                Forms\Components\Textarea::make('issue_description')
                    ->label(__('Problem Description'))
                    ->disabled()
                    ->rows(5)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('User'))
                    ->searchable()
                    ->sortable()
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->searchable()
                    ->sortable()
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('priority')
                    ->label(__('Priority'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Low' => 'gray',
                        'Medium' => 'info',
                        'High' => 'warning',
                        'Critical' => 'danger',
                        default => 'primary',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Open' => 'warning',
                        'In Progress' => 'primary',
                        'Resolved' => 'success',
                        'Closed' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Reported At'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'Open' => __('Open'),
                        'In Progress' => __('In Progress'),
                        'Resolved' => __('Resolved'),
                        'Closed' => __('Closed'),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->modifyQueryUsing(fn(Builder $query) => $query->with(['user', 'asset']))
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
            'index' => Pages\ListSupportTickets::route('/'),
            // 'create' => Pages\CreateSupportTicket::route('/create'),
            'edit' => Pages\EditSupportTicket::route('/{record}/edit'),
        ];
    }
}
