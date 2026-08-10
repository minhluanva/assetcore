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
        // Local database indices
        Schema::table('assets', function (Blueprint $table) {
            $table->index('asset_type');
            $table->index('asset_status');
            // Asset_Code is likely string, good for search
            if (Schema::hasColumn('assets', 'Asset_Code')) {
                $table->index('Asset_Code');
            }
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->index('assignment_status');
            $table->index('start_date');
            // employee_id and asset_id are foreignId, so they are already indexed
        });

        Schema::table('warehouse_inbound', function (Blueprint $table) {
            $table->index('warehouse_date');
            if (Schema::hasColumn('warehouse_inbound', 'receipt_number')) {
                $table->index('receipt_number');
            }
            if (Schema::hasColumn('warehouse_inbound', 'warehouse_month')) {
                $table->index('warehouse_month');
            }
        });

        Schema::table('warehouse_outbound', function (Blueprint $table) {
            $table->index('outbound_date');
            $table->index('status');
            if (Schema::hasColumn('warehouse_outbound', 'outbound_month')) {
                $table->index('outbound_month');
            }
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->index('material_code');
        });

        // Optimization for central_employeedb (if accessible)
        try {
            Schema::connection('central_employeedb')->table('employees', function (Blueprint $table) {
                $table->index('id_num');
                $table->index('first_name');
                $table->index('last_name');
                $table->index('active');
            });
        } catch (\Exception $e) {
            // Log or ignore if connection is read-only or inaccessible
            \Illuminate\Support\Facades\Log::warning("Could not add indices to central_employeedb: " . $e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex(['asset_type']);
            $table->dropIndex(['asset_status']);
            $table->dropIndex(['Asset_Code']);
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropIndex(['assignment_status']);
            $table->dropIndex(['start_date']);
        });

        Schema::table('warehouse_inbound', function (Blueprint $table) {
            $table->dropIndex(['warehouse_date']);
            $table->dropIndex(['receipt_number']);
            $table->dropIndex(['warehouse_month']);
        });

        Schema::table('warehouse_outbound', function (Blueprint $table) {
            $table->dropIndex(['outbound_date']);
            $table->dropIndex(['status']);
            $table->dropIndex(['outbound_month']);
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->dropIndex(['material_code']);
        });

        try {
            Schema::connection('central_employeedb')->table('employees', function (Blueprint $table) {
                $table->dropIndex(['id_num']);
                $table->dropIndex(['first_name']);
                $table->dropIndex(['last_name']);
                $table->dropIndex(['active']);
            });
        } catch (\Exception $e) {
            // Ignore
        }
    }
};
