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
            'license_types' => ['license_type'],
            'vendors' => ['name', 'remarks'],
        ];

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
    }
};
