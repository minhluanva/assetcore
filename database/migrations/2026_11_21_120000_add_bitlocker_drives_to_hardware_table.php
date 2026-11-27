<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('hardware', function (Blueprint $table) {
            if (!Schema::hasColumn('hardware', 'bitlocker_drives')) {
                $table->longText('bitlocker_drives')->nullable()->after('bitlocker_recovery_key');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hardware', function (Blueprint $table) {
            if (Schema::hasColumn('hardware', 'bitlocker_drives')) {
                $table->dropColumn('bitlocker_drives');
            }
        });
    }
};
