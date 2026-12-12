<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\Enums\MedicineStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateMedicine
{
    public function __construct(private readonly MedicineNormalizer $normalizer) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{name: string, value: float|int|string, unit: string}>|null  $ingredients
     */
    public function handle(Medicine $medicine, array $attributes, ?array $ingredients, User $actor): Medicine
    {
        return DB::transaction(function () use ($medicine, $attributes, $ingredients, $actor): Medicine {
            $before = $medicine->only(['generic_name', 'dosage_form', 'status', 'is_prescription_only']);

            $genericName = (string) ($attributes['generic_name'] ?? $medicine->generic_name);
            $dosageForm = (string) ($attributes['dosage_form'] ?? $medicine->dosage_form);
            $currentIngredients = $ingredients ?? $medicine->ingredients->map(fn ($ingredient): array => [
                'name' => $ingredient->ingredient_name,
                'value' => $ingredient->strength_value,
                'unit' => $ingredient->strength_unit,
            ])->all();

            $fingerprint = $this->normalizer->fingerprint($dosageForm, $currentIngredients);
            $duplicate = Medicine::query()
                ->where('fingerprint', $fingerprint)
                ->whereKeyNot($medicine->getKey())
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'generic_name' => ['Another medicine already uses the same ingredients, strength, and dosage form.'],
                ]);
            }

            $medicine->fill([
                'generic_name' => $genericName,
                'normalized_name' => $this->normalizer->normalizeName($genericName),
                'dosage_form' => $this->normalizer->normalizeDosageForm($dosageForm),
                'fingerprint' => $fingerprint,
            ]);

            if (array_key_exists('is_prescription_only', $attributes)) {
                $medicine->is_prescription_only = $attributes['is_prescription_only'];
            }

            if (isset($attributes['status'])) {
                $medicine->status = $attributes['status'] instanceof MedicineStatus
                    ? $attributes['status']
                    : MedicineStatus::from((string) $attributes['status']);
            }

            $medicine->save();

            if ($ingredients !== null) {
                $medicine->ingredients()->delete();

                foreach ($ingredients as $ingredient) {
                    $medicine->ingredients()->create([
                        'ingredient_name' => (string) $ingredient['name'],
                        'normalized_name' => $this->normalizer->normalizeName((string) $ingredient['name']),
                        'strength_value' => (float) $ingredient['value'],
                        'strength_unit' => $this->normalizer->normalizeUnit((string) $ingredient['unit']),
                    ]);
                }
            }

            AuditLog::record(
                $actor,
                AuditAction::MEDICINE_UPDATED,
                $medicine,
                $before,
                $medicine->only(['generic_name', 'dosage_form', 'status', 'is_prescription_only']),
            );

            return $medicine->refresh()->load(['ingredients', 'products', 'aliases']);
        });
    }
}
