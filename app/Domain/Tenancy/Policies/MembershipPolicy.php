<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Policies;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use App\Models\User;

final class MembershipPolicy
{
    public function view(User $user, Membership $membership): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        $actorMembership = $user->memberships()
            ->where('organization_id', $membership->organization_id)
            ->first();

        if ($actorMembership === null) {
            return false;
        }

        return $actorMembership->role === TenantRole::Owner
            || $membership->user_id === $user->getKey();
    }
}
