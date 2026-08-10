<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupportTicketResource\Pages;
use App\Models\SupportTicket;
use App\Models\TicketUpgradeDetail;
use App\Models\User;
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

    public static function getPluralModelLabel(): string
    {
        return __('Support & Maintenance Tickets');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Requests & Support');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Ticket Information'))
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Select::make('type')
                                    ->label(__('Ticket Type'))
                                    ->options([
                                        'support' => __('Support Request'),
                                        'maintenance' => __('Maintenance Plan'),
                                        'upgrade' => __('Upgrade Request'),
                                    ])
                                    ->default('support')
                                    ->required()
                                    ->live(),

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

                                Forms\Components\Select::make('status')
                                    ->label(__('Status'))
                                    ->options([
                                        'Open' => __('Open'),
                                        'In Progress' => __('In Progress'),
                                        'Resolved' => __('Resolved'),
                                        'Closed' => __('Closed'),
                                    ])
                                    ->default('Open')
                                    ->required(),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('user_id')
                                    ->label(__('Reported By'))
                                    ->relationship('user', 'name')
                                    ->getOptionLabelFromRecordUsing(fn($record) => $record ? "{$record->name} ({$record->manv})" : __('Unknown User'))
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                Forms\Components\Select::make('asset_id')
                                    ->label(__('Asset'))
                                    ->relationship('asset', 'Asset_Code')
                                    ->getOptionLabelFromRecordUsing(function ($record) {
                                        $code = $record->Asset_Code ?? __('Unknown Asset');
                                        $name = $record->asset ?? '';
                                        return $name ? "{$code} - {$name}" : $code;
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('assigned_to')
                                    ->label(__('Assigned Technician'))
                                    ->options(fn() => User::pluck('name', 'id'))
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),

                                Forms\Components\Select::make('linked_ticket_id')
                                    ->label(__('Linked User Ticket'))
                                    ->options(function ($record) {
                                        $query = SupportTicket::where('type', 'support');
                                        if ($record) {
                                            $query->where('id', '!=', $record->id);
                                        }
                                        return $query->latest()
                                            ->get()
                                            ->mapWithKeys(fn($t) => [$t->id => "#{$t->id} - {$t->user?->name}: " . mb_strimwidth($t->issue_description, 0, 40, '...')]);
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->helperText(__('Link an admin upgrade/maintenance ticket back to an original user support request.')),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\DatePicker::make('scheduled_date')
                                    ->label(__('Scheduled Maintenance Date'))
                                    ->visible(fn(Forms\Get $get) => $get('type') === 'maintenance'),

                                Forms\Components\DatePicker::make('completed_date')
                                    ->label(__('Completed Date'))
                                    ->visible(fn(Forms\Get $get) => $get('type') === 'maintenance'),
                            ]),

                        Forms\Components\Textarea::make('issue_description')
                            ->label(__('Problem / Requirement Description'))
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('resolution_notes')
                            ->label(__('Resolution Notes / Execution Result'))
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder(__('Enter work done or upgrade notes...')),
                    ]),

                Forms\Components\Section::make(__('Hardware Upgrade / Component Replacement Details'))
                    ->visible(fn(Forms\Get $get) => in_array($get('type'), ['upgrade', 'maintenance']))
                    ->description(__('Record hardware upgrades or component replacements done during this ticket. Resolving the ticket automatically updates the asset specifications.'))
                    ->schema([
                        Forms\Components\Repeater::make('upgradeDetails')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('component')
                                    ->label(__('Component'))
                                    ->options(TicketUpgradeDetail::componentOptions())
                                    ->required(),

                                Forms\Components\TextInput::make('current_value')
                                    ->label(__('Current Spec (Before)'))
                                    ->placeholder(__('e.g. 8GB DDR4')),

                                Forms\Components\TextInput::make('requested_value')
                                    ->label(__('Requested Spec'))
                                    ->required()
                                    ->placeholder(__('e.g. 16GB DDR4')),

                                Forms\Components\TextInput::make('approved_value')
                                    ->label(__('Approved Spec (After)'))
                                    ->placeholder(__('e.g. 16GB DDR4')),
                            ])
                            ->columns(4)
                            ->defaultItems(1)
                            ->addActionLabel(__('Add Component Upgrade')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('ID'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'support' => __('Support'),
                        'maintenance' => __('Maintenance'),
                        'upgrade' => __('Upgrade'),
                        default => __($state),
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'support' => 'info',
                        'maintenance' => 'warning',
                        'upgrade' => 'primary',
                        default => 'gray',
                    })
                    ->sortable(),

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

                Tables\Columns\TextColumn::make('assignedTo.name')
                    ->label(__('Technician'))
                    ->searchable()
                    ->sortable()
                    ->placeholder(__('Unassigned')),

                Tables\Columns\TextColumn::make('scheduled_date')
                    ->label(__('Scheduled Date'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('priority')
                    ->label(__('Priority'))
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => __($state))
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
                    ->formatStateUsing(fn(string $state): string => __($state))
                    ->color(fn(string $state): string => match ($state) {
                        'Open' => 'warning',
                        'In Progress' => 'primary',
                        'Resolved' => 'success',
                        'Closed' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('Ticket Type'))
                    ->options([
                        'support' => __('Support Request'),
                        'maintenance' => __('Maintenance Plan'),
                        'upgrade' => __('Upgrade Request'),
                    ]),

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
                Tables\Actions\Action::make('send_reminder')
                    ->label(__('Send Reminder Email'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn(SupportTicket $record) => $record->type === 'maintenance' && in_array($record->status, ['Open', 'In Progress']))
                    ->requiresConfirmation()
                    ->action(function (SupportTicket $record) {
                        $user = $record->user;
                        $asset = $record->asset;

                        if (!$user || !$user->email) {
                            \Filament\Notifications\Notification::make()->title(__('User has no email address.'))->warning()->send();
                            return;
                        }

                        try {
                            $user->notify(new \App\Notifications\FlexibleNotification([
                                'via' => ['mail'],
                                'title' => __('Upcoming Maintenance Reminder'),
                                'message' => __('Reminder: Your assigned device (:code - :name) is scheduled for maintenance on :date.', [
                                    'code' => $asset?->Asset_Code ?? 'N/A',
                                    'name' => $asset?->asset ?? 'Device',
                                    'date' => \Carbon\Carbon::parse($record->scheduled_date)->format('d/m/Y'),
                                ]),
                                'actionLabel' => __('View Tickets'),
                                'actionUrl' => url('/user/support-tickets'),
                                'type' => 'warning',
                            ]));

                            \Filament\Notifications\Notification::make()
                                ->title(__('Reminder Sent Successfully'))
                                ->body(__('Maintenance reminder email sent to :email.', ['email' => $user->email]))
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            \Filament\Notifications\Notification::make()->title(__('Failed sending email: ') . $e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->modifyQueryUsing(fn(Builder $query) => $query->with(['user', 'asset', 'assignedTo', 'upgradeDetails']))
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSupportTickets::route('/'),
            'edit' => Pages\EditSupportTicket::route('/{record}/edit'),
        ];
    }
}
