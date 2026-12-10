<?php

declare(strict_types=1);

namespace App\Domain\Discovery\DTOs;

final readonly class SearchPublicListingsData
{
    public function __construct(
        public string $query,
        public ?string $medicineId,
        public ?string $strength,
        public ?string $dosageForm,
        public float $latitude,
        public float $longitude,
        public float $radiusKm,
        public int $page = 1,
        public int $perPage = 25,
    ) {}
}
