<?php

declare(strict_types=1);

namespace App\Domain\Imports\Models;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Tenancy\Models\Organization;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $match_key
 * @property string $normalized_local_name
 * @property string|null $normalized_strength
 * @property string|null $normalized_form
 * @property string $medicine_id
 * @property string|null $product_id
 * @property string|null $created_by
 * @property-read Organization $organization
 * @property-read Medicine $medicine
 * @property-read MedicineProduct|null $product
 */
#[Fillable([
    'organization_id',
    'match_key',
    'normalized_local_name',
    'normalized_strength',
    'normalized_form',
    'medicine_id',
    'product_id',
    'created_by',
])]
class SavedMatch extends Model
{
    use BelongsToOrganization, HasUuids;

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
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
