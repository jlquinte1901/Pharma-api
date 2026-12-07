<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pharmacy_branches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')
                ->constrained('pharmacy_organizations')
                ->cascadeOnDelete();
            $table->string('name', 200);
            $table->string('status', 32)->default('active')->index();
            $table->string('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('barangay', 120)->nullable();
            $table->string('city_municipality', 120);
            $table->string('province', 120);
            $table->string('postal_code', 16)->nullable();
            $table->string('country', 2)->default('PH');
            $table->string('phone', 32)->nullable();
            $table->double('latitude')->nullable();
            $table->double('longitude')->nullable();
            $table->string('location_source', 32)->nullable();
            $table->timestampTz('location_confirmed_at')->nullable();
            $table->string('verification_status', 32)->default('declared')->index();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['id', 'organization_id']);
            $table->index(['organization_id', 'status']);
            $table->index('deleted_at');
        });

        DB::statement('ALTER TABLE pharmacy_branches ADD COLUMN location geography(Point, 4326) NULL');
        DB::statement('CREATE INDEX pharmacy_branches_location_gist ON pharmacy_branches USING GIST (location)');
        DB::statement("ALTER TABLE pharmacy_branches ADD CONSTRAINT pharmacy_branches_status_check CHECK (status IN ('pending', 'active', 'suspended'))");
        DB::statement("ALTER TABLE pharmacy_branches ADD CONSTRAINT pharmacy_branches_location_source_check CHECK (location_source IS NULL OR location_source IN ('geocoded', 'pin_adjusted', 'gps'))");
        DB::statement("ALTER TABLE pharmacy_branches ADD CONSTRAINT pharmacy_branches_verification_status_check CHECK (verification_status IN ('declared', 'verified'))");
        DB::statement('ALTER TABLE pharmacy_branches ADD CONSTRAINT pharmacy_branches_latitude_check CHECK (latitude IS NULL OR (latitude >= -90 AND latitude <= 90))');
        DB::statement('ALTER TABLE pharmacy_branches ADD CONSTRAINT pharmacy_branches_longitude_check CHECK (longitude IS NULL OR (longitude >= -180 AND longitude <= 180))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_branches');
    }
};
