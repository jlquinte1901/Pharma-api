<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Enums\SuggestionStatus;
use App\Domain\Catalog\Models\CatalogSuggestion;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogSuggestion>
 */
class CatalogSuggestionFactory extends Factory
{
    protected $model = CatalogSuggestion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'submitted_by' => User::factory(),
            'proposed_data' => [
                'proposed_name' => fake()->word(),
                'strength' => '500 mg',
                'dosage_form' => 'tablet',
                'brand' => null,
                'notes' => null,
            ],
            'status' => SuggestionStatus::Pending,
            'resolved_by' => null,
            'resolved_to_medicine_id' => null,
        ];
    }
}
