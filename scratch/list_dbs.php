<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3309", "root", "");
    $dbs = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Databases on port 3309:\n";
    foreach ($dbs as $db) {
        echo "  - {$db}\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
