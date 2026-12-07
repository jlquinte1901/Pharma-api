<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\BranchHour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Branch
 */
final class BranchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'organization_id' => $this->organization_id,
            'name' => $this->name,
            'status' => $this->status->value,
            'address' => [
                'line_1' => $this->address_line_1,
                'line_2' => $this->address_line_2,
                'barangay' => $this->barangay,
                'city_municipality' => $this->city_municipality,
                'province' => $this->province,
                'postal_code' => $this->postal_code,
                'country' => $this->country,
            ],
            'phone' => $this->phone,
            'location' => $this->latitude === null || $this->longitude === null
                ? null
                : ['lat' => $this->latitude, 'lng' => $this->longitude],
            'location_source' => $this->location_source?->value,
            'location_confirmed_at' => $this->location_confirmed_at?->toIso8601String(),
            'verification_status' => $this->verification_status->value,
            'hours' => $this->hours
                ->sortBy([['day_of_week', 'asc'], ['opens_at', 'asc']])
                ->values()
                ->map(fn (BranchHour $hour): array => [
                    'day_of_week' => $hour->day_of_week,
                    'opens_at' => $hour->opens_at === null ? null : substr($hour->opens_at, 0, 5),
                    'closes_at' => $hour->closes_at === null ? null : substr($hour->closes_at, 0, 5),
                    'is_closed' => $hour->is_closed,
                ])
                ->all(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
