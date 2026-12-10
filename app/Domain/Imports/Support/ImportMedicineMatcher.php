<?php

declare(strict_types=1);

namespace App\Domain\Imports\Support;

use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Enums\MedicineStatus;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineAlias;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Domain\Imports\DTOs\NormalizedImportRowData;
use App\Domain\Imports\Models\SavedMatch;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Tenancy\Models\Organization;

final class ImportMedicineMatcher
{
    public function __construct(private readonly MedicineNormalizer $normalizer) {}

    /**
     * @return array{medicine_id: string|null, product_id: string|null, match_status: MatchStatus, candidates: array<int, array<string, mixed>>}
     */
    public function match(Organization $organization, NormalizedImportRowData $data): array
    {
        $normalizedName = $this->normalizer->normalizeName($data->matchName);
        $matchKey = $this->matchKey($normalizedName, $data->strength, $data->dosageForm);

        if ($data->barcode !== null) {
            $product = MedicineProduct::query()
                ->with('medicine')
                ->where('barcode', $data->barcode)
                ->where('status', ProductStatus::Active->value)
                ->first();

            if ($product !== null) {
                return $this->matched($product->medicine_id, $product->getKey());
            }
        }

        $saved = SavedMatch::query()
            ->where('organization_id', $organization->getKey())
            ->where('match_key', $matchKey)
            ->first();

        if ($saved !== null && $this->medicineIsActive($saved->medicine_id)) {
            return $this->matched($saved->medicine_id, $saved->product_id);
        }

        $alias = MedicineAlias::query()
            ->with(['medicine.ingredients', 'product'])
            ->where('normalized_alias', $normalizedName)
            ->where('status', AliasStatus::Approved->value)
            ->first();

        if ($alias !== null) {
            $medicine = $alias->medicine ?? $alias->product?->medicine;

            if ($medicine !== null && $this->matchesFormAndStrength($medicine, $data)) {
                return $this->matched($medicine->getKey(), $alias->product_id);
            }
        }

        $brandProduct = MedicineProduct::query()
            ->with('medicine.ingredients')
            ->where('normalized_brand_name', $normalizedName)
            ->where('status', ProductStatus::Active->value)
            ->first();

        if ($brandProduct !== null && $this->matchesFormAndStrength($brandProduct->medicine, $data)) {
            return $this->matched($brandProduct->medicine_id, $brandProduct->getKey());
        }

        $candidates = Medicine::query()
            ->with('ingredients')
            ->where('normalized_name', $normalizedName)
            ->where('status', MedicineStatus::Active->value)
            ->limit(10)
            ->get()
            ->filter(fn (Medicine $medicine): bool => $this->matchesFormAndStrength($medicine, $data))
            ->values();

        if ($candidates->count() === 1) {
            /** @var Medicine $medicine */
            $medicine = $candidates->first();

            return $this->matched($medicine->getKey(), null);
        }

        if ($candidates->count() > 1) {
            return [
                'medicine_id' => null,
                'product_id' => null,
                'match_status' => MatchStatus::Suggested,
                'candidates' => $candidates->map(fn (Medicine $medicine): array => [
                    'medicine_id' => $medicine->getKey(),
                    'label' => $medicine->generic_name.' '.$medicine->dosage_form,
                ])->all(),
            ];
        }

        return [
            'medicine_id' => null,
            'product_id' => null,
            'match_status' => MatchStatus::Unmatched,
            'candidates' => [],
        ];
    }

    public function matchKey(string $normalizedName, ?string $strength, ?string $form): string
    {
        return implode('|', [$normalizedName, $strength ?? '-', $form ?? '-']);
    }

    /**
     * @return array{medicine_id: string, product_id: string|null, match_status: MatchStatus, candidates: array<int, array<string, mixed>>}
     */
    private function matched(string $medicineId, ?string $productId): array
    {
        return [
            'medicine_id' => $medicineId,
            'product_id' => $productId,
            'match_status' => MatchStatus::Confirmed,
            'candidates' => [],
        ];
    }

    private function medicineIsActive(string $medicineId): bool
    {
        return Medicine::query()
            ->whereKey($medicineId)
            ->where('status', MedicineStatus::Active->value)
            ->exists();
    }

    private function matchesFormAndStrength(Medicine $medicine, NormalizedImportRowData $data): bool
    {
        if ($data->dosageForm !== null && $medicine->dosage_form !== $data->dosageForm) {
            return false;
        }

        if ($data->strength === null) {
            return true;
        }

        foreach ($medicine->ingredients as $ingredient) {
            $normalized = $this->normalizer->normalizeStrength($ingredient->strength_value, $ingredient->strength_unit);

            if ($normalized === $data->strength) {
                return true;
            }
        }

        return false;
    }
}
