<?php

declare(strict_types=1);

namespace App\Domain\Discovery\DTOs;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Inventory\Enums\Freshness;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Models\Branch;
use Carbon\CarbonInterface;

final readonly class PublicSearchResultData
{
    /**
     * @param  array{amount: string, currency: string}|null  $price
     */
    public function __construct(
        public Branch $branch,
        public Medicine $medicine,
        public ?MedicineProduct $product,
        public ?PublicListing $listing,
        public int $rankTier,
        public string $availability,
        public ?Freshness $freshness,
        public float $distanceKm,
        public ?CarbonInterface $lastConfirmedAt,
        public ?array $price,
        public ?bool $isOpenNow,
    ) {}
}
