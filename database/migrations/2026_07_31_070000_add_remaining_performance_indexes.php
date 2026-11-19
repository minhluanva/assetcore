<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add remaining performance indexes identified during profiling.
     */
    public function up(): void
    {
        // lifecycles.retirement_date — AdminOverviewWidget EOL count + lifecycle status filters
        if (Schema::hasTable('lifecycles') && !$this->indexExists('lifecycles', 'lifecycles_retirement_date_index')) {
            Schema::table('lifecycles', function (Blueprint $table) {
                $table->index('retirement_date', 'lifecycles_retirement_date_index');
            });
        }

        // lifecycles (asset_id, retirement_date) — composite for lifecycle status JOINs
        if (Schema::hasTable('lifecycles') && !$this->indexExists('lifecycles', 'lifecycles_asset_id_retirement_composite')) {
            Schema::table('lifecycles', function (Blueprint $table) {
                $table->index(['asset_id', 'retirement_date'], 'lifecycles_asset_id_retirement_composite');
            });
        }

        // supply_requests.status — Dashboard widget pending count
        if (Schema::hasTable('supply_requests') && !$this->indexExists('supply_requests', 'supply_requests_status_index')) {
            Schema::table('supply_requests', function (Blueprint $table) {
                $table->index('status', 'supply_requests_status_index');
            });
        }

        // warehouse_outbound.status — active() scope used everywhere
        if (Schema::hasTable('warehouse_outbound') && !$this->indexExists('warehouse_outbound', 'warehouse_outbound_status_index')) {
            Schema::table('warehouse_outbound', function (Blueprint $table) {
                $table->index('status', 'warehouse_outbound_status_index');
            });
        }

        // warehouse_outbound (peripheral_type_id, material_id) — inventory summary queries
        if (Schema::hasTable('warehouse_outbound') && !$this->indexExists('warehouse_outbound', 'wo_peripheral_type_material_composite')) {
            Schema::table('warehouse_outbound', function (Blueprint $table) {
                $table->index(['peripheral_type_id', 'material_id'], 'wo_peripheral_type_material_composite');
            });
        }

        // warehouse_inbound (peripheral_type_id, material_id) — inventory summary queries
        if (Schema::hasTable('warehouse_inbound') && !$this->indexExists('warehouse_inbound', 'wi_peripheral_type_material_composite')) {
            Schema::table('warehouse_inbound', function (Blueprint $table) {
                $table->index(['peripheral_type_id', 'material_id'], 'wi_peripheral_type_material_composite');
            });
        }

        // handovers composite for fullySigned() scope
        if (Schema::hasTable('handovers') && !$this->indexExists('handovers', 'handovers_fully_signed_composite')) {
            Schema::table('handovers', function (Blueprint $table) {
                $table->index(
                    ['user_signed_at', 'admin_signed_at', 'manager_signed_at', 'internal_control_signed_at'],
                    'handovers_fully_signed_composite'
                );
            });
        }

        // assignment_handover pivot table
        if (Schema::hasTable('assignment_handover') && !$this->indexExists('assignment_handover', 'ah_handover_assignment_index')) {
            Schema::table('assignment_handover', function (Blueprint $table) {
                $table->index(['handover_id', 'assignment_id'], 'ah_handover_assignment_index');
            });
        }

        // assignments.employee_id — used in many relationship lookups
        if (Schema::hasTable('assignments') && !$this->indexExists('assignments', 'assignments_employee_id_index')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->index('employee_id', 'assignments_employee_id_index');
            });
        }

        // warehouse_outbound.outbound_date — month/year filtering
        if (Schema::hasTable('warehouse_outbound') && !$this->indexExists('warehouse_outbound', 'warehouse_outbound_outbound_date_index')) {
            Schema::table('warehouse_outbound', function (Blueprint $table) {
                $table->index('outbound_date', 'warehouse_outbound_outbound_date_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $indexes = [
            'lifecycles' => ['lifecycles_retirement_date_index', 'lifecycles_asset_id_retirement_composite'],
            'supply_requests' => ['supply_requests_status_index'],
            'warehouse_outbound' => ['warehouse_outbound_status_index', 'wo_peripheral_type_material_composite', 'warehouse_outbound_outbound_date_index'],
            'warehouse_inbound' => ['wi_peripheral_type_material_composite'],
            'handovers' => ['handovers_fully_signed_composite'],
            'assignment_handover' => ['ah_handover_assignment_index'],
            'assignments' => ['assignments_employee_id_index'],
        ];

        foreach ($indexes as $table => $indexNames) {
            if (Schema::hasTable($table)) {
                foreach ($indexNames as $indexName) {
                    if ($this->indexExists($table, $indexName)) {
                        Schema::table($table, function (Blueprint $table) use ($indexName) {
                            $table->dropIndex($indexName);
                        });
                    }
                }
            }
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $database = config('database.connections.mysql.database');
        $result = DB::select("
            SELECT COUNT(*) as cnt
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE table_schema = ?
              AND table_name = ?
              AND index_name = ?
        ", [$database, $table, $indexName]);

        return $result[0]->cnt > 0;
    }
};
