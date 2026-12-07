<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'branch_id' => function (array $attributes): string {
                return Branch::factory()->create([
                    'organization_id' => $attributes['organization_id'],
                ])->getKey();
            },
            'local_name' => fake()->words(2, true),
            'sku' => fake()->unique()->bothify('SKU-####'),
            'medicine_id' => null,
            'product_id' => null,
            'match_status' => MatchStatus::Unmatched,
            'quantity' => 0,
            'unit' => 'tablet',
            'price' => null,
            'low_stock_threshold' => 10,
            'availability_mode' => AvailabilityMode::Quantity,
            'manual_status' => null,
            'is_published' => false,
            'last_stock_confirmed_at' => now(),
            'not_in_latest_snapshot_at' => null,
        ];
    }
}
