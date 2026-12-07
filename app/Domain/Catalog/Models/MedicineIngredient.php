<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $medicine_id
 * @property string $ingredient_name
 * @property string $normalized_name
 * @property float $strength_value
 * @property string $strength_unit
 * @property-read Medicine $medicine
 */
#[Fillable([
    'medicine_id',
    'ingredient_name',
    'normalized_name',
    'strength_value',
    'strength_unit',
])]
class MedicineIngredient extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'strength_value' => 'float',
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
