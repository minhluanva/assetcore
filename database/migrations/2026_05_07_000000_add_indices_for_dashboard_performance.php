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
        Schema::table('supply_requests', function (Blueprint $table) {
            if (Schema::hasColumn('supply_requests', 'status')) {
                $table->index('status');
            }
        });

        Schema::table('lifecycles', function (Blueprint $table) {
            if (Schema::hasColumn('lifecycles', 'retirement_date')) {
                $table->index('retirement_date');
            }
        });

        Schema::table('assignments', function (Blueprint $table) {
            if (Schema::hasColumn('assignments', 'end_date')) {
                $table->index('end_date');
            }
            if (Schema::hasColumn('assignments', 'employee_id')) {
                $table->index('employee_id');
            }
        });

        Schema::table('handovers', function (Blueprint $table) {
            if (Schema::hasColumn('handovers', 'user_signed_at')) {
                $table->index('user_signed_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('lifecycles', function (Blueprint $table) {
            $table->dropIndex(['retirement_date']);
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropIndex(['end_date']);
            $table->dropIndex(['employee_id']);
        });

        Schema::table('handovers', function (Blueprint $table) {
            $table->dropIndex(['user_signed_at']);
        });
    }
};
