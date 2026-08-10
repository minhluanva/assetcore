<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AssetStatus;
use App\Models\AssignmentStatus;

echo "AssetStatus count: " . AssetStatus::count() . "\n";
foreach (AssetStatus::all() as $s) {
    echo "  {$s->id}: {$s->asset_status}\n";
}

echo "\nAssignmentStatus count: " . AssignmentStatus::count() . "\n";
foreach (AssignmentStatus::all() as $s) {
    echo "  {$s->id}: {$s->assignment_status}\n";
}
