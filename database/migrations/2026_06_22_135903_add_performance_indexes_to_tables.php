<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Thêm các chỉ mục (index) hiệu năng cho các cột thường xuyên được tìm kiếm/lọc.
     */
    public function up(): void
    {
        // Index cho bảng hardware - cột IS_Code dùng trong Global Search & Filter
        if (Schema::hasTable('hardware') && !$this->indexExists('hardware', 'hardware_is_code_index')) {
            Schema::table('hardware', function (Blueprint $table) {
                $table->index('IS_Code', 'hardware_is_code_index');
            });
        }

        // Index cho bảng peripherals - cột serial_number dùng trong tìm kiếm
        if (Schema::hasTable('peripherals') && !$this->indexExists('peripherals', 'peripherals_serial_number_index')) {
            Schema::table('peripherals', function (Blueprint $table) {
                $table->index('serial_number', 'peripherals_serial_number_index');
            });
        }

        // Index cho bảng users - cột manv (Mã nhân viên) dùng để tìm kiếm & lọc
        if (Schema::hasTable('users') && !$this->indexExists('users', 'users_manv_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('manv', 'users_manv_index');
            });
        }

        // Bonus: Index cho assets.asset_status - cột lọc phổ biến nhất
        if (Schema::hasTable('assets') && !$this->indexExists('assets', 'assets_asset_status_index')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->index('asset_status', 'assets_asset_status_index');
            });
        }

        // Bonus: Index cho assets.asset_type - dùng trong filter & chart
        if (Schema::hasTable('assets') && !$this->indexExists('assets', 'assets_asset_type_index')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->index('asset_type', 'assets_asset_type_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('hardware') && $this->indexExists('hardware', 'hardware_is_code_index')) {
            Schema::table('hardware', function (Blueprint $table) {
                $table->dropIndex('hardware_is_code_index');
            });
        }

        if (Schema::hasTable('peripherals') && $this->indexExists('peripherals', 'peripherals_serial_number_index')) {
            Schema::table('peripherals', function (Blueprint $table) {
                $table->dropIndex('peripherals_serial_number_index');
            });
        }

        if (Schema::hasTable('users') && $this->indexExists('users', 'users_manv_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('users_manv_index');
            });
        }

        if (Schema::hasTable('assets') && $this->indexExists('assets', 'assets_asset_status_index')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropIndex('assets_asset_status_index');
            });
        }

        if (Schema::hasTable('assets') && $this->indexExists('assets', 'assets_asset_type_index')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropIndex('assets_asset_type_index');
            });
        }
    }

    /**
     * Kiểm tra xem index đã tồn tại chưa bằng INFORMATION_SCHEMA (tương thích Laravel 11).
     */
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
