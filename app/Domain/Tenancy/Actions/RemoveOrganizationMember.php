<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\BranchAssignment;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

final class RemoveOrganizationMember
{
    public function handle(Organization $organization, Membership $membership, User $actor): void
    {
        if ($membership->organization_id !== $organization->getKey()) {
            throw ValidationException::withMessages([
                'membership' => ['The membership does not belong to this organization.'],
            ]);
        }

        if ($membership->user_id === $actor->getKey()) {
            throw ValidationException::withMessages([
                'membership' => ['You cannot remove your own membership.'],
            ]);
        }

        if ($membership->role === TenantRole::Owner) {
            $otherOwners = Membership::query()
                ->withoutGlobalScope('organization')
                ->where('organization_id', $organization->getKey())
                ->where('role', TenantRole::Owner->value)
                ->whereKeyNot($membership->getKey())
                ->count();

            if ($otherOwners === 0) {
                throw ValidationException::withMessages([
                    'membership' => ['The organization must keep at least one owner.'],
                ]);
            }
        }

        DB::transaction(function () use ($organization, $membership, $actor): void {
            $user = User::query()->findOrFail($membership->user_id);

            BranchAssignment::query()
                ->where('organization_id', $organization->getKey())
                ->where('user_id', $user->getKey())
                ->delete();

            $registrar = app(PermissionRegistrar::class);
            $previous = $registrar->getPermissionsTeamId();

            try {
                $registrar->setPermissionsTeamId($organization->getKey());
                $user->unsetRelation('roles');
                $user->removeRole($membership->role->value);
            } finally {
                $registrar->setPermissionsTeamId($previous);
            }

            AuditLog::record(
                $actor,
                AuditAction::MEMBERSHIP_REMOVED,
                $membership,
                ['role' => $membership->role->value, 'user_id' => $membership->user_id],
                [],
                $organization,
            );

            $membership->delete();
        });
    }
}
