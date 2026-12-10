<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')
                ->constrained('pharmacy_organizations')
                ->cascadeOnDelete();
            $table->uuid('branch_id')->nullable();
            $table->string('name', 120);
            $table->jsonb('column_mapping');
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampsTz();

            $table->index(['organization_id', 'branch_id']);
            $table->unique(['organization_id', 'branch_id', 'name']);

            $table->foreign(['branch_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('pharmacy_branches')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_templates');
    }
};
