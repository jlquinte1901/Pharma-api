<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Tenancy\Models\BranchAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BranchAssignment
 */
final class BranchAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'branch' => new BranchSummaryResource($this->branch),
            'user' => new UserSummaryResource($this->user),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
