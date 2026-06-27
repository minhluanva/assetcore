<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3309", "root", "");
    $stmt = $pdo->query("SHOW VARIABLES LIKE 'datadir'");
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "MySQL Data Directory: " . $res['Value'] . "\n";
    
    // Now list contents of this data directory
    $datadir = $res['Value'];
    if (is_dir($datadir)) {
        $files = scandir($datadir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $fullPath = $datadir . DIRECTORY_SEPARATOR . $file;
            if (is_dir($fullPath)) {
                echo "  - [DIR] {$file}\n";
            } else {
                echo "  - [FILE] {$file} (" . filesize($fullPath) . " bytes)\n";
            }
        }
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
