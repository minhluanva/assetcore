<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('handovers', function (Blueprint $table) {
            $table->longText('manager_signature')->nullable()->after('admin_signature');
            $table->longText('internal_control_signature')->nullable()->after('manager_signature');
            $table->timestamp('manager_signed_at')->nullable()->after('manager_signature');
            $table->timestamp('internal_control_signed_at')->nullable()->after('internal_control_signature');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->longText('default_signature')->nullable()->after('department');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('handovers', function (Blueprint $table) {
            $table->dropColumn([
                'manager_signature',
                'internal_control_signature',
                'manager_signed_at',
                'internal_control_signed_at'
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('default_signature');
        });
    }
};
