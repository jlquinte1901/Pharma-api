<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\DTOs\SubmitCatalogSuggestionData;
use App\Domain\Catalog\Enums\SuggestionStatus;
use App\Domain\Catalog\Models\CatalogSuggestion;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SubmitCatalogSuggestion
{
    public function __construct(private readonly MedicineNormalizer $normalizer) {}

    public function handle(
        Organization $organization,
        User $submitter,
        SubmitCatalogSuggestionData $data,
    ): CatalogSuggestion {
        return DB::transaction(function () use ($organization, $submitter, $data): CatalogSuggestion {
            $suggestion = CatalogSuggestion::query()->create([
                'organization_id' => $organization->getKey(),
                'submitted_by' => $submitter->getKey(),
                'proposed_data' => [
                    'proposed_name' => $data->proposedName,
                    'normalized_name' => $this->normalizer->normalizeName($data->proposedName),
                    'strength' => $data->strength,
                    'dosage_form' => $this->normalizer->normalizeDosageForm($data->dosageForm),
                    'brand' => $data->brand,
                    'notes' => $data->notes,
                ],
                'status' => SuggestionStatus::Pending,
            ]);

            AuditLog::record(
                $submitter,
                AuditAction::CATALOG_SUGGESTION_SUBMITTED,
                $suggestion,
                [],
                ['proposed_name' => $data->proposedName],
                $organization,
            );

            return $suggestion->load([
                'submittedBy',
                'resolvedToMedicine.ingredients',
                'resolvedToMedicine.products',
            ]);
        });
    }
}
