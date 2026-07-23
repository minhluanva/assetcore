<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Thêm các index còn thiếu sau khi verify tên cột từ DB thực tế.
     * - Composite index assignments(asset_id, end_date): tối ưu query whereNull('end_date') + asset lookup
     * - hardware(warranty_expiration): tối ưu ExpiringWarrantyWidget
     * - warehouse_inbound(warehouse_date): tối ưu filter theo tháng/năm
     */
    public function up(): void
    {
        // Composite index: asset_id + end_date – khớp pattern query phổ biến nhất:
        // WHERE asset_id = ? AND end_date IS NULL
        // hoặc WHERE asset_id = ? AND (end_date IS NULL OR end_date >= ?)
        if (Schema::hasTable('assignments') && !$this->indexExists('assignments', 'assignments_asset_id_end_date_composite')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->index(['asset_id', 'end_date'], 'assignments_asset_id_end_date_composite');
            });
        }

        // Index warranty_expiration – tối ưu ExpiringWarrantyWidget (whereNotNull + range query)
        if (Schema::hasTable('hardware') && !$this->indexExists('hardware', 'hardware_warranty_expiration_index')) {
            Schema::table('hardware', function (Blueprint $table) {
                $table->index('warranty_expiration', 'hardware_warranty_expiration_index');
            });
        }

        // Index warehouse_date – tối ưu filter whereYear/whereMonth trong generateReceiptNumber
        // Bảng tên 'warehouse_inbound' (không có 's')
        if (Schema::hasTable('warehouse_inbound') && !$this->indexExists('warehouse_inbound', 'warehouse_inbound_warehouse_date_index')) {
            Schema::table('warehouse_inbound', function (Blueprint $table) {
                $table->index('warehouse_date', 'warehouse_inbound_warehouse_date_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('assignments') && $this->indexExists('assignments', 'assignments_asset_id_end_date_composite')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->dropIndex('assignments_asset_id_end_date_composite');
            });
        }

        if (Schema::hasTable('hardware') && $this->indexExists('hardware', 'hardware_warranty_expiration_index')) {
            Schema::table('hardware', function (Blueprint $table) {
                $table->dropIndex('hardware_warranty_expiration_index');
            });
        }

        if (Schema::hasTable('warehouse_inbound') && $this->indexExists('warehouse_inbound', 'warehouse_inbound_warehouse_date_index')) {
            Schema::table('warehouse_inbound', function (Blueprint $table) {
                $table->dropIndex('warehouse_inbound_warehouse_date_index');
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $database = config('database.connections.mysql.database');
        $result = DB::select("
            SELECT COUNT(*) as cnt
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE table_schema = ?
              AND table_name = ?
              AND index_name = ?
        ", [$database, $table, $indexName]);

        return $result[0]->cnt > 0;
    }
};
