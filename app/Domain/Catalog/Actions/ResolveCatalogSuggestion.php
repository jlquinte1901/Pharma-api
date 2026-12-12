<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\Enums\MedicineStatus;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\SuggestionStatus;
use App\Domain\Catalog\Models\CatalogSuggestion;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ResolveCatalogSuggestion
{
    public function __construct(
        private readonly CreateAdminMedicine $createMedicine,
        private readonly MedicineNormalizer $normalizer,
    ) {}

    public function handle(
        CatalogSuggestion $suggestion,
        string $action,
        ?string $medicineId,
        User $actor,
    ): CatalogSuggestion {
        if ($suggestion->status !== SuggestionStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => ['This suggestion has already been resolved.'],
            ]);
        }

        return DB::transaction(function () use ($suggestion, $action, $medicineId, $actor): CatalogSuggestion {
            $before = ['status' => $suggestion->status->value];

            if ($action === 'reject') {
                $suggestion->forceFill([
                    'status' => SuggestionStatus::Rejected,
                    'resolved_by' => $actor->getKey(),
                    'resolved_to_medicine_id' => null,
                ])->save();
            } elseif ($action === 'merge') {
                $medicine = Medicine::query()->findOrFail((string) $medicineId);
                $suggestion->forceFill([
                    'status' => SuggestionStatus::Merged,
                    'resolved_by' => $actor->getKey(),
                    'resolved_to_medicine_id' => $medicine->getKey(),
                ])->save();
            } else {
                $medicine = $this->createMedicine($suggestion, $actor);
                $suggestion->forceFill([
                    'status' => SuggestionStatus::Approved,
                    'resolved_by' => $actor->getKey(),
                    'resolved_to_medicine_id' => $medicine->getKey(),
                ])->save();
            }

            AuditLog::record(
                $actor,
                AuditAction::CATALOG_SUGGESTION_RESOLVED,
                $suggestion,
                $before,
                [
                    'status' => $suggestion->status->value,
                    'resolved_to_medicine_id' => $suggestion->resolved_to_medicine_id,
                ],
            );

            return $suggestion->refresh()->load([
                'organization',
                'submittedBy',
                'resolvedBy',
                'resolvedToMedicine.ingredients',
                'resolvedToMedicine.products',
            ]);
        });
    }

    private function createMedicine(CatalogSuggestion $suggestion, User $actor): Medicine
    {
        $data = $suggestion->proposed_data;
        $strength = trim((string) ($data['strength'] ?? ''));

        if (preg_match('/^([0-9]+(?:[.,][0-9]+)?)\s*(mg|mcg|g|ml|l|%|iu)$/i', $strength, $matches) !== 1) {
            throw ValidationException::withMessages([
                'strength' => ['The suggested strength cannot be parsed. Use a format such as "500 mg".'],
            ]);
        }

        $medicine = $this->createMedicine->handle(
            (string) ($data['proposed_name'] ?? ''),
            (string) ($data['dosage_form'] ?? ''),
            [[
                'name' => (string) ($data['proposed_name'] ?? ''),
                'value' => (float) str_replace(',', '.', $matches[1]),
                'unit' => $matches[2],
            ]],
            null,
            MedicineStatus::Active,
            $actor,
        );

        $brand = trim((string) ($data['brand'] ?? ''));

        if ($brand !== '') {
            MedicineProduct::query()->create([
                'medicine_id' => $medicine->getKey(),
                'brand_name' => $brand,
                'normalized_brand_name' => $this->normalizer->normalizeName($brand),
                'status' => ProductStatus::Active,
            ]);
        }

        return $medicine->refresh()->load(['ingredients', 'products']);
    }
}
