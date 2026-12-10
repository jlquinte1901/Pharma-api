<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Imports\Models\ImportTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ImportTemplate
 */
final class ImportTemplateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'name' => $this->name,
            'branch_id' => $this->branch_id,
            'column_mapping' => $this->column_mapping,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
