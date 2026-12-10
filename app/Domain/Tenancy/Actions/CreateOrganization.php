<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\DTOs\CreateOrganizationData;
use App\Domain\Tenancy\Enums\TenantPermission;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class CreateOrganization
{
    public function handle(CreateOrganizationData $data): Organization
    {
        return DB::transaction(function () use ($data): Organization {
            $organization = Organization::query()->create([
                'name' => $data->name,
                'status' => $data->status,
                'declared_business_name' => $data->declaredBusinessName,
                'declared_address' => $data->declaredAddress,
                'declared_phone' => $data->declaredPhone,
                'declared_email' => $data->declaredEmail,
            ]);

            $this->provisionRoles($organization);

            $membership = Membership::query()->create([
                'organization_id' => $organization->getKey(),
                'user_id' => $data->owner->getKey(),
                'role' => TenantRole::Owner,
            ]);

            $this->assignRole($data->owner, $organization, TenantRole::Owner);

            AuditLog::record(
                $data->owner,
                AuditAction::ORGANIZATION_CREATED,
                $organization,
                [],
                $organization->only(['name', 'status']),
                $organization,
            );

            AuditLog::record(
                $data->owner,
                AuditAction::MEMBERSHIP_CREATED,
                $membership,
                [],
                ['user_id' => $data->owner->getKey(), 'role' => TenantRole::Owner->value],
                $organization,
            );

            return $organization;
        });
    }

    private function provisionRoles(Organization $organization): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($organization->getKey());

            foreach (TenantRole::cases() as $role) {
                $permissionNames = array_map(
                    static fn (TenantPermission $permission): string => $permission->value,
                    $role->permissions(),
                );

                foreach ($permissionNames as $permissionName) {
                    Permission::findOrCreate($permissionName, 'web');
                }

                $roleModel = Role::findOrCreate($role->value, 'web');
                $registrar->forgetCachedPermissions();
                $roleModel->syncPermissions($permissionNames);
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $registrar->forgetCachedPermissions();
        }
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
