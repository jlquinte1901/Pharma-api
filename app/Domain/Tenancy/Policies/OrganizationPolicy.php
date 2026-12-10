<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Policies;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;

final class OrganizationPolicy
{
    public function view(User $user, Organization $organization): bool
    {
        return $user->isPlatformAdmin() || $user->membershipFor($organization) !== null;
    }

    public function update(User $user, Organization $organization): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $user->membershipFor($organization)?->role === TenantRole::Owner;
    }

    public function viewMembers(User $user, Organization $organization): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $user->membershipFor($organization)?->role === TenantRole::Owner;
    }

    public function manageStaff(User $user, Organization $organization): bool
    {
        return $this->viewMembers($user, $organization);
    }

    public function viewAuditLog(User $user, Organization $organization): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $user->membershipFor($organization)?->role === TenantRole::Owner;
    }

    public function viewReports(User $user, Organization $organization): bool
    {
        return $this->viewAuditLog($user, $organization);
    }

    public function suggestCatalog(User $user, Organization $organization): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $user->membershipFor($organization)?->role === TenantRole::Owner;
    }

    public function viewCatalogSuggestions(User $user, Organization $organization): bool
    {
        return $this->suggestCatalog($user, $organization);
    }
}
