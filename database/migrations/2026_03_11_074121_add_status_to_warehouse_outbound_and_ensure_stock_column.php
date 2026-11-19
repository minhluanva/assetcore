<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * - warehouse_outbound.status: active = còn hiệu lực, canceled = đã hủy (không tính vào tồn).
     * - peripherals_types.quantity_in_stock: tồn hiện tại (cập nhật khi nhập/xuất/hủy).
     */
    public function up(): void
    {
        if (!Schema::hasColumn('warehouse_outbound', 'status')) {
            Schema::table('warehouse_outbound', function (Blueprint $table) {
                $table->string('status', 20)->default('active')->after('notes');
            });
            DB::statement("UPDATE warehouse_outbound SET status = 'active' WHERE status IS NULL");
        }

        if (!Schema::hasColumn('peripherals_types', 'quantity_in_stock')) {
            Schema::table('peripherals_types', function (Blueprint $table) {
                $table->unsignedInteger('quantity_in_stock')->default(0)->after('peripherals_type');
            });
        }

        // Sync tồn lần đầu: quantity_in_stock = tổng nhập - tổng xuất (chỉ phiếu active)
        $types = DB::table('peripherals_types')->pluck('id');
        foreach ($types as $pid) {
            $in = DB::table('warehouse_inbound')->where('peripheral_type_id', $pid)->sum('quantity');
            $out = DB::table('warehouse_outbound')
                ->where('peripheral_type_id', $pid)
                ->where('status', 'active')
                ->sum('quantity');
            DB::table('peripherals_types')->where('id', $pid)->update([
                'quantity_in_stock' => $in - $out,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('warehouse_outbound', 'status')) {
            Schema::table('warehouse_outbound', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasColumn('peripherals_types', 'quantity_in_stock')) {
            Schema::table('peripherals_types', function (Blueprint $table) {
                $table->dropColumn('quantity_in_stock');
            });
        }
    }
};
