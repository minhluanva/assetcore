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
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('type')->default('support')->after('id');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete()->after('asset_id');
            $table->timestamp('resolved_at')->nullable()->after('status');
            $table->text('resolution_notes')->nullable()->after('resolved_at');
            $table->date('scheduled_date')->nullable()->after('resolution_notes');
            $table->date('completed_date')->nullable()->after('scheduled_date');
            $table->foreignId('linked_ticket_id')->nullable()->constrained('support_tickets')->nullOnDelete()->after('completed_date');
            $table->boolean('mail_sent')->default(false)->after('linked_ticket_id');

            $table->index('type');
            $table->index('assigned_to');
            $table->index('scheduled_date');
        });

        Schema::create('ticket_upgrade_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->string('component'); // ram, storage, cpu, gpu, os
            $table->string('current_value')->nullable();
            $table->string('requested_value');
            $table->string('approved_value')->nullable();
            $table->timestamps();

            $table->index('support_ticket_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_upgrade_details');

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropForeign(['linked_ticket_id']);
            $table->dropIndex(['type']);
            $table->dropIndex(['assigned_to']);
            $table->dropIndex(['scheduled_date']);
            $table->dropColumn([
                'type',
                'assigned_to',
                'resolved_at',
                'resolution_notes',
                'scheduled_date',
                'completed_date',
                'linked_ticket_id',
                'mail_sent',
            ]);
        });
    }
};
