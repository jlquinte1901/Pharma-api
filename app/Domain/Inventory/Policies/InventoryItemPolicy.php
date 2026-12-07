<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Policies;

use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Policies\BranchPolicy;
use App\Models\User;

final class InventoryItemPolicy
{
    public function __construct(private readonly BranchPolicy $branchPolicy) {}

    public function view(User $user, InventoryItem $item, Branch $branch): bool
    {
        return $this->sameBranch($item, $branch) && $this->branchPolicy->view($user, $branch);
    }

    public function create(User $user, Branch $branch): bool
    {
        return $this->branchPolicy->view($user, $branch);
    }

    public function update(User $user, InventoryItem $item, Branch $branch): bool
    {
        return $this->view($user, $item, $branch);
    }

    public function delete(User $user, InventoryItem $item, Branch $branch): bool
    {
        return $this->view($user, $item, $branch);
    }

    public function adjust(User $user, InventoryItem $item, Branch $branch): bool
    {
        return $this->view($user, $item, $branch);
    }

    public function confirm(User $user, InventoryItem $item, Branch $branch): bool
    {
        return $this->view($user, $item, $branch);
    }

    public function match(User $user, InventoryItem $item, Branch $branch): bool
    {
        return $this->view($user, $item, $branch);
    }

    public function publish(User $user, InventoryItem $item, Branch $branch): bool
    {
        if (! $this->view($user, $item, $branch)) {
            return false;
        }

        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $user->membershipFor($branch->organization)?->role === TenantRole::Owner
            || $user->can('inventory.publish');
    }

    private function sameBranch(InventoryItem $item, Branch $branch): bool
    {
        return $item->branch_id === $branch->getKey()
            && $item->organization_id === $branch->organization_id;
    }
}
