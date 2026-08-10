<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Seed some default data
        DB::table('device_types')->insert([
            ['name' => 'Server', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Switch', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Router', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'UPS', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Firewall', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('device_types');
    }
};
