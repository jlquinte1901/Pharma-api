<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Tenancy\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Organization
 */
final class AdminOrganizationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'name' => $this->name,
            'status' => $this->status->value,
            'declared_business_name' => $this->declared_business_name,
            'declared_address' => $this->declared_address,
            'declared_phone' => $this->declared_phone,
            'declared_email' => $this->declared_email,
            'branches_count' => (int) ($this->branches_count ?? 0),
            'members_count' => (int) ($this->memberships_count ?? 0),
            'inventory_items_count' => (int) ($this->inventory_items_count ?? 0),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
