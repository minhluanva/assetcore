<?php

namespace App\Observers;

use App\Models\RestockOrder;
use App\Models\RestockOrderAdjustment;
use App\Services\RestockAdjustmentContext;

class RestockOrderObserver
{
    public function updating(RestockOrder $order): void
    {
        if (! $order->isDirty('quantity_ordered')) {
            return;
        }

        $oldQuantity = (int) $order->getOriginal('quantity_ordered');
        $newQuantity = (int) $order->quantity_ordered;

        if ($oldQuantity === $newQuantity) {
            return;
        }

        RestockOrderAdjustment::create([
            'restock_order_id' => $order->id,
            'restock_batch_id' => $order->restock_batch_id,
            'old_quantity' => $oldQuantity,
            'new_quantity' => $newQuantity,
            'source' => RestockAdjustmentContext::source(),
            'user_id' => auth()->id(),
            'actor_name' => RestockAdjustmentContext::actorName(),
            'notes' => RestockAdjustmentContext::notes(),
        ]);
    }
}
