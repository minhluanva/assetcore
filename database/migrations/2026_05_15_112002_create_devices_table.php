<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rack_id')->nullable()->constrained('racks')->nullOnDelete();
            $table->string('device_name');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable()->unique();
            $table->string('u_position');
            $table->integer('u_size')->default(1);
            $table->string('management_ip')->nullable();
            $table->string('service_ip')->nullable();
            $table->integer('power_watts')->nullable();
            $table->enum('role', ['server', 'switch', 'router', 'ups', 'firewall', 'patch_panel', 'other'])->default('server');
            $table->enum('status', ['active', 'inactive', 'maintenance', 'decommissioned'])->default('active');
            $table->date('warranty_expiration')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['rack_id', 'u_position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
