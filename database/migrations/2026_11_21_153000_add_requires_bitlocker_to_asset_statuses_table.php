<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('asset_statuses', function (Blueprint $table) {
            if (!Schema::hasColumn('asset_statuses', 'requires_bitlocker')) {
                $table->boolean('requires_bitlocker')->default(true)->after('color_id');
            }
        });

        // Default: exclude Disposing from requiring BitLocker
        DB::table('asset_statuses')
            ->where('asset_status', 'like', '%Disposing%')
            ->update(['requires_bitlocker' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asset_statuses', function (Blueprint $table) {
            if (Schema::hasColumn('asset_statuses', 'requires_bitlocker')) {
                $table->dropColumn('requires_bitlocker');
            }
        });
    }
};
