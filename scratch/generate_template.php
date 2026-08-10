<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

if (!file_exists(public_path('templates'))) {
    mkdir(public_path('templates'), 0755, true);
}

\Maatwebsite\Excel\Facades\Excel::store(
    new \App\Exports\WifiAccessPointTemplateExport(),
    'templates/wifi_access_point_template.xlsx',
    'public'
);

echo "Template created at public/templates/wifi_access_point_template.xlsx\n";
