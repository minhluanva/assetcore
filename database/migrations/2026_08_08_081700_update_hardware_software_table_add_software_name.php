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
        Schema::table('hardware_software', function (Blueprint $table) {
            // Drop unique constraint on hardware_asset_id & software_asset_id if it exists
            $table->dropUnique(['hardware_asset_id', 'software_asset_id']);
            
            // Make software_asset_id nullable so custom software names can be saved without a Software asset record
            $table->unsignedBigInteger('software_asset_id')->nullable()->change();

            // Add direct software fields
            $table->string('software_name')->nullable()->after('software_asset_id');
            $table->string('version')->nullable()->after('software_name');
            $table->text('remarks')->nullable()->after('version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hardware_software', function (Blueprint $table) {
            $table->dropColumn(['software_name', 'version', 'remarks']);
            $table->unsignedBigInteger('software_asset_id')->nullable(false)->change();
            $table->unique(['hardware_asset_id', 'software_asset_id']);
        });
    }
};
