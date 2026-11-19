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
        Schema::table('cost_codes', function (Blueprint $table) {
            if (!Schema::hasColumn('cost_codes', 'division_id')) {
                $table->foreignId('division_id')->nullable()->constrained('divisions')->onDelete('set null')->after('name');
            }
            
            if (Schema::hasColumn('cost_codes', 'project_id')) {
                // No foreign key constraint exists for project_id
                $table->dropColumn('project_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cost_codes', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->constrained('projects')->onDelete('set null')->after('name');
            $table->dropForeign(['division_id']);
            $table->dropColumn('division_id');
        });
    }
};
