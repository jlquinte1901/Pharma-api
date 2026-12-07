<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\MedicineStatus;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $generic_name
 * @property string $normalized_name
 * @property string $dosage_form
 * @property string $fingerprint
 * @property MedicineStatus $status
 * @property bool|null $is_prescription_only
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, MedicineIngredient> $ingredients
 * @property-read Collection<int, MedicineProduct> $products
 * @property-read Collection<int, MedicineAlias> $aliases
 */
#[Fillable([
    'generic_name',
    'normalized_name',
    'dosage_form',
    'fingerprint',
    'status',
    'is_prescription_only',
])]
class Medicine extends Model
{
    /** @use HasFactory<MedicineFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MedicineStatus::class,
            'is_prescription_only' => 'boolean',
        ];
    }

    /**
     * @return HasMany<MedicineIngredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(MedicineIngredient::class);
    }

    /**
     * @return HasMany<MedicineProduct, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(MedicineProduct::class);
    }

    /**
     * @return HasMany<MedicineAlias, $this>
     */
    public function aliases(): HasMany
    {
        return $this->hasMany(MedicineAlias::class);
    }

    protected static function newFactory(): MedicineFactory
    {
        return MedicineFactory::new();
    }
}
