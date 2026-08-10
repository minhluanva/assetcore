<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('devices', 'location_id')) {
            Schema::table('devices', function (Blueprint $table) {
                $table->foreignId('location_id')->nullable()->after('rack_id')->constrained('device_locations')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('devices', 'location_id')) {
            Schema::table('devices', function (Blueprint $table) {
                $table->dropForeign(['location_id']);
                $table->dropColumn('location_id');
            });
        }
    }
};
