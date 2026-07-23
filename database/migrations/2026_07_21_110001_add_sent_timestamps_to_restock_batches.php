<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restock_batches', function (Blueprint $table) {
            if (! Schema::hasColumn('restock_batches', 'sent_at')) {
                $table->timestamp('sent_at')->nullable()->after('reviewed_at');
            }

            if (! Schema::hasColumn('restock_batches', 'last_resent_at')) {
                $table->timestamp('last_resent_at')->nullable()->after('sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('restock_batches', function (Blueprint $table) {
            if (Schema::hasColumn('restock_batches', 'last_resent_at')) {
                $table->dropColumn('last_resent_at');
            }

            if (Schema::hasColumn('restock_batches', 'sent_at')) {
                $table->dropColumn('sent_at');
            }
        });
    }
};
