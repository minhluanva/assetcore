<?php

namespace App\Filament\App\Resources\AssetRequestResource\Pages;

use App\Filament\App\Resources\AssetRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use App\Models\User;

class CreateAssetRequest extends CreateRecord
{
    protected static string $resource = AssetRequestResource::class;

    protected function afterCreate(): void
    {
        $admins = User::role(['super_admin', 'manager', 'internal_acc'])->get();
        if ($admins->count() > 0) {
            $notificationData = [
                'title' => __('New Asset Request'),
                'message' => __(':user has requested a new asset: :type.', [
                    'user' => $this->record->user->name,
                    'type' => $this->record->asset_type,
                ]),
                'actionLabel' => __('View Request'),
                'actionUrl' => url('/admin/asset-requests/' . $this->record->id . '/edit'),
                'type' => 'info',
            ];

            Notification::make()
                ->title($notificationData['title'])
                ->body($notificationData['message'])
                ->success()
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
