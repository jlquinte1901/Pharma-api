<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\DTOs;

use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Models\User;

final readonly class CreateOrganizationData
{
    public function __construct(
        public string $name,
        public User $owner,
        public ?string $declaredBusinessName = null,
        public ?string $declaredAddress = null,
        public ?string $declaredPhone = null,
        public ?string $declaredEmail = null,
        public OrganizationStatus $status = OrganizationStatus::Pending,
    ) {}
}
