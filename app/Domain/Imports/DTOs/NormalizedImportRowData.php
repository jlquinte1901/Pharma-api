<?php

declare(strict_types=1);

namespace App\Domain\Imports\DTOs;

use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;

final readonly class NormalizedImportRowData
{
    public function __construct(
        public string $localName,
        public string $matchName,
        public ?string $strength,
        public ?string $dosageForm,
        public ?int $quantity,
        public string $unit,
        public ?string $price,
        public ?string $sku,
        public ?string $barcode,
        public ?int $lowStockThreshold,
        public AvailabilityMode $availabilityMode,
        public ?Availability $manualStatus,
        /** @var array<int, string> */
        public array $mappedFields = [],
    ) {}
}
