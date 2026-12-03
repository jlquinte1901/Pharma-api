<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

final class AddOrganizationMember
{
    public function handle(
        Organization $organization,
        User $user,
        TenantRole $role,
        ?User $actor = null,
    ): Membership {
        return DB::transaction(function () use ($organization, $user, $role, $actor): Membership {
            $membership = Membership::query()->create([
                'organization_id' => $organization->getKey(),
                'user_id' => $user->getKey(),
                'role' => $role,
            ]);

            $this->assignRole($user, $organization, $role);

            AuditLog::record(
                $actor,
                AuditAction::MEMBERSHIP_CREATED,
                $membership,
                [],
                ['user_id' => $user->getKey(), 'role' => $role->value],
                $organization,
            );

            return $membership;
        });
    }

    private function assignRole(User $user, Organization $organization, TenantRole $role): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($organization->getKey());
            $user->assignRole($role->value);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }
}
