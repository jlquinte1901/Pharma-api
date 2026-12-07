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
        Schema::create('catalog_suggestions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')
                ->constrained('pharmacy_organizations')
                ->cascadeOnDelete();
            $table->foreignUuid('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->json('proposed_data');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignUuid('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignUuid('resolved_to_medicine_id')
                ->nullable()
                ->constrained('medicines')
                ->nullOnDelete();
            $table->timestampsTz();

            $table->index(['organization_id', 'status']);
            $table->index(['submitted_by', 'created_at']);
        });

        DB::statement("ALTER TABLE catalog_suggestions ADD CONSTRAINT catalog_suggestions_status_check CHECK (status IN ('pending', 'approved', 'rejected', 'merged'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_suggestions');
    }
};
