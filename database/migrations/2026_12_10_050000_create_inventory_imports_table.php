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
        Schema::create('inventory_imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')
                ->constrained('pharmacy_organizations')
                ->cascadeOnDelete();
            $table->uuid('branch_id');
            $table->foreignUuid('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('mode', 20)->default('partial');
            $table->string('status', 30)->default('uploaded');
            $table->char('file_hash', 64);
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->jsonb('column_mapping')->nullable();
            $table->unsignedInteger('header_row')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('create_count')->default(0);
            $table->unsignedInteger('update_count')->default(0);
            $table->unsignedInteger('skip_count')->default(0);
            $table->unsignedInteger('reject_count')->default(0);
            $table->jsonb('error_summary')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->text('failure_message')->nullable();
            $table->timestampsTz();

            $table->index(['organization_id', 'branch_id', 'status']);
            $table->index(['organization_id', 'file_hash']);
            $table->index('status');

            $table->foreign(['branch_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('pharmacy_branches')
                ->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE inventory_imports ADD CONSTRAINT inventory_imports_mode_check CHECK (mode IN ('snapshot', 'partial'))");
        DB::statement("ALTER TABLE inventory_imports ADD CONSTRAINT inventory_imports_status_check CHECK (status IN ('uploaded', 'parsing', 'parsed', 'mapped', 'previewing', 'previewed', 'approved', 'loading', 'completed', 'failed', 'cancelled', 'expired'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_imports');
    }
};
