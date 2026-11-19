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
            $table->string('bitlocker_status')->nullable()->after('remarks');
            $table->string('bitlocker_key_id')->nullable()->after('bitlocker_status');
            $table->text('bitlocker_recovery_key')->nullable()->after('bitlocker_key_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hardware', function (Blueprint $table) {
            $table->dropColumn(['bitlocker_status', 'bitlocker_key_id', 'bitlocker_recovery_key']);
        });
    }
};
