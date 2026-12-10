<?php

declare(strict_types=1);

namespace App\Domain\Discovery\Actions;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Queries\MedicineSearchQuery;
use App\Domain\Catalog\Support\MedicineNormalizer;

final class ResolveSearchMedicine
{
    public function __construct(
        private readonly MedicineSearchQuery $searchQuery,
        private readonly MedicineNormalizer $normalizer,
    ) {}

    public function handle(
        string $query,
        ?string $medicineId,
        ?string $strength,
        ?string $dosageForm,
    ): ?Medicine {
        if ($medicineId !== null) {
            return Medicine::query()
                ->where('status', 'active')
                ->with(['ingredients', 'products'])
                ->find($medicineId);
        }

        $candidates = $this->searchQuery->query($query)->limit(30)->get();

        if ($dosageForm !== null && $dosageForm !== '') {
            $form = $this->normalizer->normalizeDosageForm($dosageForm);
            $candidates = $candidates->filter(
                static fn (Medicine $medicine): bool => $medicine->dosage_form === $form,
            );
        }

        if ($strength !== null && $strength !== '') {
            $target = $this->normalizer->normalizeStrengthExpression($strength);
            $candidates = $candidates->filter(
                fn (Medicine $medicine): bool => $this->medicineStrength($medicine) === $target,
            );
        }

        return $candidates->first();
    }

    private function medicineStrength(Medicine $medicine): string
    {
        $strengths = $medicine->ingredients
            ->map(fn ($ingredient): string => $this->normalizer->normalizeStrength(
                $ingredient->strength_value,
                $ingredient->strength_unit,
            ))
            ->sort()
            ->values()
            ->all();

        return implode('+', $strengths);
    }
}
