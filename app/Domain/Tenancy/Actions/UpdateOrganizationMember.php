<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\BranchAssignment;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

final class UpdateOrganizationMember
{
    /**
     * @param  array<int, string>|null  $branchIds
     */
    public function handle(
        Organization $organization,
        Membership $membership,
        ?TenantRole $role,
        ?array $branchIds,
        User $actor,
    ): Membership {
        if ($membership->organization_id !== $organization->getKey()) {
            throw ValidationException::withMessages([
                'membership' => ['The membership does not belong to this organization.'],
            ]);
        }

        return DB::transaction(function () use ($organization, $membership, $role, $branchIds, $actor): Membership {
            $user = User::query()->findOrFail($membership->user_id);
            $oldRole = $membership->role;
            $newRole = $role ?? $membership->role;

            if ($oldRole === TenantRole::Owner && $newRole !== TenantRole::Owner) {
                $otherOwners = Membership::query()
                    ->withoutGlobalScope('organization')
                    ->where('organization_id', $organization->getKey())
                    ->where('role', TenantRole::Owner->value)
                    ->whereKeyNot($membership->getKey())
                    ->count();

                if ($otherOwners === 0) {
                    throw ValidationException::withMessages([
                        'role' => ['The organization must keep at least one owner.'],
                    ]);
                }
            }

            $beforeBranches = BranchAssignment::query()
                ->where('organization_id', $organization->getKey())
                ->where('user_id', $user->getKey())
                ->pluck('branch_id')
                ->all();

            if ($newRole === TenantRole::Owner) {
                BranchAssignment::query()
                    ->where('organization_id', $organization->getKey())
                    ->where('user_id', $user->getKey())
                    ->delete();
            } elseif ($branchIds !== null) {
                $branchIds = array_values(array_unique($branchIds));

                if ($branchIds === []) {
                    throw ValidationException::withMessages([
                        'branch_ids' => ['Staff members require at least one branch.'],
                    ]);
                }

                $branchCount = Branch::query()
                    ->whereIn('id', $branchIds)
                    ->where('organization_id', $organization->getKey())
                    ->count();

                if ($branchCount !== count($branchIds)) {
                    throw ValidationException::withMessages([
                        'branch_ids' => ['One or more branches do not belong to the organization.'],
                    ]);
                }

                BranchAssignment::query()
                    ->where('organization_id', $organization->getKey())
                    ->where('user_id', $user->getKey())
                    ->whereNotIn('branch_id', $branchIds)
                    ->delete();

                foreach ($branchIds as $branchId) {
                    BranchAssignment::query()->firstOrCreate([
                        'organization_id' => $organization->getKey(),
                        'branch_id' => $branchId,
                        'user_id' => $user->getKey(),
                    ]);
                }
            } elseif (BranchAssignment::query()
                ->where('organization_id', $organization->getKey())
                ->where('user_id', $user->getKey())
                ->count() === 0) {
                throw ValidationException::withMessages([
                    'branch_ids' => ['Staff members require at least one branch.'],
                ]);
            }

            if ($membership->role !== $newRole) {
                $membership->role = $newRole;
                $membership->save();
            }

            $this->syncRole($user, $organization, $newRole);
            $afterBranches = BranchAssignment::query()
                ->where('organization_id', $organization->getKey())
                ->where('user_id', $user->getKey())
                ->pluck('branch_id')
                ->all();

            AuditLog::record(
                $actor,
                AuditAction::MEMBERSHIP_UPDATED,
                $membership,
                ['role' => $oldRole->value, 'branch_ids' => $beforeBranches],
                ['role' => $newRole->value, 'branch_ids' => $afterBranches],
                $organization,
            );

            return $membership->refresh()->load(['user', 'organization', 'branchAssignments']);
        });
    }

    private function syncRole(User $user, Organization $organization, TenantRole $role): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previous = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($organization->getKey());
            $user->unsetRelation('roles');
            $user->syncRoles([$role->value]);
        } finally {
            $registrar->setPermissionsTeamId($previous);
        }
    }
}
