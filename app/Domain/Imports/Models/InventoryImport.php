<?php

declare(strict_types=1);

namespace App\Domain\Imports\Models;

use App\Domain\Imports\Enums\ImportMode;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $branch_id
 * @property string|null $uploaded_by
 * @property ImportMode $mode
 * @property ImportStatus $status
 * @property string $file_hash
 * @property string $file_path
 * @property string $original_filename
 * @property string|null $mime_type
 * @property int $size_bytes
 * @property array<string, int>|null $column_mapping
 * @property int|null $header_row
 * @property int $total_rows
 * @property int $create_count
 * @property int $update_count
 * @property int $skip_count
 * @property int $reject_count
 * @property array<string, mixed>|null $error_summary
 * @property Carbon|null $approved_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $failure_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization $organization
 * @property-read Branch $branch
 * @property-read User|null $uploader
 * @property-read Collection<int, InventoryImportRow> $rows
 */
#[Fillable([
    'id',
    'organization_id',
    'branch_id',
    'uploaded_by',
    'mode',
    'status',
    'file_hash',
    'file_path',
    'original_filename',
    'mime_type',
    'size_bytes',
    'column_mapping',
    'header_row',
    'total_rows',
    'create_count',
    'update_count',
    'skip_count',
    'reject_count',
    'error_summary',
    'approved_at',
    'completed_at',
    'cancelled_at',
    'failure_message',
])]
class InventoryImport extends Model
{
    use BelongsToOrganization, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => ImportMode::class,
            'status' => ImportStatus::class,
            'column_mapping' => 'array',
            'error_summary' => 'array',
            'size_bytes' => 'integer',
            'header_row' => 'integer',
            'total_rows' => 'integer',
            'create_count' => 'integer',
            'update_count' => 'integer',
            'skip_count' => 'integer',
            'reject_count' => 'integer',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return HasMany<InventoryImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(InventoryImportRow::class, 'import_id');
    }

    /**
     * Alias used by Laravel's scoped route bindings for {row}.
     *
     * @return HasMany<InventoryImportRow, $this>
     */
    public function row(): HasMany
    {
        return $this->rows();
    }

    public function canBeApproved(): bool
    {
        return $this->status === ImportStatus::Previewed
            && $this->reject_count < $this->total_rows;
    }

    /**
     * @return array{create: int, update: int, skip: int, reject: int}
     */
    public function actionCounts(): array
    {
        if (! $this->relationLoaded('rows')) {
            $this->load('rows');
        }

        return [
            'create' => $this->rows->where('action', ImportRowAction::Create)->count(),
            'update' => $this->rows->where('action', ImportRowAction::Update)->count(),
            'skip' => $this->rows->where('action', ImportRowAction::Skip)->count(),
            'reject' => $this->rows->where('action', ImportRowAction::Reject)->count(),
        ];
    }
}
