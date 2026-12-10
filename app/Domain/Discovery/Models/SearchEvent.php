<?php

declare(strict_types=1);

namespace App\Domain\Discovery\Models;

use App\Domain\Catalog\Models\Medicine;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $query_term
 * @property string|null $medicine_id
 * @property string|null $coarse_grid
 * @property int $result_count
 * @property Carbon|null $created_at
 * @property-read Medicine|null $medicine
 */
#[Fillable(['query_term', 'medicine_id', 'coarse_grid', 'result_count', 'created_at'])]
class SearchEvent extends Model
{
    use HasUuids;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result_count' => 'integer',
            'created_at' => 'datetime',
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
