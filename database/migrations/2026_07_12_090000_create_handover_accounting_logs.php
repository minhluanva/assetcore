<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_accounting_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('handover_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sent_to');
            $table->string('sent_cc')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->index();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['handover_id', 'status']);
        });

        Schema::table('mail_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('mail_settings', 'accounting_cc')) {
                $table->string('accounting_cc')->nullable()->after('mail_group');
            }

            if (! Schema::hasColumn('mail_settings', 'auto_send_types')) {
                $table->json('auto_send_types')->nullable()->after('auto_send_handovers_to_accounting');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            if (Schema::hasColumn('mail_settings', 'auto_send_types')) {
                $table->dropColumn('auto_send_types');
            }

            if (Schema::hasColumn('mail_settings', 'accounting_cc')) {
                $table->dropColumn('accounting_cc');
            }
        });

        Schema::dropIfExists('handover_accounting_logs');
    }
};
