<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineAlias;
use App\Domain\Catalog\Models\MedicineProduct;
use Database\Seeders\CatalogSeeder;

it('seeds a curated catalog with unique medicine identities', function (): void {
    $this->seed(CatalogSeeder::class);
    $this->seed(CatalogSeeder::class);

    $medicineCount = Medicine::query()->count();

    expect($medicineCount)->toBeGreaterThanOrEqual(100)
        ->and($medicineCount)->toBeLessThanOrEqual(200)
        ->and(Medicine::query()->distinct()->count('fingerprint'))->toBe($medicineCount)
        ->and(MedicineProduct::query()->count())->toBeGreaterThan(0)
        ->and(MedicineAlias::query()->count())->toBeGreaterThan(0);
});
