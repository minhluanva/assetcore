<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Asset;
use App\Models\Hardware;

echo "--- ANALYZING ORPHANS ---\n";

$h_ids = Hardware::pluck('asset_id')->toArray();
$a_ids = Asset::where('asset_type', 'hardware')->pluck('id')->toArray();

$h_orphans = array_diff($h_ids, $a_ids);
$a_orphans = array_diff($a_ids, $h_ids);

echo "Hardware IDs missing in Assets: " . implode(', ', $h_orphans) . " (Count: " . count($h_orphans) . ")\n";
echo "Asset IDs missing in Hardware: " . implode(', ', $a_orphans) . " (Count: " . count($a_orphans) . ")\n";

if (!empty($h_orphans)) {
    echo "\nFixing Hardware orphans (creating missing Assets)...\n";
    foreach ($h_orphans as $id) {
        $h = Hardware::where('asset_id', $id)->first();
        // Create an Asset with the same ID? 
        // No, we can't force the ID easily if it's auto-increment, 
        // but since Hardware.asset_id is the primary key and it's 249+ it might be high.
        // Let's just create a new asset and update the hardware.asset_id if needed, 
        // but that's risky for relations.
        
        // Actually, let's see if we can force the ID.
        Asset::insert([
            'id' => $id,
            'asset_type' => 'hardware',
            'asset_status' => 2, // Inactive
            'Asset_Code' => $h->Asset_Code ?? 'FIXED-' . $id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        echo "Created Asset ID: $id for Hardware\n";
    }
}

if (!empty($a_orphans)) {
    echo "\nFixing Asset orphans (deleting assets with no hardware)...\n";
    foreach ($a_orphans as $id) {
        Asset::where('id', $id)->delete();
        echo "Deleted Asset ID: $id (no hardware found)\n";
    }
}

echo "\n--- FINAL CHECK ---\n";
echo "Total Hardware: " . Hardware::count() . "\n";
echo "Total Assets (type=hardware): " . Asset::where('asset_type', 'hardware')->count() . "\n";
