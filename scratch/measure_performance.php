<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SupplyRequest;
use App\Models\Lifecycle;
use App\Models\Asset;

function measure($name, $callback) {
    $start = microtime(true);
    $result = $callback();
    $end = microtime(true);
    echo "$name: " . ($end - $start) . "s (Result: $result)\n";
}

measure("SupplyRequest", function() {
    return SupplyRequest::where('status', 'pending')->count();
});

measure("Lifecycle", function() {
    return Lifecycle::where('retirement_date', '<=', now())->count();
});

measure("AssetInStock", function() {
    return Asset::where('asset_status', 1)
        ->whereDoesntHave('assignments', function ($query) {
            $query->whereNull('end_date');
        })
        ->count();
});
