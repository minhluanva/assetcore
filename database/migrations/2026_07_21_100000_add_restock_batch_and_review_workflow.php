<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restock_batches', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->timestamp('token_expires_at');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_email');
            $table->json('cc_emails')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('pending_review')->index();
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('restock_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('restock_orders', 'restock_batch_id')) {
                $table->foreignId('restock_batch_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('restock_batches')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('restock_orders', 'original_quantity_ordered')) {
                $table->unsignedInteger('original_quantity_ordered')
                    ->nullable()
                    ->after('quantity_ordered');
            }
        });
    }

    public function down(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            if (Schema::hasColumn('restock_orders', 'restock_batch_id')) {
                $table->dropConstrainedForeignId('restock_batch_id');
            }

            if (Schema::hasColumn('restock_orders', 'original_quantity_ordered')) {
                $table->dropColumn('original_quantity_ordered');
            }
        });

        Schema::dropIfExists('restock_batches');
    }
};
