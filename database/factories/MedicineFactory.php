<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Enums\MedicineStatus;
use App\Domain\Catalog\Models\Medicine;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    protected $model = Medicine::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'generic_name' => ucfirst($name),
            'normalized_name' => Str::lower($name),
            'dosage_form' => 'tablet',
            'fingerprint' => hash('sha256', Str::uuid()->toString()),
            'status' => MedicineStatus::Active,
            'is_prescription_only' => null,
        ];
    }
}
