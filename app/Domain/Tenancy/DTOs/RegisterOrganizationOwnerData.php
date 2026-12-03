<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\DTOs;

final readonly class RegisterOrganizationOwnerData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public string $organizationName,
    ) {}
}
