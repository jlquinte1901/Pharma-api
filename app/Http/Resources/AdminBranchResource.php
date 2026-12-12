<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Tenancy\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Branch
 */
final class AdminBranchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $branch = (new BranchResource($this->resource))->resolve($request);
        $branch['organization'] = (new OrganizationSummaryResource($this->organization))->resolve($request);
        $branch['inventory_items_count'] = (int) ($this->inventory_items_count ?? 0);
        $branch['published_items_count'] = (int) ($this->published_items_count ?? 0);
        $branch['assigned_staff_count'] = (int) ($this->assignments_count ?? 0);

        return $branch;
    }
}
