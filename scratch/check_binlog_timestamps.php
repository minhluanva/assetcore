<?php
$dumpFile = 'd:\\laragon\\www\\assetcore\\scratch\\binlog_dump.txt';
if (!file_exists($dumpFile)) {
    echo "Dump file not found.\n";
    exit;
}

$lines = file($dumpFile);

function findTimestampAbove($lines, $lineNumber) {
    for ($i = $lineNumber; $i >= 0; $i--) {
        if (preg_match('/^#\s+(\d{6}\s+\d{1,2}:\d{2}:\d{2})/', $lines[$i], $matches)) {
            return $matches[1];
        }
        if (preg_match('/timestamp=(\d+)/', $lines[$i], $matches)) {
            return date('Y-m-d H:i:s', $matches[1]);
        }
    }
    return 'Unknown';
}

$targets = [6309, 11880, 16760, 22163];
foreach ($targets as $t) {
    $time = findTimestampAbove($lines, $t);
    echo "Line {$t} statement timestamp: {$time}\n";
    // Also show 5 lines before and after
    echo "Context:\n";
    for ($i = max(0, $t - 3); $i <= min(count($lines)-1, $t + 3); $i++) {
        echo "  {$i}: " . trim($lines[$i]) . "\n";
    }
    echo "---------------------------------\n";
}
