<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('network_infrastructure', function (Blueprint $table) {
            $table->string('channel')->nullable()->after('notes');
            $table->string('image')->nullable()->after('channel');
        });
    }

    public function down(): void
    {
        Schema::table('network_infrastructure', function (Blueprint $table) {
            $table->dropColumn(['channel', 'image']);
        });
    }
};
