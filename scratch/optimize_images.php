<?php

/**
 * Image optimizer v2 - uses PNG source → WebP output with proper quality
 */

$images = [
    ['path' => __DIR__ . '/../public/images/hardware-logo.webp',     'maxW' => 500,  'quality' => 80],
    ['path' => __DIR__ . '/../public/images/software-logo.webp',     'maxW' => 500,  'quality' => 80],
    ['path' => __DIR__ . '/../public/images/peripherals-logo.webp',  'maxW' => 500,  'quality' => 80],
    ['path' => __DIR__ . '/../public/images/background_login.webp',  'maxW' => 1440, 'quality' => 65],
    ['path' => __DIR__ . '/../public/images/background_login1.webp', 'maxW' => 1440, 'quality' => 65],
    ['path' => __DIR__ . '/../public/images/company-logo.webp',      'maxW' => 400,  'quality' => 80],
];

$totalSaved = 0;

foreach ($images as $item) {
    $path    = realpath($item['path']);
    $maxW    = $item['maxW'];
    $quality = $item['quality'];

    if (!$path || !file_exists($path)) {
        echo "MISSING: " . basename($item['path']) . PHP_EOL;
        continue;
    }

    $sizeBefore = filesize($path);
    $info = getimagesize($path);
    $mime = $info['mime'] ?? 'unknown';
    $w    = $info[0];
    $h    = $info[1];

    echo basename($path) . " [detected: {$mime}, {$w}x{$h}]" . PHP_EOL;

    // Load based on actual mime
    $img = match ($mime) {
        'image/png'  => imagecreatefrompng($path),
        'image/jpeg' => imagecreatefromjpeg($path),
        'image/webp' => imagecreatefromwebp($path),
        default      => null,
    };

    if (!$img) {
        echo "  -> FAIL (cannot load)" . PHP_EOL;
        continue;
    }

    // Resize
    $targetW = ($w > $maxW) ? $maxW : $w;
    $targetH = ($w > $maxW) ? (int)($h * $maxW / $w) : $h;

    if ($targetW !== $w) {
        $resized = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $bg = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefilledrectangle($resized, 0, 0, $targetW - 1, $targetH - 1, $bg);
        imagecopyresampled($resized, $img, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
        imagedestroy($img);
        $img = $resized;
        echo "  -> Resized: {$w}x{$h} → {$targetW}x{$targetH}" . PHP_EOL;
    }

    // Write optimized WebP  
    $tmp = $path . '.tmp.webp';
    imagewebp($img, $tmp, $quality);
    imagedestroy($img);

    $sizeAfter = filesize($tmp);

    if ($sizeAfter < $sizeBefore) {
        rename($tmp, $path);
        $saved      = $sizeBefore - $sizeAfter;
        $totalSaved += $saved;
        $pct = round($saved / $sizeBefore * 100);
        echo "  -> " . round($sizeBefore / 1024) . "KB → " . round($sizeAfter / 1024) . "KB  ✓ {$pct}% saved" . PHP_EOL;
    } else {
        unlink($tmp);
        echo "  -> Skipped (optimized would be larger at quality {$quality})" . PHP_EOL;
    }
}

echo PHP_EOL . "=== Total saved: " . round($totalSaved / 1024) . " KB ===" . PHP_EOL;
