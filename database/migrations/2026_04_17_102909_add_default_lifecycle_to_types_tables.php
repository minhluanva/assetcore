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
        Schema::table('hardware_types', function (Blueprint $table) {
            $table->integer('default_lifecycle')->nullable()->after('hardware_type');
        });

        Schema::table('software_types', function (Blueprint $table) {
            $table->integer('default_lifecycle')->nullable()->after('software_type');
        });

        Schema::table('peripherals_types', function (Blueprint $table) {
            $table->integer('default_lifecycle')->nullable()->after('peripherals_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hardware_types', function (Blueprint $table) {
            $table->dropColumn('default_lifecycle');
        });

        Schema::table('software_types', function (Blueprint $table) {
            $table->dropColumn('default_lifecycle');
        });

        Schema::table('peripherals_types', function (Blueprint $table) {
            $table->dropColumn('default_lifecycle');
        });
    }
};
