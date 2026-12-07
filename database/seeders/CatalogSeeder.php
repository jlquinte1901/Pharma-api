<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Actions\CreateMedicine;
use App\Domain\Catalog\DTOs\CreateMedicineData;
use App\Domain\Catalog\DTOs\MedicineIngredientData;
use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineAlias;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Catalog\Support\MedicineNormalizer;
use Illuminate\Database\Seeder;
use RuntimeException;

final class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/medicines.php');
        $createMedicine = app(CreateMedicine::class);
        $normalizer = app(MedicineNormalizer::class);

        foreach ($data['medicines'] as $entry) {
            $ingredients = [];

            foreach ($entry['ingredients'] as $ingredient) {
                $ingredients[] = new MedicineIngredientData(
                    name: (string) $ingredient['name'],
                    value: (float) $ingredient['value'],
                    unit: (string) $ingredient['unit'],
                );
            }

            $createMedicine->handle(new CreateMedicineData(
                genericName: (string) $entry['generic_name'],
                dosageForm: (string) $entry['dosage_form'],
                ingredients: $ingredients,
                isPrescriptionOnly: $entry['is_prescription_only'] ?? null,
            ));
        }

        foreach ($data['products'] as $entry) {
            $medicine = $this->findMedicine($normalizer, $entry['medicine']);

            MedicineProduct::query()->updateOrCreate(
                [
                    'medicine_id' => $medicine->getKey(),
                    'brand_name' => (string) $entry['brand_name'],
                    'pack_size' => $entry['pack_size'] ?? null,
                    'pack_unit' => $entry['pack_unit'] ?? null,
                ],
                [
                    'normalized_brand_name' => $normalizer->normalizeName((string) $entry['brand_name']),
                    'manufacturer' => $entry['manufacturer'] ?? null,
                    'barcode' => $entry['barcode'] ?? null,
                ],
            );
        }

        foreach ($data['aliases'] as $entry) {
            $medicine = $this->findMedicine($normalizer, $entry['medicine']);

            MedicineAlias::query()->updateOrCreate(
                [
                    'medicine_id' => $medicine->getKey(),
                    'normalized_alias' => $normalizer->normalizeName((string) $entry['alias']),
                ],
                [
                    'alias' => (string) $entry['alias'],
                    'status' => AliasStatus::Approved,
                    'source' => AliasSource::Admin,
                ],
            );
        }
    }

    /**
     * @param  array{generic_name: string, dosage_form: string, ingredients: array<int, array{name: string, value: float|int|string, unit: string}>}  $entry
     */
    private function findMedicine(MedicineNormalizer $normalizer, array $entry): Medicine
    {
        $fingerprint = $normalizer->fingerprint($entry['dosage_form'], $entry['ingredients']);
        $medicine = Medicine::query()->where('fingerprint', $fingerprint)->first();

        if ($medicine === null) {
            throw new RuntimeException('Catalog seed referenced a missing medicine: '.$entry['generic_name']);
        }

        return $medicine;
    }
}
