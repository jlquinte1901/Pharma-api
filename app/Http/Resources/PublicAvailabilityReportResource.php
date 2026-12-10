<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Discovery\Models\AvailabilityReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AvailabilityReport
 */
final class PublicAvailabilityReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'reason' => $this->reason->value,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
