<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\SuggestionStatus;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\CatalogSuggestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string|null $submitted_by
 * @property array<string, mixed> $proposed_data
 * @property SuggestionStatus $status
 * @property string|null $resolved_by
 * @property string|null $resolved_to_medicine_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization $organization
 * @property-read User|null $submittedBy
 * @property-read User|null $resolvedBy
 * @property-read Medicine|null $resolvedToMedicine
 */
#[Fillable([
    'organization_id',
    'submitted_by',
    'proposed_data',
    'status',
    'resolved_by',
    'resolved_to_medicine_id',
])]
class CatalogSuggestion extends Model
{
    /** @use HasFactory<CatalogSuggestionFactory> */
    use BelongsToOrganization, HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proposed_data' => 'array',
            'status' => SuggestionStatus::class,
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
     * @return BelongsTo<User, $this>
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function resolvedToMedicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'resolved_to_medicine_id');
    }

    protected static function newFactory(): CatalogSuggestionFactory
    {
        return CatalogSuggestionFactory::new();
    }
}
