<?php

namespace App\Services;

use App\Mail\VendorOrderRequest;
use App\Models\RestockBatch;
use App\Models\RestockOrder;
use App\Models\WarehouseInbound;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RestockOrderService
{
    /**
     * Confirm orders, update status to STATUS_ORDERED, write audit log, and queue vendor order email.
     *
     * @param Collection<int, RestockOrder> $orders
     * @param string|null $overrideVendorEmail Explicit email if provided from UI form
     * @param array|null $ccEmails CC email list
     * @param string|null $notes Additional notes for vendor
     * @param string|null $senderName Sender display name
     */
    public function confirmOrderAndSendVendorMail(
        Collection $orders,
        ?string $overrideVendorEmail = null,
        ?array $ccEmails = null,
        ?string $notes = null,
        ?string $senderName = null
    ): void {
        if ($orders->isEmpty()) {
            return;
        }

        $senderName ??= auth()->user()?->name ?? __('Warehouse Team');

        DB::transaction(function () use ($orders, $overrideVendorEmail, $ccEmails, $notes, $senderName) {
            foreach ($orders as $order) {
                if ($order instanceof \Illuminate\Database\Eloquent\Model) {
                    $order->loadMissing(['material', 'batch']);
                }
            }
            $batchIds = [];

            if (!empty($overrideVendorEmail)) {
                // Scenario A: Single explicit vendor email for all selected items
                $this->processOrderGroup(
                    orders: $orders,
                    recipientEmail: trim($overrideVendorEmail),
                    ccEmails: $ccEmails,
                    notes: $notes,
                    senderName: $senderName
                );

                foreach ($orders as $order) {
                    if ($order->restock_batch_id) {
                        $batchIds[$order->restock_batch_id] = true;
                    }
                }
            } else {
                // Scenario B: Auto Multi-Vendor grouping based on Material's last inbound vendor
                $groupedByEmail = $orders->groupBy(function (RestockOrder $order) {
                    return $this->resolveVendorEmailForMaterial($order);
                });

                foreach ($groupedByEmail as $email => $groupOrders) {
                    $this->processOrderGroup(
                        orders: $groupOrders,
                        recipientEmail: $email,
                        ccEmails: $ccEmails,
                        notes: $notes,
                        senderName: $senderName
                    );

                    foreach ($groupOrders as $order) {
                        if ($order->restock_batch_id) {
                            $batchIds[$order->restock_batch_id] = true;
                        }
                    }
                }
            }

            // Update associated RestockBatches if all orders in batch are confirmed
            foreach (array_keys($batchIds) as $batchId) {
                $batch = RestockBatch::find($batchId);
                if (! $batch || $batch->status === RestockBatch::STATUS_CONFIRMED) {
                    continue;
                }

                $hasRemainingPending = RestockOrder::where('restock_batch_id', $batchId)
                    ->whereIn('status', [RestockOrder::STATUS_DRAFT, RestockOrder::STATUS_PENDING_REVIEW])
                    ->exists();

                if (! $hasRemainingPending) {
                    $batch->update([
                        'status' => RestockBatch::STATUS_CONFIRMED,
                        'reviewed_at' => now(),
                    ]);
                }
            }
        });
    }

    /**
     * Process order group: update status, record audit trail, and dispatch queued mail.
     */
    protected function processOrderGroup(
        Collection $orders,
        string $recipientEmail,
        ?array $ccEmails,
        ?string $notes,
        string $senderName
    ): void {
        $now = now();

        $itemsPayload = $orders->map(fn (RestockOrder $order) => [
            'material_name' => $order->material->material_name ?? '-',
            'material_code' => $order->material->material_code ?? '-',
            'quantity' => $order->quantity_ordered,
            'unit' => $order->material->unit ?? '-',
        ])->values()->all();

        // Queue vendor order request email
        $mailable = new VendorOrderRequest(
            items: $itemsPayload,
            notes: $notes,
            senderName: $senderName
        );

        $mail = Mail::to($recipientEmail);

        if (!empty($ccEmails)) {
            $validCcs = collect($ccEmails)
                ->map(fn ($e) => trim($e))
                ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
                ->values()
                ->all();

            if (!empty($validCcs)) {
                $mail->cc($validCcs);
            }
        }

        $mail->queue($mailable);

        // Update each order in the group
        foreach ($orders as $order) {
            $order->update([
                'status' => RestockOrder::STATUS_ORDERED,
                'vendor_email_sent_at' => $now,
                'vendor_email_sent_to' => $recipientEmail,
            ]);
        }
    }

    /**
     * Resolve vendor email for a given order's material from historical WarehouseInbound records or batch recipient.
     */
    protected function resolveVendorEmailForMaterial(RestockOrder $order): string
    {
        if ($order->material_id) {
            $inbound = WarehouseInbound::where('material_id', $order->material_id)
                ->whereNotNull('vendor_id')
                ->with('vendor')
                ->latest('warehouse_date')
                ->first();

            if ($inbound && $inbound->vendor && !empty($inbound->vendor->email)) {
                return trim($inbound->vendor->email);
            }
        }

        if ($order->batch && !empty($order->batch->recipient_email)) {
            return trim($order->batch->recipient_email);
        }

        return config('mail.from.address', 'warehouse@company.com');
    }
}
