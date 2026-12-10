<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Imports\Models\InventoryImportRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InventoryImportRow
 */
final class ImportRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'row_number' => $this->row_number,
            'action' => $this->action->value,
            'match_status' => $this->match_status->value,
            'raw_data' => $this->raw_data,
            'normalized_data' => $this->normalized_data,
            'match_candidates' => $this->match_candidates,
            'medicine' => $this->medicine !== null
                ? [
                    'id' => $this->medicine->getKey(),
                    'generic_name' => $this->medicine->generic_name,
                    'dosage_form' => $this->medicine->dosage_form,
                ]
                : null,
            'product' => $this->product !== null
                ? [
                    'id' => $this->product->getKey(),
                    'brand_name' => $this->product->brand_name,
                ]
                : null,
            'inventory_item_id' => $this->inventory_item_id,
            'error_code' => $this->error_code,
            'error_message' => $this->error_message,
        ];
    }
}
