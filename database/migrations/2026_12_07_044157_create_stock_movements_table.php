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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();
            $table->string('type', 32)->index();
            $table->integer('quantity_delta');
            $table->integer('quantity_after');
            $table->string('reason', 255)->nullable();
            $table->foreignUuid('user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->uuid('import_id')->nullable();
            $table->timestampTz('created_at')->nullable();

            $table->index(['inventory_item_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_quantity_after_check CHECK (quantity_after >= 0)');
        DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_type_check CHECK (type IN ('receipt', 'sale_adjustment', 'damage', 'correction', 'import', 'confirmation'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
