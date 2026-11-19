<?php

namespace App\Filament\App\Resources\SupplyRequestResource\Pages;

use App\Filament\App\Resources\SupplyRequestResource;
use App\Mail\SupplyRequestSubmitted;
use App\Models\MailSetting;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Mail;

class ManageSupplyRequests extends ManageRecords
{
    protected static string $resource = SupplyRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('New Supply Request'))
                ->modalHeading(__('Yêu cầu cấp phát vật tư'))
                ->modalDescription(__('Chọn danh mục → mặt hàng → xác nhận'))
                ->using(function (array $data, string $model): \Illuminate\Database\Eloquent\Model {
                    $userId = auth()->id();
                    $notes = $data['notes'] ?? null;
                    $cart = $data['cart'] ?? [];

                    $firstRequest = null;
                    $createdRequests = new \Illuminate\Database\Eloquent\Collection();

                    foreach ($cart as $materialId => $quantity) {
                        $qty = (int) $quantity;
                        if ($qty <= 0) continue;

                        $req = $model::create([
                            'user_id'     => $userId,
                            'material_id' => $materialId,
                            'quantity'    => $qty,
                            'user_note'   => $notes,
                            'status'      => $model::STATUS_PENDING,
                        ]);


                        $createdRequests->push($req);

                        if (!$firstRequest) {
                            $firstRequest = $req;
                        }
                    }

                    // Send email to mail group
                    if ($createdRequests->isNotEmpty()) {
                        try {
                            // Get recipients: DB first, fallback to config (reads .env properly)
                            $setting  = MailSetting::where('is_active', true)->first();
                            $groupRaw = !empty(trim((string) $setting?->mail_group))
                                ? $setting->mail_group
                                : config('mail.group', env('MAIL_GROUP', ''));

                            \Log::info('SupplyRequest mail_group resolved: ' . $groupRaw);

                            if (!empty(trim((string) $groupRaw))) {
                                $recipients = array_values(array_filter(
                                    array_map('trim', explode(',', $groupRaw))
                                ));

                                if (!empty($recipients)) {
                                    $createdRequests->load(['material', 'user']);

                                    Mail::to($recipients)->send(
                                        new SupplyRequestSubmitted($createdRequests)
                                    );

                                    \Log::info('SupplyRequest mail sent to: ' . implode(', ', $recipients));
                                }
                            } else {
                                \Log::warning('SupplyRequest mail NOT sent: mail_group is empty.');
                            }
                        } catch (\Throwable $e) {
                            \Log::error('SupplyRequest mail failed: ' . $e->getMessage());
                        }
                    }

                    return $firstRequest ?? new $model();
                })
                ->successNotificationTitle(__('Giỏ hàng đã được gửi duyệt!')),
        ];
    }
}
