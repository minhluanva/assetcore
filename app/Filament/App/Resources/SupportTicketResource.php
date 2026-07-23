<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\SupportTicketResource\Pages;
use App\Models\SupportTicket;
use App\Models\Asset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SupportTicketResource extends Resource
{
    protected static ?string $model = SupportTicket::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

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

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return $record->user_id === Auth::id() && $record->status === 'Open';
    }

    public static function getModelLabel(): string
    {
        return __('Support Ticket');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('user_id')
                    ->default(fn() => Auth::id()),

                Forms\Components\Hidden::make('status')
                    ->default('Open'),

                Forms\Components\Select::make('asset_id')
                    ->label(__('Asset with Issue'))
                    ->options(function () {
                        // Lấy danh sách tài sản đang được bàn giao cho user hiện tại (thông qua mã nhân viên manv)
                        $userManv = Auth::user()->manv ?? Auth::user()->id_num;
                        if (!$userManv)
                            return [];

                        return Asset::whereHas('assignments', function ($q) use ($userManv) {
                            $q->where('employee_id', $userManv);
                        })->get()->mapWithKeys(function ($asset) {
                            $code = $asset->Asset_Code ?? __('N/A');
                            $name = $asset->asset ?? '';
                            $label = $name ? "$code - $name" : $code;
                            return [$asset->id => $label];
                        });
                    })
                    ->placeholder(__('Select the asset you want to report'))
                    ->required()
                    ->columnSpanFull(),

                Forms\Components\Select::make('priority')
                    ->label(__('Priority Level'))
                    ->options([
                        'Low' => __('Low'),
                        'Medium' => __('Medium'),
                        'High' => __('High'),
                        'Critical' => __('Critical'),
                    ])
                    ->default('Medium')
                    ->required(),

                Forms\Components\Textarea::make('issue_description')
                    ->label(__('Problem Description'))
                    ->placeholder(__('Please describe the problem you are facing...'))
                    ->rows(5)
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                return $query->where('user_id', Auth::id());
            })
            ->columns([
                Tables\Columns\TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->searchable()
                    ->sortable()
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('asset.asset')
                    ->label(__('Asset Name'))
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('priority')
                    ->label(__('Priority'))
                    ->badge()
                    ->formatStateUsing(fn($state) => __($state))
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
                    ->formatStateUsing(fn($state) => __($state))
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
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn(SupportTicket $record) => $record->status === 'Open'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn() => false),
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
            'index' => Pages\ListSupportTickets::route('/'),
            'create' => Pages\CreateSupportTicket::route('/create'),
            'edit' => Pages\EditSupportTicket::route('/{record}/edit'),
        ];
    }
}
