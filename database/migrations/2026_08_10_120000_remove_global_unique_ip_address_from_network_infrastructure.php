<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $indexes = DB::select("SHOW INDEX FROM network_infrastructure");
        $indexNames = array_column($indexes, 'Key_name');

        if (in_array('network_infrastructure_ip_address_unique', $indexNames)) {
            DB::statement("ALTER TABLE network_infrastructure DROP INDEX network_infrastructure_ip_address_unique");
            DB::statement("ALTER TABLE network_infrastructure ADD INDEX network_infrastructure_ip_address_index (ip_address)");
        }

        if (in_array('network_infrastructure_mac_address_unique', $indexNames)) {
            DB::statement("ALTER TABLE network_infrastructure DROP INDEX network_infrastructure_mac_address_unique");
            DB::statement("ALTER TABLE network_infrastructure ADD INDEX network_infrastructure_mac_address_index (mac_address)");
        }
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE network_infrastructure DROP INDEX network_infrastructure_ip_address_index");
        DB::statement("ALTER TABLE network_infrastructure ADD UNIQUE network_infrastructure_ip_address_unique (ip_address)");
    }
};
