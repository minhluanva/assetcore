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
            $table->string('cpu')->nullable()->after('specifications');
            $table->string('ram')->nullable()->after('cpu');
            $table->string('storage_type')->nullable()->after('ram');
            $table->string('storage_capacity')->nullable()->after('storage_type');
            $table->string('gpu')->nullable()->after('storage_capacity');
            $table->string('os')->nullable()->after('gpu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hardware', function (Blueprint $table) {
            $table->dropColumn(['cpu', 'ram', 'storage_type', 'storage_capacity', 'gpu', 'os']);
        });
    }
};
