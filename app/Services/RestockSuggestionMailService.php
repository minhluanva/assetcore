<?php

namespace App\Services;

use App\Mail\InventorySuggestionReport;
use App\Models\RestockBatch;
use App\Models\RestockOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class RestockSuggestionMailService
{
    public function __construct(
        protected InventorySuggestionService $suggestionService,
        protected RestockSuggestionExportService $exportService,
    ) {}

    public function buildSuggestionsPayload(Collection $orders): array
    {
        return $orders->map(function (RestockOrder $order) {
            $order->loadMissing('material');

            return [
                'material_name' => $order->material->material_name,
                'material_code' => $order->material->material_code,
                'unit' => $order->material->unit,
                'current_stock' => $order->material->current_stock,
                'min_stock' => $order->material->min_stock,
                'avg_monthly_usage' => round(
                    $this->suggestionService->calculateAverageMonthlyUsage(
                        $order->material_id,
                        $order->material->suggestion_threshold_months ?: 3
                    ),
                    2
                ),
                'recommended_qty' => $order->quantity_ordered,
            ];
        })->values()->all();
    }

    public function sendBatchReviewEmail(RestockBatch $batch, ?string $senderName = null): void
    {
        $batch->loadMissing(['orders.material', 'user']);
        $payload = $this->buildSuggestionsPayload($batch->orders);
        $senderName ??= $batch->user?->name ?? auth()->user()?->name ?? __('Warehouse Team');

        $mail = Mail::to($batch->recipient_email);

        if (! empty($batch->cc_emails)) {
            $mail->cc($batch->cc_emails);
        }

        $mail->send(new InventorySuggestionReport(
            $payload,
            $batch->notes,
            $senderName,
            $batch->reviewUrl(),
            null,
            null,
        ));
    }

    public function resendBatchReviewEmail(RestockBatch $batch, bool $renewToken = true): RestockBatch
    {
        if ($renewToken) {
            $batch->renewReviewAccess();
        } else {
            $batch->extendReviewAccess();
        }

        $batch->update([
            'last_resent_at' => now(),
        ]);

        $this->sendBatchReviewEmail($batch);

        return $batch->fresh();
    }
}
