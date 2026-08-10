<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Chuyển sang tính giá theo bình quân gia quyền: outbound cần material_id,
     * inbound_id nullable (xuất không gắn lô cụ thể).
     */
    public function up(): void
    {
        Schema::table('warehouse_outbound', function (Blueprint $table) {
            $table->unsignedBigInteger('material_id')->nullable()->after('inbound_id');
        });

        // Backfill material_id từ inbound (dữ liệu cũ FIFO)
        DB::statement('
            UPDATE warehouse_outbound wo
            INNER JOIN warehouse_inbound wi ON wo.inbound_id = wi.id
            SET wo.material_id = wi.material_id
            WHERE wo.inbound_id IS NOT NULL
        ');

        // Cho phép inbound_id null (xuất theo bình quân không gắn lô)
        DB::statement('ALTER TABLE warehouse_outbound MODIFY inbound_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        Schema::table('warehouse_outbound', function (Blueprint $table) {
            $table->dropColumn('material_id');
        });
        DB::statement('ALTER TABLE warehouse_outbound MODIFY inbound_id BIGINT UNSIGNED NOT NULL');
    }
};
