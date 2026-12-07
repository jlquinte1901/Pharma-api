<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $branch_id
 * @property string $local_name
 * @property string|null $sku
 * @property string|null $medicine_id
 * @property string|null $product_id
 * @property MatchStatus $match_status
 * @property int $quantity
 * @property string $unit
 * @property string|null $price
 * @property int|null $low_stock_threshold
 * @property AvailabilityMode $availability_mode
 * @property Availability|null $manual_status
 * @property bool $is_published
 * @property Carbon|null $last_stock_confirmed_at
 * @property Carbon|null $not_in_latest_snapshot_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Organization $organization
 * @property-read Branch $branch
 * @property-read Medicine|null $medicine
 * @property-read MedicineProduct|null $product
 * @property-read Collection<int, StockMovement> $movements
 * @property-read PublicListing|null $publicListing
 */
#[Fillable([
    'organization_id',
    'branch_id',
    'local_name',
    'sku',
    'medicine_id',
    'product_id',
    'match_status',
    'quantity',
    'unit',
    'price',
    'low_stock_threshold',
    'availability_mode',
    'manual_status',
    'is_published',
    'last_stock_confirmed_at',
    'not_in_latest_snapshot_at',
])]
class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use BelongsToOrganization, HasFactory, HasUuids, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'match_status' => MatchStatus::class,
            'quantity' => 'integer',
            'price' => 'decimal:2',
            'low_stock_threshold' => 'integer',
            'availability_mode' => AvailabilityMode::class,
            'manual_status' => Availability::class,
            'is_published' => 'boolean',
            'last_stock_confirmed_at' => 'datetime',
            'not_in_latest_snapshot_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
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

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasOne<PublicListing, $this>
     */
    public function publicListing(): HasOne
    {
        return $this->hasOne(PublicListing::class);
    }

    protected static function newFactory(): InventoryItemFactory
    {
        return InventoryItemFactory::new();
    }
}
