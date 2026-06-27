<?php
$paths = [
    "D:\\laragon\\data\\mysql",
    "D:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\data",
    "C:\\laragon\\data\\mysql",
    "C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\data",
];

foreach ($paths as $path) {
    if (is_dir($path)) {
        echo "Found data dir: {$path}\n";
        $files = scandir($path);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $fullPath = $path . DIRECTORY_SEPARATOR . $file;
            if (is_dir($fullPath)) {
                echo "  - [DIR] {$file}\n";
            } else {
                echo "  - [FILE] {$file} (" . filesize($fullPath) . " bytes)\n";
            }
        }
    }
}
