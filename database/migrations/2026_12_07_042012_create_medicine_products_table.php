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
        Schema::create('medicine_products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('medicine_id')
                ->constrained('medicines')
                ->cascadeOnDelete();
            $table->string('brand_name', 200);
            $table->string('normalized_brand_name', 200);
            $table->string('manufacturer', 200)->nullable();
            $table->unsignedInteger('pack_size')->nullable();
            $table->string('pack_unit', 32)->nullable();
            $table->string('barcode', 64)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestampsTz();

            $table->index('medicine_id');
        });

        DB::statement("ALTER TABLE medicine_products ADD CONSTRAINT medicine_products_status_check CHECK (status IN ('active', 'deprecated'))");
        DB::statement('CREATE INDEX medicine_products_normalized_brand_name_trgm ON medicine_products USING GIN (normalized_brand_name gin_trgm_ops)');
        DB::statement('CREATE UNIQUE INDEX medicine_products_barcode_unique ON medicine_products (barcode) WHERE barcode IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_products');
    }
};
