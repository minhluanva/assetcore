<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'default_signature_version')) {
                $table->unsignedInteger('default_signature_version')->nullable()->after('default_signature');
            }
        });

        Schema::table('handovers', function (Blueprint $table) {
            if (! Schema::hasColumn('handovers', 'user_signature_path')) {
                $table->string('user_signature_path')->nullable()->after('user_signature');
            }

            if (! Schema::hasColumn('handovers', 'admin_signature_path')) {
                $table->string('admin_signature_path')->nullable()->after('admin_signature');
            }

            if (! Schema::hasColumn('handovers', 'manager_signature_path')) {
                $table->string('manager_signature_path')->nullable()->after('manager_signature');
            }

            if (! Schema::hasColumn('handovers', 'internal_control_signature_path')) {
                $table->string('internal_control_signature_path')->nullable()->after('internal_control_signature');
            }
        });
    }

    public function down(): void
    {
        Schema::table('handovers', function (Blueprint $table) {
            $columns = [
                'user_signature_path',
                'admin_signature_path',
                'manager_signature_path',
                'internal_control_signature_path',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('handovers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'default_signature_version')) {
                $table->dropColumn('default_signature_version');
            }
        });
    }
};
