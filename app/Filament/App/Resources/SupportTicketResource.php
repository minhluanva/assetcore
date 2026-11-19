<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\SupportTicketResource\Pages;
use App\Models\Asset;
use App\Models\SupportTicket;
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

    public static function getPluralModelLabel(): string
    {
        return __('Support & Maintenance Tickets');
    }

    public static function getNavigationLabel(): string
    {
        return __('Support & Maintenance Tickets');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('user_id')
                    ->default(fn () => Auth::id()),

                Forms\Components\Hidden::make('status')
                    ->default('Open'),

                Forms\Components\Select::make('type')
                    ->label(__('Request Type'))
                    ->options([
                        'support' => __('Support / Issue Report'),
                        'maintenance' => __('Maintenance Inquiry'),
                    ])
                    ->default('support')
                    ->required(),

                Forms\Components\Select::make('asset_id')
                    ->label(__('Assigned Asset'))
                    ->options(function () {
                        $userManv = Auth::user()->manv ?? Auth::user()->id_num;
                        if (! $userManv) {
                            return [];
                        }

                        $assignments = \App\Models\Assignment::currentlyInUse($userManv)
                            ->with(['asset.hardware.hardwareType', 'asset.model.brand'])
                            ->get();

                        $options = [];
                        foreach ($assignments as $assignment) {
                            $asset = $assignment->asset;
                            if (! $asset) {
                                continue;
                            }

                            $code = $asset->Asset_Code ?: __('N/A');
                            $isCode = $asset->hardware?->IS_Code ? " ({$asset->hardware->IS_Code})" : '';
                            $name = $asset->asset ?: ($asset->model?->brand?->name ? "{$asset->model->brand->name} {$asset->model->name}" : '');

                            $label = $name ? "{$code}{$isCode} - {$name}" : "{$code}{$isCode}";
                            $options[$asset->id] = $label;
                        }

                        return $options;
                    })
                    ->placeholder(__('Select your assigned asset...'))
                    ->required()
                    ->searchable()
                    ->preload()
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
                    ->placeholder(__('Please describe the issue or requirement in detail...'))
                    ->rows(5)
                    ->required()
                    ->columnSpanFull(),

                Forms\Components\Section::make(__('Linked Admin Process'))
                    ->visible(fn ($record) => $record && $record->childTickets()->exists())
                    ->schema([
                        Forms\Components\Placeholder::make('linked_admin_tickets')
                            ->label(__('Admin Tickets Created for this Request'))
                            ->content(function ($record) {
                                if (! $record) {
                                    return '';
                                }

                                return $record->childTickets->map(function ($ticket) {
                                    $typeLabel = ucfirst($ticket->type);
                                    return "• Ticket #{$ticket->id} ({$typeLabel}) - Status: {$ticket->status}";
                                })->implode("\n");
                            }),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                return $query->where('user_id', Auth::id())
                    ->with(['asset.hardware', 'asset.model.brand']);
            })
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'support' => __('Support'),
                        'maintenance' => __('Maintenance'),
                        'upgrade' => __('Upgrade'),
                        default => __($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'support' => 'info',
                        'maintenance' => 'warning',
                        'upgrade' => 'primary',
                        default => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->formatStateUsing(function ($state, $record) {
                        $displayState = $state ?: __('N/A');
                        $isCode = $record->asset?->hardware?->IS_Code;
                        if ($isCode) {
                            return new \Illuminate\Support\HtmlString("
                                <div class='leading-tight'>
                                    <span class='text-sm font-medium'>{$displayState}</span><br>
                                    <span class='text-xs text-gray-500'>{$isCode}</span>
                                </div>
                            ");
                        }
                        return $displayState;
                    })
                    ->searchable()
                    ->sortable()
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('asset.asset')
                    ->label(__('Asset Name'))
                    ->description(fn ($record) => $record->asset?->hardware?->specifications)
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('scheduled_date')
                    ->label(__('Scheduled Date'))
                    ->date('d/m/Y')
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('priority')
                    ->label(__('Priority'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => __($state))
                    ->color(fn (string $state): string => match ($state) {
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
                    ->formatStateUsing(fn ($state) => __($state))
                    ->color(fn (string $state): string => match ($state) {
                        'Open' => 'warning',
                        'In Progress' => 'primary',
                        'Resolved' => 'success',
                        'Closed' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Reported At'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (SupportTicket $record) => $record->status === 'Open'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => false),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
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
