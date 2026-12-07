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
        Schema::create('public_listings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->uuid('branch_id');
            $table->foreignUuid('inventory_item_id')
                ->unique()
                ->constrained('inventory_items')
                ->cascadeOnDelete();
            $table->foreignUuid('medicine_id')
                ->constrained('medicines')
                ->restrictOnDelete();
            $table->foreignUuid('product_id')
                ->nullable()
                ->constrained('medicine_products')
                ->restrictOnDelete();
            $table->string('availability', 20)->index();
            $table->decimal('price', 12, 2)->nullable();
            $table->timestampTz('last_stock_confirmed_at')->nullable();
            $table->timestampTz('published_at');
            $table->timestampsTz();

            $table->index(['branch_id', 'medicine_id']);
            $table->index(['medicine_id', 'availability']);

            $table->foreign(['branch_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('pharmacy_branches')
                ->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE public_listings ADD CONSTRAINT public_listings_availability_check CHECK (availability IN ('in_stock', 'low', 'out_of_stock'))");
        DB::statement('ALTER TABLE public_listings ADD CONSTRAINT public_listings_price_check CHECK (price IS NULL OR price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('public_listings');
    }
};
