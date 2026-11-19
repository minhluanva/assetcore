<?php

namespace App\Filament\Resources\SupportTicketResource\Pages;

use App\Filament\Resources\SupportTicketResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditSupportTicket extends EditRecord
{
    protected static string $resource = SupportTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record->user) {
            $notificationData = [
                'title' => __('Ticket Status Updated'),
                'message' => __("Your support ticket has been updated by Admin to: :status", ['status' => __($this->record->status)]),
                'actionLabel' => __('View My Tickets'),
                'actionUrl' => url('/user/support-tickets'),
                'type' => $this->record->status === 'Completed' ? 'success' : 'info',
            ];

            Notification::make()
                ->title($notificationData['title'])
                ->body($notificationData['message'])
                ->info()
                ->sendToDatabase($this->record->user);

            // Send email to employee
            if ($this->record->user->email) {
                try {
                    $this->record->user->notify(new \App\Notifications\FlexibleNotification($notificationData));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Mail Error: ' . $e->getMessage());
                }
            }
        }
    }
}
