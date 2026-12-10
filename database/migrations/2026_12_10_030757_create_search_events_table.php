<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('query_term', 200);
            $table->foreignUuid('medicine_id')
                ->nullable()
                ->constrained('medicines')
                ->nullOnDelete();
            $table->string('coarse_grid', 32)->nullable();
            $table->unsignedInteger('result_count')->default(0);
            $table->timestampTz('created_at')->nullable();

            $table->index('created_at');
            $table->index('medicine_id');
            $table->index('coarse_grid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_events');
    }
};
