<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Asset;
use App\Models\Hardware;

$assets = Asset::where('asset_type', 'hardware')->pluck('id')->toArray();
$hardwares = Hardware::pluck('asset_id')->toArray();

echo "Assets (type hardware): " . count($assets) . "\n";
echo "Hardware table records: " . count($hardwares) . "\n";

$diff = array_diff($assets, $hardwares);
echo "Assets in 'assets' table but missing in 'hardware' table: " . implode(', ', $diff) . "\n";

$diff2 = array_diff($hardwares, $assets);
echo "Records in 'hardware' table but missing/not hardware type in 'assets' table: " . implode(', ', $diff2) . "\n";
