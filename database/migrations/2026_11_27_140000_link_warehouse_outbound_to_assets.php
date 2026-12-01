<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peripherals_types', function (Blueprint $table) {
            if (!Schema::hasColumn('peripherals_types', 'asset_category')) {
                $table->string('asset_category', 30)->nullable()->after('default_lifecycle');
                $table->index('asset_category', 'idx_peripherals_types_asset_cat');
            }
            if (!Schema::hasColumn('peripherals_types', 'default_hardware_type_id')) {
                $table->foreignId('default_hardware_type_id')
                    ->nullable()
                    ->after('asset_category')
                    ->constrained('hardware_types')
                    ->nullOnDelete();
            }
        });

        Schema::table('assets', function (Blueprint $table) {
            if (!Schema::hasColumn('assets', 'warehouse_outbound_id')) {
                $table->foreignId('warehouse_outbound_id')
                    ->nullable()
                    ->after('factory_id')
                    ->constrained('warehouse_outbound')
                    ->nullOnDelete();
                $table->index('warehouse_outbound_id', 'idx_assets_warehouse_outbound_id');
            }
        });

        // Auto-seed sensible mappings from existing peripherals_types -> hardware_types
        $hwByName = DB::table('hardware_types')
            ->get(['id', 'hardware_type', 'category'])
            ->mapWithKeys(fn ($row) => [strtolower(trim((string) $row->hardware_type)) => $row]);

        $findHwId = function (array $candidates) use ($hwByName): ?int {
            foreach ($candidates as $cand) {
                $key = strtolower($cand);
                if (isset($hwByName[$key])) {
                    return (int) $hwByName[$key]->id;
                }
            }
            return null;
        };

        $mappingRules = [
            'cpu' => ['computer', $findHwId(['Desktop', 'Laptop'])],
            'desktop' => ['computer', $findHwId(['Desktop'])],
            'laptop' => ['computer', $findHwId(['Laptop'])],
            'pc' => ['computer', $findHwId(['Desktop', 'Laptop'])],
            'monitor' => ['monitor', $findHwId(['Monitor'])],
            'màn hình' => ['monitor', $findHwId(['Monitor'])],
            'barcode' => ['tool', $findHwId(['Barcode Scanner', 'Other Tool'])],
            'scanner' => ['tool', $findHwId(['Barcode Scanner', 'Other Tool'])],
            'printer' => ['tool', $findHwId(['Label Printer', 'Other Tool'])],
            'ups' => ['tool', $findHwId(['UPS', 'Other Tool'])],
            'walkie-talkie' => ['tool', $findHwId(['Walkie-Talkie', 'Other Tool'])],
            'pda' => ['tool', $findHwId(['Handheld Terminal (PDA)', 'Other Tool'])],
        ];

        $types = DB::table('peripherals_types')->get(['id', 'peripherals_type']);
        foreach ($types as $pt) {
            $raw = (string) $pt->peripherals_type;
            $decoded = json_decode($raw, true);
            $name = is_array($decoded)
                ? strtolower(trim((string) ($decoded['en'] ?? reset($decoded) ?? $raw)))
                : strtolower(trim($raw));

            if (isset($mappingRules[$name])) {
                [$cat, $hwId] = $mappingRules[$name];
                DB::table('peripherals_types')
                    ->where('id', $pt->id)
                    ->update([
                        'asset_category' => $cat,
                        'default_hardware_type_id' => $hwId,
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('assets', 'warehouse_outbound_id')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropForeign(['warehouse_outbound_id']);
                $table->dropIndex('idx_assets_warehouse_outbound_id');
                $table->dropColumn('warehouse_outbound_id');
            });
        }

        if (Schema::hasColumn('peripherals_types', 'default_hardware_type_id') || Schema::hasColumn('peripherals_types', 'asset_category')) {
            Schema::table('peripherals_types', function (Blueprint $table) {
                if (Schema::hasColumn('peripherals_types', 'default_hardware_type_id')) {
                    $table->dropForeign(['default_hardware_type_id']);
                    $table->dropColumn('default_hardware_type_id');
                }
                if (Schema::hasColumn('peripherals_types', 'asset_category')) {
                    $table->dropIndex('idx_peripherals_types_asset_cat');
                    $table->dropColumn('asset_category');
                }
            });
        }
    }
};
