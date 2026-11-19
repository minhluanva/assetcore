<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\RestockBatch;
use App\Models\RestockOrder;

$batch = RestockBatch::with('orders')->latest()->first();

if (! $batch) {
    echo "No batch found\n";
    exit(1);
}

echo "Batch #{$batch->id} status={$batch->status}\n";
echo "URL: {$batch->reviewUrl()}\n";

foreach ($batch->orders as $order) {
    echo "  Order #{$order->id} qty={$order->quantity_ordered} status={$order->status}\n";
}

if ($batch->orders->isEmpty()) {
    echo "WARNING: batch has no orders linked!\n";
}
