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
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')
                ->constrained('pharmacy_organizations')
                ->cascadeOnDelete();
            $table->uuid('branch_id');
            $table->string('local_name', 200);
            $table->string('sku', 64)->nullable();
            $table->foreignUuid('medicine_id')
                ->nullable()
                ->constrained('medicines')
                ->restrictOnDelete();
            $table->foreignUuid('product_id')
                ->nullable()
                ->constrained('medicine_products')
                ->restrictOnDelete();
            $table->string('match_status', 20)->default('unmatched')->index();
            $table->integer('quantity')->default(0);
            $table->string('unit', 32);
            $table->decimal('price', 12, 2)->nullable();
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->string('availability_mode', 20)->default('quantity');
            $table->string('manual_status', 20)->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestampTz('last_stock_confirmed_at')->nullable()->index();
            $table->timestampTz('not_in_latest_snapshot_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['branch_id', 'match_status']);
            $table->index(['branch_id', 'is_published']);
            $table->index(['organization_id', 'branch_id']);

            $table->foreign(['branch_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('pharmacy_branches')
                ->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_quantity_check CHECK (quantity >= 0)');
        DB::statement('ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_price_check CHECK (price IS NULL OR price >= 0)');
        DB::statement('ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_threshold_check CHECK (low_stock_threshold IS NULL OR low_stock_threshold >= 0)');
        DB::statement("ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_match_status_check CHECK (match_status IN ('unmatched', 'suggested', 'confirmed'))");
        DB::statement("ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_availability_mode_check CHECK (availability_mode IN ('quantity', 'status_only'))");
        DB::statement("ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_manual_status_check CHECK (manual_status IS NULL OR manual_status IN ('in_stock', 'low', 'out_of_stock'))");
        DB::statement("ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_status_mode_check CHECK (availability_mode <> 'status_only' OR manual_status IS NOT NULL)");
        DB::statement('ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_product_medicine_check CHECK (product_id IS NULL OR medicine_id IS NOT NULL)');
        DB::statement('CREATE UNIQUE INDEX inventory_items_branch_sku_unique ON inventory_items (branch_id, sku) WHERE sku IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX inventory_items_branch_product_unique ON inventory_items (branch_id, product_id) WHERE product_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
