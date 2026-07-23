<?php
$s = opcache_get_status(false);
echo "OPcache enabled: " . ($s ? 'yes' : 'no') . "\n";
if ($s) {
    echo "Memory used: " . round($s['memory_usage']['used_memory']/1024/1024, 1) . "MB\n";
    echo "Memory free: " . round($s['memory_usage']['free_memory']/1024/1024, 1) . "MB\n";
    echo "Cached scripts: " . $s['opcache_statistics']['num_cached_scripts'] . "\n";
    echo "Hits: " . $s['opcache_statistics']['hits'] . "\n";
    echo "Misses: " . $s['opcache_statistics']['misses'] . "\n";
    echo "OOM Restarts: " . $s['opcache_statistics']['oom_restarts'] . "\n";
}