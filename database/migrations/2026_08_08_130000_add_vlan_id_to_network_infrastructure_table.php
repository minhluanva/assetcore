<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('network_infrastructure', function (Blueprint $table) {
            $table->string('vlan_id')->nullable()->after('ip_address');
            $table->index('vlan_id');
        });
    }

    public function down(): void
    {
        Schema::table('network_infrastructure', function (Blueprint $table) {
            $table->dropIndex(['vlan_id']);
            $table->dropColumn('vlan_id');
        });
    }
};
