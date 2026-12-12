<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\DTOs\CreateMedicineData;
use App\Domain\Catalog\DTOs\MedicineIngredientData;
use App\Domain\Catalog\Enums\MedicineStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class CreateAdminMedicine
{
    public function __construct(
        private readonly CreateMedicine $createMedicine,
        private readonly MedicineNormalizer $normalizer,
    ) {}

    /**
     * @param  array<int, array{name: string, value: float|int|string, unit: string}>  $ingredients
     */
    public function handle(
        string $genericName,
        string $dosageForm,
        array $ingredients,
        ?bool $isPrescriptionOnly,
        MedicineStatus $status,
        User $actor,
    ): Medicine {
        $fingerprint = $this->normalizer->fingerprint($dosageForm, $ingredients);

        if (Medicine::query()->where('fingerprint', $fingerprint)->exists()) {
            throw ValidationException::withMessages([
                'generic_name' => ['A medicine with the same ingredients, strength, and dosage form already exists.'],
            ]);
        }

        return $this->createMedicine->handle(
            new CreateMedicineData(
                genericName: $genericName,
                dosageForm: $dosageForm,
                ingredients: array_map(
                    static fn (array $ingredient): MedicineIngredientData => new MedicineIngredientData(
                        name: (string) $ingredient['name'],
                        value: (float) $ingredient['value'],
                        unit: (string) $ingredient['unit'],
                    ),
                    $ingredients,
                ),
                isPrescriptionOnly: $isPrescriptionOnly,
                status: $status,
            ),
            $actor,
        );
    }
}
