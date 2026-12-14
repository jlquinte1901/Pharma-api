<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Tenancy\Models\Membership;
use App\Http\Resources\MeResource;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

final class MeController
{
    public function __invoke(Request $request): MeResource
    {
        /** @var User $user */
        $user = $request->user();

        // /auth/me intentionally lists every organization the user belongs to.
        // It runs outside tenant middleware, so the membership global scope must
        // not be allowed to hide organizations when a context happens to be set.
        $memberships = $user->memberships()
            ->withoutGlobalScope('organization')
            ->with(['organization', 'branchAssignments'])
            ->orderBy('created_at')
            ->get();

        $permissionsByMembership = [];
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            foreach ($memberships as $membership) {
                /** @var Membership $membership */
                $registrar->setPermissionsTeamId($membership->organization_id);
                $user->unsetRelation('roles')->unsetRelation('permissions');

                $permissionsByMembership[$membership->getKey()] = $user->getAllPermissions()
                    ->pluck('name')
                    ->map(fn (mixed $permission): string => (string) $permission)
                    ->sort()
                    ->values()
                    ->all();
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        return new MeResource(
            $user->setRelation('memberships', $memberships),
            $permissionsByMembership,
        );
    }
}
