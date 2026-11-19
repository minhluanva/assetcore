<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Change category column to string to support printer, projector, etc.
        DB::statement("ALTER TABLE network_infrastructure MODIFY COLUMN category VARCHAR(50) NOT NULL DEFAULT 'wifi'");

        Schema::table('network_infrastructure', function (Blueprint $table) {
            if (!Schema::hasColumn('network_infrastructure', 'asset_code')) {
                $table->string('asset_code')->nullable()->after('name');
            }
            if (!Schema::hasColumn('network_infrastructure', 'connection')) {
                $table->string('connection')->nullable()->after('ip_address');
            }
            if (!Schema::hasColumn('network_infrastructure', 'owner')) {
                $table->string('owner')->default('company')->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('network_infrastructure', function (Blueprint $table) {
            $table->dropColumn(['asset_code', 'connection', 'owner']);
        });

        DB::statement("ALTER TABLE network_infrastructure MODIFY COLUMN category ENUM('wifi', 'camera') NOT NULL DEFAULT 'wifi'");
    }
};
