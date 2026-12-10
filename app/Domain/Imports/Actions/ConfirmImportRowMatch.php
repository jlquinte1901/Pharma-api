<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Models\InventoryImportRow;
use App\Domain\Imports\Models\SavedMatch;
use App\Domain\Imports\Support\ImportMedicineMatcher;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class ConfirmImportRowMatch
{
    public function __construct(
        private readonly MedicineNormalizer $normalizer,
        private readonly ImportMedicineMatcher $matcher,
    ) {}

    public function handle(
        Organization $organization,
        InventoryImport $import,
        InventoryImportRow $row,
        string $medicineId,
        ?string $productId,
        User $actor,
    ): InventoryImportRow {
        if ($import->organization_id !== $organization->getKey() || $row->import_id !== $import->getKey()) {
            abort(404);
        }

        if ($import->status !== ImportStatus::Previewed) {
            throw ValidationException::withMessages([
                'status' => ['Matches can only be confirmed while the import is in preview.'],
            ]);
        }

        $data = $row->normalized_data;

        if ($data === null || ! isset($data['match_name'])) {
            throw ValidationException::withMessages([
                'row' => ['This row has no normalized data to match.'],
            ]);
        }

        $medicine = Medicine::query()->findOrFail($medicineId);
        $product = $productId !== null ? MedicineProduct::query()->findOrFail($productId) : null;

        if ($product !== null && $product->medicine_id !== $medicine->getKey()) {
            throw ValidationException::withMessages([
                'product_id' => ['The selected product does not belong to the selected medicine.'],
            ]);
        }

        $before = [
            'matched_medicine_id' => $row->matched_medicine_id,
            'matched_product_id' => $row->matched_product_id,
            'match_status' => $row->match_status->value,
        ];

        $row->forceFill([
            'matched_medicine_id' => $medicine->getKey(),
            'matched_product_id' => $product?->getKey(),
            'match_status' => MatchStatus::Confirmed,
        ])->save();

        $matchKey = $this->matcher->matchKey(
            $this->normalizer->normalizeName((string) $data['match_name']),
            isset($data['strength']) ? (string) $data['strength'] : null,
            isset($data['dosage_form']) ? (string) $data['dosage_form'] : null,
        );

        SavedMatch::query()->updateOrCreate(
            [
                'organization_id' => $organization->getKey(),
                'match_key' => $matchKey,
            ],
            [
                'normalized_local_name' => $this->normalizer->normalizeName((string) $data['match_name']),
                'normalized_strength' => isset($data['strength']) ? (string) $data['strength'] : null,
                'normalized_form' => isset($data['dosage_form']) ? (string) $data['dosage_form'] : null,
                'medicine_id' => $medicine->getKey(),
                'product_id' => $product?->getKey(),
                'created_by' => $actor->getKey(),
            ],
        );

        AuditLog::record(
            $actor,
            AuditAction::IMPORT_ROW_MATCHED,
            $row,
            $before,
            [
                'matched_medicine_id' => $medicine->getKey(),
                'matched_product_id' => $product?->getKey(),
                'match_status' => MatchStatus::Confirmed->value,
            ],
            $organization,
        );

        return $row->refresh()->load(['medicine', 'product']);
    }
}
