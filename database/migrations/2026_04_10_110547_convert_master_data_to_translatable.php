<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'asset_statuses' => ['asset_status'],
            'assignment_statuses' => ['assignment_status'],
            'brands' => ['name', 'description'],
            'divisions' => ['name'],
            'projects' => ['name'],
            'hardware_types' => ['hardware_type'],
            'software_types' => ['software_type'],
            'peripherals_types' => ['peripherals_type'],
            'product_models' => ['name'],
            'materials' => ['material_name', 'description'],
            'colors' => ['name'],
        ];

        // Drop unique constraints if they exist on specific columns
        if (Schema::hasTable('brands') && Schema::hasColumn('brands', 'name')) {
            try {
                Schema::table('brands', function (Blueprint $table) {
                    $table->dropUnique(['name']);
                });
            } catch (\Exception $e) {}
        }
        if (Schema::hasTable('colors') && Schema::hasColumn('colors', 'name')) {
            try {
                Schema::table('colors', function (Blueprint $table) {
                    $table->dropUnique(['name']);
                });
            } catch (\Exception $e) {}
        }

        foreach ($tables as $table => $columns) {
            if (Schema::hasTable($table)) {
                foreach ($columns as $column) {
                    if (Schema::hasColumn($table, $column)) {
                        // Rename the old column
                        $oldColumnName = $column . '_old_temp_' . time();
                        Schema::table($table, function (Blueprint $table) use ($column, $oldColumnName) {
                            $table->renameColumn($column, $oldColumnName);
                        });

                        // Add new JSON column
                        Schema::table($table, function (Blueprint $table) use ($column) {
                            $table->json($column)->nullable();
                        });

                        // Migrate data
                        $records = DB::table($table)->get();
                        foreach ($records as $record) {
                            $oldValue = $record->$oldColumnName;
                            if ($oldValue !== null) {
                                DB::table($table)
                                    ->where('id', $record->id)
                                    ->update([
                                        $column => json_encode(['en' => $oldValue])
                                    ]);
                            }
                        }

                        // Drop the old column
                        Schema::table($table, function (Blueprint $table) use ($oldColumnName) {
                            $table->dropColumn($oldColumnName);
                        });
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Not perfectly reversible if structured data was added, but we can revert to string.
        // For simplicity in this task, we'll just note that reversing might be destructive for non-EN translations.
    }
};
