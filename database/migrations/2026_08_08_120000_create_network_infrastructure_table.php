<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_infrastructure', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['wifi', 'camera'])->default('wifi');
            $table->string('name');
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('area')->nullable();
            $table->string('ap_type')->nullable();
            $table->enum('status', ['active', 'inactive', 'maintenance'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('ip_address');
            $table->unique('mac_address');
            $table->index('category');
            $table->index('area');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_infrastructure');
    }
};
