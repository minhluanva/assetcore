<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('warehouse_outbound', 'warehouse_outbound')) {
            Schema::table('warehouse_outbound', function (Blueprint $table) {
                $table->string('warehouse_outbound', 50)->nullable()->after('material_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('warehouse_outbound', 'warehouse_outbound')) {
            Schema::table('warehouse_outbound', function (Blueprint $table) {
                $table->dropColumn('warehouse_outbound');
            });
        }
    }
};

