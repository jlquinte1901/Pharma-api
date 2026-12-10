<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Membership
 */
final class MembershipResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'organization' => new OrganizationSummaryResource($this->organization),
            'user' => new UserSummaryResource($this->user),
            'role' => $this->role->value,
            'branch_ids' => $this->role === TenantRole::Owner
                ? null
                : $this->branchAssignments
                    ->where('organization_id', $this->organization_id)
                    ->pluck('branch_id')
                    ->values()
                    ->all(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
