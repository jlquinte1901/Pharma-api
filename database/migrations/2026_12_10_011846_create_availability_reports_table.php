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
        Schema::create('availability_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')
                ->constrained('pharmacy_organizations')
                ->cascadeOnDelete();
            $table->foreignUuid('branch_id')
                ->constrained('pharmacy_branches')
                ->cascadeOnDelete();
            $table->foreignUuid('public_listing_id')
                ->nullable()
                ->constrained('public_listings')
                ->nullOnDelete();
            $table->foreignUuid('inventory_item_id')
                ->nullable()
                ->constrained('inventory_items')
                ->nullOnDelete();
            $table->string('reason', 32);
            $table->string('note', 500)->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->foreignUuid('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('reporter_token_hash', 64)->nullable()->index();
            $table->timestampsTz();

            $table->index(['organization_id', 'status']);
            $table->index(['branch_id', 'created_at']);
        });

        DB::statement("ALTER TABLE availability_reports ADD CONSTRAINT availability_reports_reason_check CHECK (reason IN ('out_of_stock', 'wrong_price', 'wrong_info', 'closed', 'other'))");
        DB::statement("ALTER TABLE availability_reports ADD CONSTRAINT availability_reports_status_check CHECK (status IN ('open', 'resolved', 'dismissed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('availability_reports');
    }
};
