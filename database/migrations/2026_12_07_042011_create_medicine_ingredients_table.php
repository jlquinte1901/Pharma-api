<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_ingredients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('medicine_id')
                ->constrained('medicines')
                ->cascadeOnDelete();
            $table->string('ingredient_name', 200);
            $table->string('normalized_name', 200);
            $table->decimal('strength_value', 12, 4);
            $table->string('strength_unit', 32);
            $table->timestampsTz();

            $table->index('medicine_id');
            $table->unique(['medicine_id', 'normalized_name', 'strength_value', 'strength_unit'], 'medicine_ingredients_identity_unique');
        });

        DB::statement('ALTER TABLE medicine_ingredients ADD CONSTRAINT medicine_ingredients_strength_check CHECK (strength_value > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_ingredients');
    }
};
