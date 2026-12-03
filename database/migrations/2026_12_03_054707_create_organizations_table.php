<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pharmacy_organizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 200);
            $table->string('status', 32)->default('pending')->index();
            $table->string('declared_business_name')->nullable();
            $table->string('declared_address')->nullable();
            $table->string('declared_phone', 32)->nullable();
            $table->string('declared_email')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_organizations');
    }
};
