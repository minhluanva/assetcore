<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('restock_orders', 'vendor_email_sent_at')) {
                $table->timestamp('vendor_email_sent_at')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('restock_orders', 'vendor_email_sent_to')) {
                $table->string('vendor_email_sent_to')->nullable()->after('vendor_email_sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            if (Schema::hasColumn('restock_orders', 'vendor_email_sent_to')) {
                $table->dropColumn('vendor_email_sent_to');
            }
            if (Schema::hasColumn('restock_orders', 'vendor_email_sent_at')) {
                $table->dropColumn('vendor_email_sent_at');
            }
        });
    }
};
