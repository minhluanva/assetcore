<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create pivot table
        Schema::create('division_material', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->unique(['material_id', 'division_id']);
        });

        // 2. Migrate existing division_id data to pivot table
        DB::table('materials')
            ->whereNotNull('division_id')
            ->get()
            ->each(function ($material) {
                DB::table('division_material')->insert([
                    'material_id' => $material->id,
                    'division_id' => $material->division_id,
                ]);
            });

        // 3. Drop the old column
        Schema::table('materials', function (Blueprint $table) {
            $table->dropForeign(['division_id']);
            $table->dropColumn('division_id');
        });
    }

    public function down(): void
    {
        // Restore old column
        Schema::table('materials', function (Blueprint $table) {
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
        });

        // Migrate pivot data back (just the first division per material)
        DB::table('division_material')
            ->get()
            ->groupBy('material_id')
            ->each(function ($rows, $materialId) {
                DB::table('materials')
                    ->where('id', $materialId)
                    ->update(['division_id' => $rows->first()->division_id]);
            });

        Schema::dropIfExists('division_material');
    }
};
