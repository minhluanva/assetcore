<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('mail_settings', 'auto_send_handovers_to_accounting')) {
                $table->boolean('auto_send_handovers_to_accounting')->default(false)->after('mail_group');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            if (Schema::hasColumn('mail_settings', 'auto_send_handovers_to_accounting')) {
                $table->dropColumn('auto_send_handovers_to_accounting');
            }
        });
    }
};
