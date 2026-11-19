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
        Schema::table('handovers', function (Blueprint $table) {
            $table->string('manager_name')->nullable()->after('manager_signature');
            $table->string('internal_control_name')->nullable()->after('internal_control_signature');
            $table->string('transferor_name_snapshot')->nullable()->after('admin_signature');
            $table->string('recipient_name_snapshot')->nullable()->after('user_signature');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('handovers', function (Blueprint $table) {
            $table->dropColumn(['manager_name', 'internal_control_name', 'transferor_name_snapshot', 'recipient_name_snapshot']);
        });
    }
};
