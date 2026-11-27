<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $existingIndexes = collect(DB::select('SHOW INDEX FROM `hardware`'))
            ->pluck('Key_name')
            ->unique()
            ->all();

        Schema::table('hardware', function (Blueprint $table) use ($existingIndexes) {
            if (!in_array('hardware_hardware_type_index', $existingIndexes, true)) {
                $table->index('hardware_type', 'hardware_hardware_type_index');
            }
            if (!in_array('hardware_bitlocker_status_index', $existingIndexes, true)) {
                $table->index('bitlocker_status', 'hardware_bitlocker_status_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hardware', function (Blueprint $table) {
            $table->dropIndex('hardware_hardware_type_index');
            $table->dropIndex('hardware_bitlocker_status_index');
        });
    }
};
