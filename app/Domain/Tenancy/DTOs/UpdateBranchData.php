<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\DTOs;

use App\Domain\Tenancy\Enums\LocationSource;

final readonly class UpdateBranchData
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{day_of_week: int, opens_at?: string|null, closes_at?: string|null, is_closed?: bool}>|null  $hours
     */
    public function __construct(
        public array $attributes = [],
        public ?array $hours = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?LocationSource $locationSource = null,
    ) {}
}
