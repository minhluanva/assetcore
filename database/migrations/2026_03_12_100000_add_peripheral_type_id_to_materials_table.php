<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Link material to peripheral type so we can filter materials by type (e.g. SSD = drive, ink = cartridge).
     */
    public function up(): void
    {
        if (!Schema::hasColumn('materials', 'peripheral_type_id')) {
            Schema::table('materials', function (Blueprint $table) {
                $table->unsignedBigInteger('peripheral_type_id')->nullable()->after('id');
            });
        }

        // Check if foreign key exists is harder via Schema, 
        // but we can try-catch or just check if it already has the column and skip if it was already there.
        // Usually, if the column was added outside of this migration, the FK might be missing or added too.
        try {
            Schema::table('materials', function (Blueprint $table) {
                $table->foreign('peripheral_type_id')->references('id')->on('peripherals_types')->nullOnDelete();
            });
        } catch (\Exception $e) {
            // Foreign key might already exist
        }

        // Backfill: set material.peripheral_type_id from most common type in warehouse_inbound for that material
        $rows = DB::table('warehouse_inbound')
            ->select('material_id', 'peripheral_type_id', DB::raw('COUNT(*) as c'))
            ->whereNotNull('material_id')
            ->groupBy('material_id', 'peripheral_type_id')
            ->get();
        $best = [];
        foreach ($rows as $r) {
            $mid = $r->material_id;
            if (!isset($best[$mid]) || $r->c > $best[$mid]['c']) {
                $best[$mid] = ['peripheral_type_id' => $r->peripheral_type_id, 'c' => $r->c];
            }
        }
        foreach ($best as $materialId => $data) {
            DB::table('materials')->where('id', $materialId)->update(['peripheral_type_id' => $data['peripheral_type_id']]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->dropForeign(['peripheral_type_id']);
        });
        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn('peripheral_type_id');
        });
    }
};
