<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Domain\Inventory\Enums\MovementType;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property string $id
 * @property string $inventory_item_id
 * @property MovementType $type
 * @property int $quantity_delta
 * @property int $quantity_after
 * @property string|null $reason
 * @property string|null $user_id
 * @property string|null $import_id
 * @property Carbon|null $created_at
 * @property-read InventoryItem $inventoryItem
 * @property-read User|null $user
 */
#[Fillable([
    'inventory_item_id',
    'type',
    'quantity_delta',
    'quantity_after',
    'reason',
    'user_id',
    'import_id',
    'created_at',
])]
class StockMovement extends Model
{
    use HasUuids;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'quantity_delta' => 'integer',
            'quantity_after' => 'integer',
            'created_at' => 'datetime',
        ];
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Stock movements are append-only and cannot be updated.');
        });

        static::deleting(function (): never {
            throw new LogicException('Stock movements are append-only and cannot be deleted.');
        });
    }
}
