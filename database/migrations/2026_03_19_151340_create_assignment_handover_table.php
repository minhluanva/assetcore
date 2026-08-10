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
        // 1. Tạo bảng Pivot N-N
        Schema::create('assignment_handover', function (Blueprint $table) {
            $table->id();
            $table->foreignId('handover_id')->constrained('handovers')->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->timestamps();
        });

        // 2. Xóa cột assignment_id cũ khỏi handovers
        Schema::table('handovers', function (Blueprint $table) {
            $table->dropForeign(['assignment_id']);
            $table->dropColumn('assignment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('handovers', function (Blueprint $table) {
            $table->foreignId('assignment_id')->nullable()->constrained('assignments')->cascadeOnDelete();
        });

        Schema::dropIfExists('assignment_handover');
    }
};
