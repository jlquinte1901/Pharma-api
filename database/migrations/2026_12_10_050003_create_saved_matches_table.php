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
        Schema::create('saved_matches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')
                ->constrained('pharmacy_organizations')
                ->cascadeOnDelete();
            $table->string('match_key', 255);
            $table->string('normalized_local_name', 255);
            $table->string('normalized_strength', 100)->nullable();
            $table->string('normalized_form', 50)->nullable();
            $table->foreignUuid('medicine_id')
                ->constrained('medicines')
                ->cascadeOnDelete();
            $table->foreignUuid('product_id')
                ->nullable()
                ->constrained('medicine_products')
                ->cascadeOnDelete();
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['organization_id', 'match_key']);
            $table->index(['organization_id', 'normalized_local_name']);
        });

        DB::statement('ALTER TABLE saved_matches ADD CONSTRAINT saved_matches_product_medicine_check CHECK (product_id IS NULL OR medicine_id IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_matches');
    }
};
