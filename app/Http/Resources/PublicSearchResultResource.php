<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Discovery\DTOs\PublicSearchResultData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PublicSearchResultData
 */
final class PublicSearchResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var PublicSearchResultData $result */
        $result = $this->resource;

        return $result->data;
    }
}
