<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Expand device_locations.type to support 'factory' cleanly
        DB::statement("ALTER TABLE device_locations MODIFY COLUMN type VARCHAR(50) NOT NULL DEFAULT 'factory'");
        DB::table('device_locations')
            ->where(function ($q) {
                $q->where('name', 'like', 'Factory%')
                  ->orWhere('name', 'like', 'Xưởng%');
            })
            ->update(['type' => 'factory']);

        // 2. Categorize hardware_types into computer / monitor / tool / component
        if (!Schema::hasColumn('hardware_types', 'category')) {
            Schema::table('hardware_types', function (Blueprint $table) {
                $table->string('category', 30)->default('computer')->after('hardware_type');
                $table->index('category', 'idx_hardware_types_category');
            });
        }

        // Backfill categories accurately for existing hardware_types
        $existingTypes = DB::table('hardware_types')->get(['id', 'hardware_type']);
        foreach ($existingTypes as $row) {
            $rawName = strtolower(trim((string) $row->hardware_type));
            // Handle JSON-wrapped strings if any exist
            $decoded = json_decode((string) $row->hardware_type, true);
            if (is_array($decoded)) {
                $rawName = strtolower(trim((string) ($decoded['en'] ?? reset($decoded) ?? $rawName)));
            }

            $category = 'computer';
            if ((int) $row->id === 8 || str_contains($rawName, 'monitor') || str_contains($rawName, 'màn hình')) {
                $category = 'monitor';
            } elseif (in_array((int) $row->id, [4, 5, 6, 7], true) || in_array($rawName, ['mouse', 'keyboard', 'ram', 'gpu'], true)) {
                $category = 'component';
            }

            DB::table('hardware_types')->where('id', $row->id)->update(['category' => $category]);
        }

        // Seed starter Tools & Equipment (CCDC) sub-types if none exist
        $hasToolTypes = DB::table('hardware_types')->where('category', 'tool')->exists();
        if (!$hasToolTypes) {
            $now = now();
            $starterTools = [
                'Barcode Scanner',
                'Label Printer',
                'UPS',
                'Walkie-Talkie',
                'Handheld Terminal (PDA)',
                'Other Tool',
            ];
            foreach ($starterTools as $name) {
                DB::table('hardware_types')->insert([
                    'hardware_type' => $name,
                    'category' => 'tool',
                    'default_lifecycle' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 3. Add factory_id, department, area to assets
        Schema::table('assets', function (Blueprint $table) {
            if (!Schema::hasColumn('assets', 'factory_id')) {
                $table->foreignId('factory_id')
                    ->nullable()
                    ->after('cost_code')
                    ->constrained('device_locations')
                    ->nullOnDelete();
                $table->index('factory_id', 'idx_assets_factory_id');
            }
            if (!Schema::hasColumn('assets', 'department')) {
                $table->string('department', 100)->nullable()->after('factory_id');
                $table->index('department', 'idx_assets_department');
            }
            if (!Schema::hasColumn('assets', 'area')) {
                $table->string('area', 150)->nullable()->after('department');
            }
        });

        // 4. Support department / location assignment on assignments (for Monitor & CCDC)
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'assigned_department')) {
                $table->string('assigned_department', 100)->nullable()->after('employee_id');
                $table->index('assigned_department', 'idx_assignments_department');
            }
            if (!Schema::hasColumn('assignments', 'assigned_location')) {
                $table->string('assigned_location', 255)->nullable()->after('assigned_department');
            }
        });

        // 5. Add factory_id to users
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'factory_id')) {
                $table->foreignId('factory_id')
                    ->nullable()
                    ->after('department')
                    ->constrained('device_locations')
                    ->nullOnDelete();
                $table->index('factory_id', 'idx_users_factory_id');
            }
        });

        // 6. Add location_id (Factory/Site) to network_infrastructure (WiFi, Camera, Printer, Projector)
        Schema::table('network_infrastructure', function (Blueprint $table) {
            if (!Schema::hasColumn('network_infrastructure', 'location_id')) {
                $table->foreignId('location_id')
                    ->nullable()
                    ->after('category')
                    ->constrained('device_locations')
                    ->nullOnDelete();
                $table->index('location_id', 'idx_network_infra_location_id');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('network_infrastructure', 'location_id')) {
            Schema::table('network_infrastructure', function (Blueprint $table) {
                $table->dropForeign(['location_id']);
                $table->dropIndex('idx_network_infra_location_id');
                $table->dropColumn('location_id');
            });
        }

        if (Schema::hasColumn('users', 'factory_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['factory_id']);
                $table->dropIndex('idx_users_factory_id');
                $table->dropColumn('factory_id');
            });
        }

        Schema::table('assignments', function (Blueprint $table) {
            if (Schema::hasColumn('assignments', 'assigned_location')) {
                $table->dropColumn('assigned_location');
            }
            if (Schema::hasColumn('assignments', 'assigned_department')) {
                $table->dropIndex('idx_assignments_department');
                $table->dropColumn('assigned_department');
            }
        });

        Schema::table('assets', function (Blueprint $table) {
            if (Schema::hasColumn('assets', 'area')) {
                $table->dropColumn('area');
            }
            if (Schema::hasColumn('assets', 'department')) {
                $table->dropIndex('idx_assets_department');
                $table->dropColumn('department');
            }
            if (Schema::hasColumn('assets', 'factory_id')) {
                $table->dropForeign(['factory_id']);
                $table->dropIndex('idx_assets_factory_id');
                $table->dropColumn('factory_id');
            }
        });

        if (Schema::hasColumn('hardware_types', 'category')) {
            DB::table('hardware_types')->where('category', 'tool')->delete();
            Schema::table('hardware_types', function (Blueprint $table) {
                $table->dropIndex('idx_hardware_types_category');
                $table->dropColumn('category');
            });
        }
    }
};
