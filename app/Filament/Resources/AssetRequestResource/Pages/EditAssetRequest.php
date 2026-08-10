<?php

namespace App\Filament\Resources\AssetRequestResource\Pages;

use App\Filament\Resources\AssetRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditAssetRequest extends EditRecord
{
    protected static string $resource = AssetRequestResource::class;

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
                'title' => __('Asset Request Status'),
                'message' => __("Your request for :type has been updated to: :status", ['type' => $this->record->asset_type, 'status' => __($this->record->status)]),
                'actionLabel' => __('View My Requests'),
                'actionUrl' => url('/user/asset-requests'),
                'type' => $this->record->status === 'Approved' ? 'success' : ($this->record->status === 'Rejected' ? 'error' : 'info'),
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
