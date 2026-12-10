<?php

declare(strict_types=1);

namespace App\Domain\Imports\Policies;

use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Tenancy\Enums\TenantPermission;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Policies\BranchPolicy;
use App\Models\User;

final class InventoryImportPolicy
{
    public function __construct(private readonly BranchPolicy $branchPolicy) {}

    public function viewAny(User $user, Branch $branch): bool
    {
        return $this->branchPolicy->view($user, $branch);
    }

    public function view(User $user, InventoryImport $import, Branch $branch): bool
    {
        return $import->branch_id === $branch->getKey()
            && $this->viewAny($user, $branch);
    }

    public function create(User $user, Branch $branch): bool
    {
        return $this->canImport($user, $branch);
    }

    public function approve(User $user, InventoryImport $import, Branch $branch): bool
    {
        return $this->view($user, $import, $branch)
            && $this->canImport($user, $branch);
    }

    public function cancel(User $user, InventoryImport $import, Branch $branch): bool
    {
        return $this->approve($user, $import, $branch);
    }

    private function canImport(User $user, Branch $branch): bool
    {
        if (! $this->branchPolicy->view($user, $branch)) {
            return false;
        }

        if ($user->isPlatformAdmin()) {
            return true;
        }

        $membership = $user->membershipFor($branch->organization);

        return $membership?->role === TenantRole::Owner
            || $user->can(TenantPermission::InventoryImport->value);
    }
}
