<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\LocationSource;
use App\Domain\Tenancy\Enums\LocationVerificationStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->company().' Branch',
            'status' => BranchStatus::Active,
            'address_line_1' => fake()->streetAddress(),
            'city_municipality' => 'Cagayan de Oro',
            'province' => 'Misamis Oriental',
            'country' => 'PH',
            'phone' => fake()->phoneNumber(),
            'latitude' => 8.4542,
            'longitude' => 124.6319,
            'location_source' => LocationSource::PinAdjusted,
            'location_confirmed_at' => now(),
            'verification_status' => LocationVerificationStatus::Declared,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Branch $branch): void {
            if ($branch->latitude === null || $branch->longitude === null) {
                return;
            }

            DB::statement(
                'UPDATE pharmacy_branches SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE id = ?',
                [$branch->longitude, $branch->latitude, $branch->getKey()],
            );
        });
    }

    public function verified(): static
    {
        return $this->state(fn (): array => [
            'verification_status' => LocationVerificationStatus::Verified,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'status' => BranchStatus::Suspended,
        ]);
    }
}
