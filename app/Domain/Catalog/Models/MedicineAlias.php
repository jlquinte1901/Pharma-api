<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Enums\AliasStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string|null $medicine_id
 * @property string|null $product_id
 * @property string $alias
 * @property string $normalized_alias
 * @property AliasStatus $status
 * @property AliasSource $source
 * @property-read Medicine|null $medicine
 * @property-read MedicineProduct|null $product
 */
#[Fillable([
    'medicine_id',
    'product_id',
    'alias',
    'normalized_alias',
    'status',
    'source',
])]
class MedicineAlias extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AliasStatus::class,
            'source' => AliasSource::class,
        ];
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * @return BelongsTo<MedicineProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(MedicineProduct::class, 'product_id');
    }
}
