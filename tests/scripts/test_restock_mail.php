<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Mail\InventorySuggestionReport;
use App\Models\RestockBatch;
use Illuminate\Support\Facades\Mail;

$batch = RestockBatch::with('orders.material')->latest()->first();

if (! $batch) {
    echo "No batch\n";
    exit(1);
}

$suggestions = $batch->orders->map(fn ($order) => [
    'material_name' => $order->material->material_name,
    'material_code' => $order->material->material_code,
    'unit' => $order->material->unit,
    'current_stock' => $order->material->current_stock,
    'min_stock' => $order->material->min_stock,
    'recommended_qty' => $order->quantity_ordered,
])->toArray();

try {
    Mail::to('minhluan@vnmatsuya.com')->send(new InventorySuggestionReport(
        $suggestions,
        'Test send',
        'Test User',
        $batch->reviewUrl()
    ));
    echo "Mail sent OK\n";
} catch (Throwable $e) {
    echo "Mail FAILED: " . $e->getMessage() . "\n";
}
