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
        Schema::table('mail_settings', function (Blueprint $table) {
            $table->string('mail_group')->nullable()->after('mail_from_name');
        });

        Schema::table('lifecycles', function (Blueprint $table) {
            $table->integer('lifecycle_duration')->default(8)->after('acquisition_date');
        });
    }

    public function down(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            $table->dropColumn('mail_group');
        });

        Schema::table('lifecycles', function (Blueprint $table) {
            $table->dropColumn('lifecycle_duration');
        });
    }
};
