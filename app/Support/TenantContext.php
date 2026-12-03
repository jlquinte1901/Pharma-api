<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Tenancy\Models\Organization;
use Closure;
use Spatie\Permission\PermissionRegistrar;

final class TenantContext
{
    private ?Organization $organization = null;

    public function setOrganization(Organization $organization): void
    {
        $this->organization = $organization;

        app(PermissionRegistrar::class)->setPermissionsTeamId($organization->getKey());
    }

    public function organization(): ?Organization
    {
        return $this->organization;
    }

    public function organizationId(): ?string
    {
        return $this->organization?->getKey();
    }

    public function hasOrganization(): bool
    {
        return $this->organization !== null;
    }

    /**
     * Run a callback inside an explicit tenant context and restore the previous one.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function run(Organization $organization, Closure $callback): mixed
    {
        $registrar = app(PermissionRegistrar::class);
        $previousOrganization = $this->organization;
        $previousTeamId = $registrar->getPermissionsTeamId();

        $this->setOrganization($organization);

        try {
            return $callback();
        } finally {
            $this->organization = $previousOrganization;
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }

    public function clear(): void
    {
        $this->organization = null;

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
    }
}
