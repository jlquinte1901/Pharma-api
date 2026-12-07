<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $medicine_id
 * @property string $brand_name
 * @property string $normalized_brand_name
 * @property string|null $manufacturer
 * @property int|null $pack_size
 * @property string|null $pack_unit
 * @property string|null $barcode
 * @property ProductStatus $status
 * @property-read Medicine $medicine
 */
#[Fillable([
    'medicine_id',
    'brand_name',
    'normalized_brand_name',
    'manufacturer',
    'pack_size',
    'pack_unit',
    'barcode',
    'status',
])]
class MedicineProduct extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'pack_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
