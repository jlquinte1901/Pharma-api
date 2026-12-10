<?php

declare(strict_types=1);

namespace App\Domain\Imports\Models;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Inventory\Models\InventoryItem;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $import_id
 * @property string $organization_id
 * @property int $row_number
 * @property array<string, mixed> $raw_data
 * @property array<string, mixed>|null $normalized_data
 * @property array<int, mixed>|null $match_candidates
 * @property string|null $matched_medicine_id
 * @property string|null $matched_product_id
 * @property MatchStatus $match_status
 * @property ImportRowAction $action
 * @property string|null $error_code
 * @property string|null $error_message
 * @property string|null $inventory_item_id
 * @property-read InventoryImport $import
 * @property-read Medicine|null $medicine
 * @property-read MedicineProduct|null $product
 * @property-read InventoryItem|null $inventoryItem
 */
#[Fillable([
    'import_id',
    'organization_id',
    'row_number',
    'raw_data',
    'normalized_data',
    'match_candidates',
    'matched_medicine_id',
    'matched_product_id',
    'match_status',
    'action',
    'error_code',
    'error_message',
    'inventory_item_id',
])]
class InventoryImportRow extends Model
{
    use BelongsToOrganization, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'raw_data' => 'array',
            'normalized_data' => 'array',
            'match_candidates' => 'array',
            'match_status' => MatchStatus::class,
            'action' => ImportRowAction::class,
        ];
    }

    /**
     * @return BelongsTo<InventoryImport, $this>
     */
    public function import(): BelongsTo
    {
        return $this->belongsTo(InventoryImport::class, 'import_id');
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'matched_medicine_id');
    }

    /**
     * @return BelongsTo<MedicineProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(MedicineProduct::class, 'matched_product_id');
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
