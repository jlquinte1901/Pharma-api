<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Support;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineIngredient;

final class MedicinePresenter
{
    public function __construct(private readonly MedicineNormalizer $normalizer) {}

    public function strength(Medicine $medicine): string
    {
        return $medicine->ingredients
            ->sortBy('normalized_name')
            ->map(fn (MedicineIngredient $ingredient): string => $this->normalizer->formatStrength(
                $ingredient->strength_value,
                $ingredient->strength_unit,
            ))
            ->implode(' + ');
    }

    public function label(Medicine $medicine): string
    {
        $parts = array_filter([
            $medicine->generic_name,
            $this->strength($medicine),
            $medicine->dosage_form,
        ], static fn (string $part): bool => $part !== '');

        return implode(' ', $parts);
    }
}
