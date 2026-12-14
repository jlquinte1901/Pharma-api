<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * @mixin User
 */
final class MeResource extends UserResource
{
    /**
     * @param  array<string, array<int, string>>  $permissionsByMembership
     */
    public function __construct(User $resource, private readonly array $permissionsByMembership)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'memberships' => $this->memberships
                ->map(fn (Membership $membership): array => [
                    'id' => $membership->getKey(),
                    'organization' => new OrganizationSummaryResource($membership->organization),
                    'role' => $membership->role->value,
                    'permissions' => array_map(
                        static fn (mixed $permission): string => (string) $permission,
                        $this->permissionsByMembership[$membership->getKey()] ?? [],
                    ),
                    'branch_ids' => $membership->role === TenantRole::Owner
                        ? null
                        : $membership->branchAssignments
                            ->where('organization_id', $membership->organization_id)
                            ->pluck('branch_id')
                            ->values()
                            ->all(),
                ])
                ->values()
                ->all(),
        ];
    }
}
