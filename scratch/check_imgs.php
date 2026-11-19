<?php
foreach (glob(__DIR__ . '/../public/images/guide/*.png') as $f) {
    $s = getimagesize($f);
    echo basename($f) . ': ' . $s[0] . 'x' . $s[1] . " px\n";
}
