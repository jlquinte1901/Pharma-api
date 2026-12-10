<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Tenancy\Models\Branch;
use Illuminate\Http\Request;

/**
 * @mixin Branch
 */
final class PublicNearbyBranchResource extends PublicBranchResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Branch $branch */
        $branch = $this->resource;

        return [
            ...parent::toArray($request),
            'distance_km' => round((float) $branch->distance_km, 2),
        ];
    }
}
