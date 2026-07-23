<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restock_order_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restock_order_id')->constrained('restock_orders')->cascadeOnDelete();
            $table->foreignId('restock_batch_id')->nullable()->constrained('restock_batches')->nullOnDelete();
            $table->unsignedInteger('old_quantity');
            $table->unsignedInteger('new_quantity');
            $table->string('source', 32);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['restock_order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_order_adjustments');
    }
};
