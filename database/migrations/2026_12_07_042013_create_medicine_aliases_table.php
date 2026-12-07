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
        Schema::create('medicine_aliases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('medicine_id')->nullable();
            $table->uuid('product_id')->nullable();
            $table->string('alias', 200);
            $table->string('normalized_alias', 200);
            $table->string('status', 20)->default('pending')->index();
            $table->string('source', 20);
            $table->timestampsTz();

            $table->index('medicine_id');
            $table->index('product_id');
            $table->foreign('medicine_id')->references('id')->on('medicines')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('medicine_products')->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE medicine_aliases ADD CONSTRAINT medicine_aliases_status_check CHECK (status IN ('pending', 'approved', 'rejected'))");
        DB::statement("ALTER TABLE medicine_aliases ADD CONSTRAINT medicine_aliases_source_check CHECK (source IN ('admin', 'import', 'pharmacy'))");
        DB::statement('ALTER TABLE medicine_aliases ADD CONSTRAINT medicine_aliases_target_check CHECK ((medicine_id IS NOT NULL) <> (product_id IS NOT NULL))');
        DB::statement('CREATE INDEX medicine_aliases_normalized_alias_trgm ON medicine_aliases USING GIN (normalized_alias gin_trgm_ops)');
        DB::statement('CREATE UNIQUE INDEX medicine_aliases_medicine_alias_unique ON medicine_aliases (medicine_id, normalized_alias) WHERE medicine_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX medicine_aliases_product_alias_unique ON medicine_aliases (product_id, normalized_alias) WHERE product_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_aliases');
    }
};
