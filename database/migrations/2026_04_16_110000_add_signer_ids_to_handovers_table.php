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
            $table->foreignId('manager_id')->nullable()->after('admin_id')->constrained('users')->nullOnDelete();
            $table->foreignId('internal_control_id')->nullable()->after('manager_id')->constrained('users')->nullOnDelete();
            $table->foreignId('transferor_id')->nullable()->after('internal_control_id')->constrained('users')->nullOnDelete();
        });
    }
 
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('handovers', function (Blueprint $table) {
            $table->dropForeign(['manager_id']);
            $table->dropForeign(['internal_control_id']);
            $table->dropForeign(['transferor_id']);
            $table->dropColumn(['manager_id', 'internal_control_id', 'transferor_id']);
        });
    }
};
