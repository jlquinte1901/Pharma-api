<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Tenancy\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Branch
 */
final class BranchSummaryResource extends JsonResource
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
            'city_municipality' => $this->city_municipality,
            'province' => $this->province,
            'location' => $this->latitude === null || $this->longitude === null
                ? null
                : ['lat' => $this->latitude, 'lng' => $this->longitude],
            'verification_status' => $this->verification_status->value,
        ];
    }
}
