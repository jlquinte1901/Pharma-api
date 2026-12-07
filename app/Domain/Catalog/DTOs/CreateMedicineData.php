<?php

declare(strict_types=1);

namespace App\Domain\Catalog\DTOs;

use App\Domain\Catalog\Enums\MedicineStatus;

final readonly class CreateMedicineData
{
    /**
     * @param  array<int, MedicineIngredientData>  $ingredients
     */
    public function __construct(
        public string $genericName,
        public string $dosageForm,
        public array $ingredients,
        public ?bool $isPrescriptionOnly = null,
        public MedicineStatus $status = MedicineStatus::Active,
    ) {}
}
