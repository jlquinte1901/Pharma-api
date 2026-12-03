<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'status' => OrganizationStatus::Active,
            'declared_business_name' => fake()->company(),
            'declared_address' => fake()->address(),
            'declared_phone' => fake()->phoneNumber(),
            'declared_email' => fake()->safeEmail(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => OrganizationStatus::Pending,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'status' => OrganizationStatus::Suspended,
        ]);
    }
}
