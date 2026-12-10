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
        Schema::create('inventory_import_rows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('import_id')
                ->constrained('inventory_imports')
                ->cascadeOnDelete();
            $table->foreignUuid('organization_id')
                ->constrained('pharmacy_organizations')
                ->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->jsonb('raw_data');
            $table->jsonb('normalized_data')->nullable();
            $table->jsonb('match_candidates')->nullable();
            $table->foreignUuid('matched_medicine_id')
                ->nullable()
                ->constrained('medicines')
                ->restrictOnDelete();
            $table->foreignUuid('matched_product_id')
                ->nullable()
                ->constrained('medicine_products')
                ->restrictOnDelete();
            $table->string('match_status', 20)->default('unmatched');
            $table->string('action', 20)->default('skip');
            $table->string('error_code', 50)->nullable();
            $table->text('error_message')->nullable();
            $table->foreignUuid('inventory_item_id')
                ->nullable()
                ->constrained('inventory_items')
                ->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['import_id', 'row_number']);
            $table->index(['import_id', 'action']);
            $table->index(['import_id', 'match_status']);
            $table->index('organization_id');
        });

        DB::statement("ALTER TABLE inventory_import_rows ADD CONSTRAINT inventory_import_rows_match_status_check CHECK (match_status IN ('unmatched', 'suggested', 'confirmed'))");
        DB::statement("ALTER TABLE inventory_import_rows ADD CONSTRAINT inventory_import_rows_action_check CHECK (action IN ('create', 'update', 'skip', 'reject'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_import_rows');
    }
};
