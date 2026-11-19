<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->date('purchase_date')->nullable()->after('status');
            $table->integer('warranty_months')->nullable()->after('purchase_date');
            $table->decimal('purchase_cost', 15, 2)->nullable()->after('warranty_months');
            $table->string('vendor')->nullable()->after('purchase_cost');
            $table->string('po_number')->nullable()->after('vendor');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'purchase_date',
                'warranty_months',
                'purchase_cost',
                'vendor',
                'po_number',
            ]);
        });
    }
};
