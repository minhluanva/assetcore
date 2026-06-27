<?php

namespace App\Filament\App\Resources\SupportTicketResource\Pages;

use App\Filament\App\Resources\SupportTicketResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use App\Models\User;

class CreateSupportTicket extends CreateRecord
{
    protected static string $resource = SupportTicketResource::class;

    protected function afterCreate(): void
    {
        $admins = User::role(['super_admin', 'manager', 'internal_acc'])->get();
        if ($admins->count() > 0) {
            $notificationData = [
                'title' => __('New Support Ticket'),
                'message' => __(':user has submitted a new support ticket.', [
                    'user' => $this->record->user->name,
                ]),
                'actionLabel' => __('View Ticket'),
                'actionUrl' => url('/admin/support-tickets/' . $this->record->id . '/edit'),
                'type' => 'warning',
            ];

            Notification::make()
                ->title($notificationData['title'])
                ->body($notificationData['message'])
                ->warning()
                ->sendToDatabase($admins);

            // Send email to all relevant admins
            foreach ($admins as $admin) {
                if ($admin->email) {
                    try {
                        $admin->notify(new \App\Notifications\FlexibleNotification($notificationData));
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error('Mail Error: ' . $e->getMessage());
                    }
                }
            }
        }
    }
}
