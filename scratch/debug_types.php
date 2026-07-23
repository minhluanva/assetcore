<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

foreach(\App\Models\PeripheralType::all() as $t) {
    echo $t->id . ': ' . var_export($t->getAttributes()['peripherals_type'], true) . ' | Translated: ' . $t->peripherals_type . PHP_EOL;
}
