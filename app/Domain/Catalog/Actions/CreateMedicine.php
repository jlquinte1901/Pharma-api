<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\DTOs\CreateMedicineData;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateMedicine
{
    public function __construct(private readonly MedicineNormalizer $normalizer) {}

    public function handle(CreateMedicineData $data, ?User $actor = null): Medicine
    {
        $normalizedName = $this->normalizer->normalizeName($data->genericName);
        $dosageForm = $this->normalizer->normalizeDosageForm($data->dosageForm);
        $ingredients = array_map(
            static fn ($ingredient): array => [
                'name' => $ingredient->name,
                'value' => $ingredient->value,
                'unit' => $ingredient->unit,
            ],
            $data->ingredients,
        );

        $fingerprint = $this->normalizer->fingerprint($dosageForm, $ingredients);

        return DB::transaction(function () use ($data, $normalizedName, $dosageForm, $fingerprint, $actor): Medicine {
            $medicine = Medicine::query()->updateOrCreate(
                ['fingerprint' => $fingerprint],
                [
                    'generic_name' => $data->genericName,
                    'normalized_name' => $normalizedName,
                    'dosage_form' => $dosageForm,
                    'status' => $data->status,
                    'is_prescription_only' => $data->isPrescriptionOnly,
                ],
            );

            $wasRecentlyCreated = $medicine->wasRecentlyCreated;

            $medicine->ingredients()->delete();

            foreach ($data->ingredients as $ingredient) {
                $medicine->ingredients()->create([
                    'ingredient_name' => $ingredient->name,
                    'normalized_name' => $this->normalizer->normalizeName($ingredient->name),
                    'strength_value' => $ingredient->value,
                    'strength_unit' => $this->normalizer->normalizeUnit($ingredient->unit),
                ]);
            }

            if ($actor !== null) {
                AuditLog::record(
                    $actor,
                    $wasRecentlyCreated ? AuditAction::MEDICINE_CREATED : AuditAction::MEDICINE_UPDATED,
                    $medicine,
                    [],
                    [
                        'generic_name' => $data->genericName,
                        'dosage_form' => $dosageForm,
                        'fingerprint' => $fingerprint,
                    ],
                );
            }

            return $medicine->load('ingredients');
        });
    }
}
