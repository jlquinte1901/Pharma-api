<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Models;

use App\Domain\Imports\Models\ImportTemplate;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\LocationSource;
use App\Domain\Tenancy\Enums\LocationVerificationStatus;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property BranchStatus $status
 * @property string $address_line_1
 * @property string|null $address_line_2
 * @property string|null $barangay
 * @property string $city_municipality
 * @property string $province
 * @property string|null $postal_code
 * @property string $country
 * @property string|null $phone
 * @property float|null $latitude
 * @property float|null $longitude
 * @property LocationSource|null $location_source
 * @property Carbon|null $location_confirmed_at
 * @property LocationVerificationStatus $verification_status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Organization $organization
 * @property-read Collection<int, BranchHour> $hours
 * @property-read Collection<int, BranchAssignment> $assignments
 * @property-read Collection<int, InventoryItem> $inventoryItems
 * @property-read Collection<int, InventoryItem> $items
 * @property-read float|null $distance_km
 */
#[Fillable([
    'organization_id',
    'name',
    'status',
    'address_line_1',
    'address_line_2',
    'barangay',
    'city_municipality',
    'province',
    'postal_code',
    'country',
    'phone',
    'latitude',
    'longitude',
    'location_source',
    'location_confirmed_at',
    'verification_status',
])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use BelongsToOrganization, HasFactory, HasUuids, SoftDeletes;

    protected $table = 'pharmacy_branches';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BranchStatus::class,
            'location_source' => LocationSource::class,
            'verification_status' => LocationVerificationStatus::class,
            'location_confirmed_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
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
     * @return HasMany<BranchHour, $this>
     */
    public function hours(): HasMany
    {
        return $this->hasMany(BranchHour::class);
    }

    /**
     * @return HasMany<BranchAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(BranchAssignment::class);
    }

    /**
     * @return HasMany<InventoryImport, $this>
     */
    public function imports(): HasMany
    {
        return $this->hasMany(InventoryImport::class);
    }

    /**
     * Alias used by Laravel's scoped route bindings for {import}.
     *
     * @return HasMany<InventoryImport, $this>
     */
    public function import(): HasMany
    {
        return $this->imports();
    }

    /**
     * @return HasMany<ImportTemplate, $this>
     */
    public function importTemplates(): HasMany
    {
        return $this->hasMany(ImportTemplate::class, 'branch_id');
    }

    /**
     * Alias used by Laravel's scoped route bindings for {template}.
     *
     * @return HasMany<ImportTemplate, $this>
     */
    public function templates(): HasMany
    {
        return $this->importTemplates();
    }

    /**
     * @return HasMany<InventoryItem, $this>
     */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /**
     * Alias used by Laravel's scoped route bindings for {item}.
     *
     * @return HasMany<InventoryItem, $this>
     */
    public function items(): HasMany
    {
        return $this->inventoryItems();
    }

    public function isLocationVerified(): bool
    {
        return $this->verification_status === LocationVerificationStatus::Verified;
    }

    protected static function newFactory(): BranchFactory
    {
        return BranchFactory::new();
    }
}
