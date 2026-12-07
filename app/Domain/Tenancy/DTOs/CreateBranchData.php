<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\DTOs;

use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\LocationSource;
use App\Domain\Tenancy\Enums\LocationVerificationStatus;

final readonly class CreateBranchData
{
    /**
     * @param  array<int, array{day_of_week: int, opens_at?: string|null, closes_at?: string|null, is_closed?: bool}>  $hours
     */
    public function __construct(
        public string $name,
        public string $addressLine1,
        public string $cityMunicipality,
        public string $province,
        public float $latitude,
        public float $longitude,
        public LocationSource $locationSource,
        public ?string $addressLine2 = null,
        public ?string $barangay = null,
        public ?string $postalCode = null,
        public string $country = 'PH',
        public ?string $phone = null,
        public array $hours = [],
        public BranchStatus $status = BranchStatus::Active,
        public LocationVerificationStatus $verificationStatus = LocationVerificationStatus::Declared,
    ) {}
}
