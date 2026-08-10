<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$asset = App\Models\Asset::find(422);
if ($asset) {
    print_r($asset->toArray());
} else {
    echo "Asset 422 not found.\n";
}
