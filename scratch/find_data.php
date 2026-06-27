<?php
$dbs = [
    'assetcore',
    'asset_system',
    'assetsapp',
    'assetsystembk193',
    'requestsapp',
    'ams',
    'ams_asset',
    'iams',
    'asset_management'
];

try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3309", "root", "");
    foreach ($dbs as $db) {
        try {
            // Check if db exists
            $stmt = $pdo->query("SHOW DATABASES LIKE '{$db}'");
            if ($stmt->rowCount() == 0) {
                continue;
            }
            
            // Check assets table row count
            $countStmt = $pdo->query("SELECT COUNT(*) FROM `{$db}`.assets");
            if ($countStmt) {
                $count = $countStmt->fetchColumn();
                echo "Database '{$db}' has {$count} rows in assets table.\n";
            } else {
                echo "Database '{$db}' exists but has no assets table.\n";
            }
        } catch (\Exception $e) {
            echo "Database '{$db}': " . $e->getMessage() . "\n";
        }
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
