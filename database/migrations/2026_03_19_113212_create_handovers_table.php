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
        Schema::create('handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Nhân viên nhận/trả
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete(); // IT/Admin bàn giao
            $table->string('type')->default('Outbound'); // Outbound (Cấp phát), Inbound (Thu hồi)
            $table->text('condition_notes')->nullable(); // Tình trạng thiết bị lúc giao
            $table->timestamp('admin_signed_at')->nullable();
            $table->timestamp('user_signed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('handovers');
    }
};
