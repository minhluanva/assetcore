<?php
$info = getimagesize('d:/laragon/www/assetcore/public/images/hardware-logo.webp');
print_r($info);
$gd = gd_info();
echo 'WebP support: ' . ($gd['WebP Support'] ? 'yes' : 'no') . PHP_EOL;
echo 'WebP Encode: ' . ($gd['WebP Support'] ? 'yes' : 'no') . PHP_EOL;
echo PHP_VERSION . PHP_EOL;
