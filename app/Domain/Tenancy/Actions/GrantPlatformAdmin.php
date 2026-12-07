<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Tenancy\Enums\PlatformRole;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class GrantPlatformAdmin
{
    public function handle(User $user): User
    {
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId(PlatformRole::TeamId);
            Role::findOrCreate(PlatformRole::Admin->value, 'web');
            $user->unsetRelation('roles');

            if (! $user->hasRole(PlatformRole::Admin->value)) {
                $user->assignRole(PlatformRole::Admin->value);
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $registrar->forgetCachedPermissions();
        }

        return $user->refresh();
    }
}
