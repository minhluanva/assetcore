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
        Schema::table('peripherals_types', function (Blueprint $table) {
            // nullable = chưa cấu hình → fallback về min_stock của từng material
            $table->unsignedInteger('suggestion_min_stock')->nullable()->after('default_lifecycle');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peripherals_types', function (Blueprint $table) {
            $table->dropColumn('suggestion_min_stock');
        });
    }
};
