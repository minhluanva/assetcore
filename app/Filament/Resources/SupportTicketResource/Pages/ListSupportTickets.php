<?php

namespace App\Filament\Resources\SupportTicketResource\Pages;

use App\Filament\Resources\SupportTicketResource;
use App\Models\Asset;
use App\Models\SupportTicket;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class ListSupportTickets extends ListRecords
{
    protected static string $resource = SupportTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create_batch_maintenance')
                ->label(__('Batch Maintenance Plan'))
                ->icon('heroicon-o-wrench-screwdriver')
                ->color('warning')
                ->form([
                    Forms\Components\Select::make('asset_ids')
                        ->label(__('Select Assets'))
                        ->placeholder(__('Search and select assets by code or name...'))
                        ->multiple()
                        ->searchable()
                        ->options(function () {
                            return Asset::with(['currentAssignment.user'])->get()->mapWithKeys(function ($asset) {
                                $code = $asset->Asset_Code ?? __('N/A');
                                $name = $asset->asset ?? '';
                                $user = $asset->currentAssignment?->user;
                                $userLabel = $user ? " (" . __('Assigned to') . ": {$user->name})" : " (" . __('In Stock') . ")";
                                return [$asset->id => "{$code} - {$name}{$userLabel}"];
                            });
                        })
                        ->required()
                        ->helperText(__('Assets will automatically look up and assign the maintenance ticket to their current holder.')),

                    Forms\Components\DatePicker::make('scheduled_date')
                        ->label(__('Scheduled Maintenance Date'))
                        ->default(now()->addDays(7))
                        ->required(),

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
                        ->label(__('Maintenance Description / Notes'))
                        ->default(__('Routine hardware maintenance, cleaning, and inspection.'))
                        ->rows(3)
                        ->required(),

                    Forms\Components\Toggle::make('send_notification')
                        ->label(__('Send Email Notification to Assigned Users?'))
                        ->default(true)
                        ->helperText(__('Ask for confirmation: If enabled, an email notification will be sent to the user currently assigned to each asset.')),
                ])
                ->action(function (array $data) {
                    $createdCount = 0;
                    $assets = Asset::with(['currentAssignment.user'])->whereIn('id', $data['asset_ids'])->get();

                    foreach ($assets as $asset) {
                        $user = $asset->currentAssignment?->user;

                        $ticket = SupportTicket::create([
                            'type' => 'maintenance',
                            'user_id' => $user?->id ?? auth()->id(),
                            'asset_id' => $asset->id,
                            'scheduled_date' => $data['scheduled_date'],
                            'issue_description' => $data['issue_description'],
                            'priority' => $data['priority'],
                            'status' => 'Open',
                            'mail_sent' => false,
                        ]);

                        if (! empty($data['send_notification']) && $user && $user->email) {
                            try {
                                $user->notify(new \App\Notifications\FlexibleNotification([
                                    'via' => ['mail'],
                                    'title' => __('Maintenance Plan Scheduled'),
                                    'message' => __('Your assigned device (:code - :name) is scheduled for maintenance on :date.', [
                                        'code' => $asset->Asset_Code ?? 'N/A',
                                        'name' => $asset->asset ?? 'Device',
                                        'date' => \Carbon\Carbon::parse($data['scheduled_date'])->format('d/m/Y'),
                                    ]),
                                    'actionLabel' => __('View Tickets'),
                                    'actionUrl' => url('/user/support-tickets'),
                                    'type' => 'info',
                                ]));
                                $ticket->update(['mail_sent' => true]);
                            } catch (\Throwable $e) {
                                Log::error("Failed sending batch maintenance email to user {$user->id}: " . $e->getMessage());
                            }
                        }

                        $createdCount++;
                    }

                    Notification::make()
                        ->title(__('Batch Maintenance Plan Created'))
                        ->body(__('Successfully created maintenance tickets for :count assets.', ['count' => $createdCount]))
                        ->success()
                        ->send();
                }),

            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('All'))
                ->badge(fn () => $this->getModel()::count()),

            'upgrade' => Tab::make(__('Upgrade History'))
                ->icon('heroicon-o-arrow-up-circle')
                ->badge(fn () => $this->getModel()::where('type', 'upgrade')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'upgrade')),

            'maintenance' => Tab::make(__('Maintenance Plans'))
                ->icon('heroicon-o-wrench-screwdriver')
                ->badge(fn () => $this->getModel()::where('type', 'maintenance')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'maintenance')),

            'support' => Tab::make(__('Support Requests'))
                ->icon('heroicon-o-lifebuoy')
                ->badge(fn () => $this->getModel()::where('type', 'support')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'support')),
        ];
    }
}
