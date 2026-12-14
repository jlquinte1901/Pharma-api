<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Discovery\Support\BranchOpenStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\BranchHour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Branch
 */
class PublicBranchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Branch $branch */
        $branch = $this->resource;

        $hours = $this->hours
            ->sortBy([['day_of_week', 'asc'], ['opens_at', 'asc']])
            ->values()
            ->map(fn (BranchHour $hour): array => [
                'day_of_week' => $hour->day_of_week,
                'opens_at' => $hour->opens_at === null ? null : (string) substr($hour->opens_at, 0, 5),
                'closes_at' => $hour->closes_at === null ? null : (string) substr($hour->closes_at, 0, 5),
                'is_closed' => $hour->is_closed,
            ])
            ->all();

        $isOpenNow = app(BranchOpenStatus::class)->isOpenNow($branch);

        return [
            'id' => $this->getKey(),
            'name' => $this->name,
            'organization_name' => $this->organization->name,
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
            'location' => $this->latitude === null || $this->longitude === null
                ? null
                : ['lat' => $this->latitude, 'lng' => $this->longitude],
            'phone' => $this->phone,
            'location_verification' => $this->verification_status->value,
            'hours' => $hours,
            'is_open_now' => $isOpenNow === null ? null : (bool) $isOpenNow,
        ];
    }
}
