<?php

declare(strict_types=1);

namespace App\Domain\Catalog\DTOs;

final readonly class MedicineIngredientData
{
    public function __construct(
        public string $name,
        public float $value,
        public string $unit,
    ) {}
}
