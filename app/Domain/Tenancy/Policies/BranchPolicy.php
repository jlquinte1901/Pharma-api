<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Policies;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\BranchAssignment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;

final class BranchPolicy
{
    public function view(User $user, Branch $branch): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        $membership = $user->membershipFor($branch->organization);

        if ($membership === null) {
            return false;
        }

        if ($membership->role === TenantRole::Owner) {
            return true;
        }

        return BranchAssignment::query()
            ->where('branch_id', $branch->getKey())
            ->where('user_id', $user->getKey())
            ->exists();
    }

    public function create(User $user, Organization $organization): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $user->membershipFor($organization)?->role === TenantRole::Owner;
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->isOwner($user, $branch);
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $this->isOwner($user, $branch);
    }

    public function manageAssignments(User $user, Branch $branch): bool
    {
        return $this->isOwner($user, $branch);
    }

    private function isOwner(User $user, Branch $branch): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $user->membershipFor($branch->organization)?->role === TenantRole::Owner;
    }
}
