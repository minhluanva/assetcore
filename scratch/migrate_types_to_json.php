<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\PeripheralType;

$mappings = [
    'Cartridge' => ['en' => 'Cartridge', 'vi' => 'Hộp mực', 'ja' => 'カートリッジ'],
    'Ink' => ['en' => 'Ink', 'vi' => 'Mực in', 'ja' => 'インク'],
    'Mouse' => ['en' => 'Mouse', 'vi' => 'Chuột', 'ja' => 'マウス'],
    'RAM' => ['en' => 'RAM', 'vi' => 'RAM', 'ja' => 'RAM'],
    'Hard drive' => ['en' => 'Hard drive', 'vi' => 'Ổ cứng', 'ja' => 'ハードドライブ'],
    'RJ45 Connector' => ['en' => 'RJ45 Connector', 'vi' => 'Đầu bấm mạng RJ45', 'ja' => 'RJ45コネクタ'],
    'Other' => ['en' => 'Other', 'vi' => 'Khác', 'ja' => 'その他'],
    'Keyboard' => ['en' => 'Keyboard', 'vi' => 'Bàn phím', 'ja' => 'キーボード'],
    'Sata Cable' => ['en' => 'Sata Cable', 'vi' => 'Cáp Sata', 'ja' => 'Sataケーブル'],
];

foreach(PeripheralType::all() as $t) {
    $raw = $t->getAttributes()['peripherals_type'];
    
    // If it's already JSON, skip or update
    if (str_starts_with($raw, '{')) {
        continue;
    }
    
    if (isset($mappings[$raw])) {
        $t->setTranslations('peripherals_type', $mappings[$raw]);
        $t->save();
        echo "Updated $raw to JSON" . PHP_EOL;
    } else {
        // Fallback for unknown types
        $t->setTranslations('peripherals_type', ['en' => $raw, 'vi' => $raw, 'ja' => $raw]);
        $t->save();
        echo "Updated unknown type $raw to JSON" . PHP_EOL;
    }
}
