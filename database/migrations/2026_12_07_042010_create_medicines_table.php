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
        Schema::create('medicines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('generic_name', 200);
            $table->string('normalized_name', 200);
            $table->string('dosage_form', 50);
            $table->string('fingerprint', 64)->unique();
            $table->string('status', 20)->default('active')->index();
            $table->boolean('is_prescription_only')->nullable();
            $table->timestampsTz();

            $table->index('normalized_name');
        });

        DB::statement("ALTER TABLE medicines ADD CONSTRAINT medicines_status_check CHECK (status IN ('active', 'deprecated'))");
        DB::statement('CREATE INDEX medicines_normalized_name_trgm ON medicines USING GIN (normalized_name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
