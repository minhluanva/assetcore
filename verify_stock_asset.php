<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$results = [];

// 1. Check classes exist
$results['SyncService'] = class_exists('App\Services\StockAssetSyncService') ? 'OK' : 'MISSING';
$results['FormHelper'] = class_exists('App\Filament\Support\StockAssetFormHelper') ? 'OK' : 'MISSING';

// 2. HardwareType static methods
try {
    $opts = \App\Models\HardwareType::categoryOptions();
    $results['HardwareType::categoryOptions'] = count($opts) . ' items';
} catch (\Throwable $e) {
    $results['HardwareType::categoryOptions'] = 'ERROR: ' . $e->getMessage();
}

try {
    $opts = \App\Models\HardwareType::getOptionsByCategory('monitor');
    $results['HardwareType::getOptionsByCategory(monitor)'] = count($opts) . ' types';
} catch (\Throwable $e) {
    $results['HardwareType::getOptionsByCategory(monitor)'] = 'ERROR: ' . $e->getMessage();
}

// 3. AssignmentStatus
try {
    $st = \App\Models\AssignmentStatus::findByEnglishName('Active');
    $results['AssignmentStatus::findByEnglishName(Active)'] = $st ? 'ID=' . $st->id : 'NOT FOUND';
} catch (\Throwable $e) {
    $results['AssignmentStatus::findByEnglishName'] = 'ERROR: ' . $e->getMessage();
}

// 4. Lifecycle fillable check
try {
    $lc = new \App\Models\Lifecycle();
    $fillable = $lc->getFillable();
    $results['Lifecycle fillable has asset_id'] = in_array('asset_id', $fillable) ? 'YES' : 'NO';
    $results['Lifecycle fillable has acquisition_date'] = in_array('acquisition_date', $fillable) ? 'YES' : 'NO';
    $results['Lifecycle fillable has retirement_date'] = in_array('retirement_date', $fillable) ? 'YES' : 'NO';
} catch (\Throwable $e) {
    $results['Lifecycle'] = 'ERROR: ' . $e->getMessage();
}

// 5. PeripheralType new columns
try {
    $pt = new \App\Models\PeripheralType();
    $fillable = $pt->getFillable();
    $results['PeripheralType has asset_category'] = in_array('asset_category', $fillable) ? 'YES' : 'NO';
    $results['PeripheralType has default_hardware_type_id'] = in_array('default_hardware_type_id', $fillable) ? 'YES' : 'NO';
} catch (\Throwable $e) {
    $results['PeripheralType'] = 'ERROR: ' . $e->getMessage();
}

// 6. Asset new column
try {
    $a = new \App\Models\Asset();
    $fillable = $a->getFillable();
    $results['Asset has warehouse_outbound_id'] = in_array('warehouse_outbound_id', $fillable) ? 'YES' : 'NO';
} catch (\Throwable $e) {
    $results['Asset'] = 'ERROR: ' . $e->getMessage();
}

// 7. WarehouseOutbound assets relation
try {
    $wo = new \App\Models\WarehouseOutbound();
    $results['WarehouseOutbound::assets() relation'] = method_exists($wo, 'assets') ? 'OK' : 'MISSING';
} catch (\Throwable $e) {
    $results['WarehouseOutbound'] = 'ERROR: ' . $e->getMessage();
}

// 8. PeripheralType seeded asset_category
try {
    $count = \App\Models\PeripheralType::whereNotNull('asset_category')->count();
    $results['PeripheralTypes with asset_category seeded'] = $count . ' rows';
} catch (\Throwable $e) {
    $results['PeripheralType asset_category seeded'] = 'ERROR: ' . $e->getMessage();
}

// 9. StockAssetSyncService instantiation
try {
    $svc = new \App\Services\StockAssetSyncService();
    $results['StockAssetSyncService::new()'] = 'OK';
} catch (\Throwable $e) {
    $results['StockAssetSyncService::new()'] = 'ERROR: ' . $e->getMessage();
}

// 10. Lang file JSON validity
foreach (['en', 'vi', 'ja'] as $lang) {
    $path = "lang/{$lang}.json";
    $json = json_decode(file_get_contents($path), true);
    if ($json === null) {
        $results["lang/{$lang}.json"] = 'INVALID JSON: ' . json_last_error_msg();
    } else {
        $hasConvert = array_key_exists('Convert to Assets', $json);
        $hasSynced = array_key_exists('Synced :created/:total', $json);
        $results["lang/{$lang}.json"] = ($hasConvert && $hasSynced) ? 'OK (' . count($json) . ' keys)' : 'MISSING new keys';
    }
}

// Output
$allOk = true;
foreach ($results as $k => $v) {
    $ok = !str_contains($v, 'ERROR') && !str_contains($v, 'MISSING') && !str_contains($v, 'NOT FOUND') && !str_contains($v, 'INVALID') && !str_contains($v, 'NO');
    if (!$ok) $allOk = false;
    printf("%-55s %s\n", $k, $v);
}
echo PHP_EOL . ($allOk ? '✅ ALL CHECKS PASSED' : '❌ SOME CHECKS FAILED') . PHP_EOL;
