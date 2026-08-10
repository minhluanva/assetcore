<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Asset;
use App\Models\Assignment;
use Illuminate\Support\Facades\DB;

// Find assets that are NOT currently assigned
// A current assignment is the latest assignment for an asset that has assignment_status = 1 (Active)
$activeAssignmentAssetIds = Assignment::query()
    ->whereIn('id', function ($query) {
        $query->select(DB::raw('MAX(id)'))
            ->from('assignments')
            ->groupBy('asset_id');
    })
    ->where('assignment_status', 1) // 1 = Active in AssignmentStatus
    ->pluck('asset_id')
    ->toArray();

echo "Active Assignment Asset IDs count: " . count($activeAssignmentAssetIds) . "\n";

// Update assets NOT in this list to Inactive (2) if they are currently Active (1)
$updatedCount = Asset::whereNotIn('id', $activeAssignmentAssetIds)
    ->where('asset_status', 1) // Currently Active
    ->update(['asset_status' => 2]); // Set to Inactive

echo "Updated $updatedCount assets to Inactive status.\n";
