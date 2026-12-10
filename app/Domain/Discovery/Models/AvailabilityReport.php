<?php

declare(strict_types=1);

namespace App\Domain\Discovery\Models;

use App\Domain\Discovery\Enums\ReportReason;
use App\Domain\Discovery\Enums\ReportStatus;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $branch_id
 * @property string|null $public_listing_id
 * @property string|null $inventory_item_id
 * @property ReportReason $reason
 * @property string|null $note
 * @property ReportStatus $status
 * @property string|null $resolved_by
 * @property string|null $reporter_token_hash
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization $organization
 * @property-read Branch $branch
 * @property-read PublicListing|null $publicListing
 * @property-read InventoryItem|null $inventoryItem
 * @property-read User|null $resolvedBy
 */
#[Fillable([
    'organization_id',
    'branch_id',
    'public_listing_id',
    'inventory_item_id',
    'reason',
    'note',
    'status',
    'resolved_by',
    'reporter_token_hash',
])]
class AvailabilityReport extends Model
{
    use BelongsToOrganization, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => ReportReason::class,
            'status' => ReportStatus::class,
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
     * @return BelongsTo<PublicListing, $this>
     */
    public function publicListing(): BelongsTo
    {
        return $this->belongsTo(PublicListing::class);
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
