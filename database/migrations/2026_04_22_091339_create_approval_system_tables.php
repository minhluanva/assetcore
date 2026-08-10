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
        // 1. Approval Flows (The definition of a process)
        Schema::create('approval_flows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('model_type'); // e.g. 'App\Models\Handover'
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Approval Steps (The actual items in the sequence)
        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_flow_id')->constrained()->onDelete('cascade');
            $table->string('name'); // e.g. 'Manager Approval'
            $table->string('key'); // e.g. 'manager_sign', 'internal_control', 'recipient'
            $table->string('role')->nullable(); // Spatie Role Name
            $table->foreignId('user_id')->nullable()->constrained('users'); // Specific user
            $table->string('dynamic_role')->nullable(); // e.g. 'recipient', 'transferor'
            $table->integer('sort_order')->default(0);
            $table->boolean('require_signature')->default(false);
            $table->timestamps();
        });

        // 3. Approval Requests (Instance of a flow for a record)
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_flow_id')->constrained()->onDelete('cascade');
            $table->morphs('approvable'); // Link to Handover, AssetRequest, etc.
            $table->foreignId('current_step_id')->nullable()->constrained('approval_steps')->onDelete('set null');
            $table->string('status')->default('pending'); // pending, approved, rejected, cancelled
            $table->timestamps();
        });

        // 4. Approval Logs (History/Signatures)
        Schema::create('approval_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->onDelete('cascade');
            $table->foreignId('approval_step_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained();
            $table->string('action');
            $table->text('signature')->nullable();
            $table->text('comments')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_logs');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_steps');
        Schema::dropIfExists('approval_flows');
    }
};
