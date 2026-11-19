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
        Schema::table('assignments', function (Blueprint $table) {
            // Drop the existing foreign key
            // Note: In MySQL, the constraint name might be assignments_asset_id_foreign
            $table->dropForeign(['asset_id']);
            
            // Re-add with cascade delete
            $table->foreign('asset_id')
                ->references('id')
                ->on('assets')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropForeign(['asset_id']);
            $table->foreign('asset_id')
                ->references('id')
                ->on('assets');
        });
    }
};
