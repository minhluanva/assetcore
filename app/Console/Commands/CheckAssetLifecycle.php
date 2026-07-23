<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Models\Lifecycle;
use App\Models\User;
use App\Notifications\FlexibleNotification;
use Illuminate\Support\Carbon;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Notifications\Actions\Action as FilamentAction;

class CheckAssetLifecycle extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assetcore:check-lifecycle';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan for assets nearing retirement and notify managers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = 0;
        $now = Carbon::now();

        // 1. Get Notification Recipient (Mail Group preference)
        $mailSetting = \App\Models\MailSetting::where('is_active', true)->first();
        $groupEmail = $mailSetting?->mail_group;

        // 2. Scan for assets that have reached or exceeded lifecycle duration
        $lifecycles = Lifecycle::whereNotNull('acquisition_date')->get();

        foreach ($lifecycles as $lifecycle) {
            $asset = $lifecycle->asset;
            if (!$asset)
                continue;

            // 1. Status Filter: Only notify for Active assets (ID: 1)
            if ($asset->asset_status !== 1) {
                continue;
            }

            $duration = $lifecycle->lifecycle_duration;
            $retirementDate = $lifecycle->retirement_date ? Carbon::parse($lifecycle->retirement_date) : null;

            // Skip notification if no duration or retirement date is set (meaning No Lifecycle Management)
            if (!$duration || !$retirementDate)
                continue;

            // 2. Frequency Filter: Only notify once every 30 days
            if ($lifecycle->last_notified_at && Carbon::parse($lifecycle->last_notified_at)->addDays(30)->isFuture()) {
                continue;
            }

            $remainingLifespan = $now->diffInDays($retirementDate, false);

            // Trigger notification when usage hits or exceeds the duration or is nearing retirement (<= 30 days)
            if ($remainingLifespan <= 30) {
                $isExpired = $remainingLifespan <= 0;
                $messageTemplate = $isExpired 
                    ? "Thông báo thiết bị với mã tài sản :code đã vượt quá vòng đời cho phép (:duration năm), nếu tiếp tục sử dụng hãy thường xuyên kiểm tra ổ cứng hạn chế mất dữ liệu."
                    : "Thông báo thiết bị với mã tài sản :code sắp hết vòng đời cho phép (:duration năm), vui lòng chuẩn bị phương án thay thế hoặc kiểm tra bảo trì.";

                $message = __($messageTemplate, [
                    'code' => $asset->Asset_Code,
                    'duration' => $duration,
                ]);

                $notificationData = [
                    'title' => __('Cảnh báo Vòng đời Tài sản'),
                    'message' => $message,
                    'actionLabel' => __('Xem Tài sản'),
                    'actionUrl' => url('/admin/assets/' . $asset->id),
                    'type' => 'danger',
                ];

                // 3. Notify administrators and managers via system ONLY (Filament Database Notification)
                $recipients = User::role(['super_admin'])->get();
                foreach ($recipients as $recipient) {
                    FilamentNotification::make()
                        ->title(__('Cảnh báo Vòng đời Tài sản'))
                        ->body($message)
                        ->danger()
                        ->icon('heroicon-o-exclamation-triangle')
                        ->actions([
                            FilamentAction::make('view')
                                ->label(__('Xem Tài sản'))
                                ->url(url('/admin/assets/' . $asset->id))
                                ->button(),
                        ])
                        ->sendToDatabase($recipient);
                }

                // 4. Handle Email Notifications
                if ($groupEmail) {
                    \Illuminate\Support\Facades\Notification::route('mail', $groupEmail)
                        ->notify(new FlexibleNotification(array_merge($notificationData, ['via' => ['mail']])));
                } else {
                    foreach ($recipients as $recipient) {
                        $recipient->notify(new FlexibleNotification(array_merge($notificationData, ['via' => ['mail']])));
                    }
                }

                // 5. Update last_notified_at to prevent daily spam
                $lifecycle->update(['last_notified_at' => $now]);
                
                $count++;
            }
        }

        $this->info("Scan completed. Processed {$count} alerts.");
    }
}
