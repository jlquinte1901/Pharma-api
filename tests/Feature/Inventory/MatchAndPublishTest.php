<?php

declare(strict_types=1);

use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Actions\AssignStaffToBranch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('manually matches an inventory item to a medicine and product', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $product = productFor($medicine, 'Biogesic', 100, 'tablet');
    $otherMedicine = medicineFor('Ibuprofen', 'tablet', [
        ['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg'],
    ], false);
    $otherProduct = productFor($otherMedicine, 'Medicol', 100, 'tablet');

    $item = inventoryItemFor($branch, $owner, [
        'local_name' => 'Biogesic 500mg tab',
        'quantity' => 20,
        'price' => '3.00',
    ]);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/{$item->getKey()}";

    $this->actingAs($owner)
        ->getJson("{$base}/match-candidates?q=paracetamol")
        ->assertOk()
        ->assertJsonPath('data.0.medicine_id', $medicine->getKey())
        ->assertJsonStructure(['data' => [['medicine_id', 'product_id', 'label', 'score']]]);

    $this->actingAs($owner)
        ->putJson("{$base}/match", [
            'medicine_id' => $medicine->getKey(),
            'product_id' => $otherProduct->getKey(),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('product_id');

    $this->actingAs($owner)
        ->putJson("{$base}/match", [
            'medicine_id' => $medicine->getKey(),
            'product_id' => $product->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('data.match_status', 'confirmed')
        ->assertJsonPath('data.medicine.id', $medicine->getKey())
        ->assertJsonPath('data.product.brand_name', 'Biogesic');
});

it('publishes only matched items and keeps the public listing quantity-free', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    productFor($medicine, 'Biogesic', 100, 'tablet');

    $item = inventoryItemFor($branch, $owner, [
        'quantity' => 20,
        'price' => '3.00',
        'low_stock_threshold' => 5,
    ]);
    $unmatched = inventoryItemFor($branch, $owner, ['quantity' => 5]);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory";

    $this->actingAs($owner)
        ->postJson("{$base}/bulk-publish", ['item_ids' => [$unmatched->getKey()]])
        ->assertStatus(422)
        ->assertJsonPath('code', 'inventory_not_matched');

    expect(PublicListing::query()->count())->toBe(0);

    $this->actingAs($owner)
        ->putJson("{$base}/{$item->getKey()}/match", ['medicine_id' => $medicine->getKey()])
        ->assertOk();

    $this->actingAs($owner)
        ->postJson("{$base}/bulk-publish", ['item_ids' => [$item->getKey()]])
        ->assertOk()
        ->assertJsonPath('data.0.is_published', true);

    $listing = PublicListing::query()->where('inventory_item_id', $item->getKey())->firstOrFail();

    expect($listing->availability->value)->toBe('in_stock')
        ->and($listing->price)->toBe('3.00')
        ->and($listing->last_stock_confirmed_at)->not->toBeNull()
        ->and(Schema::hasColumn('public_listings', 'quantity'))->toBeFalse();
});

it('refreshes listing availability without refreshing freshness on price edits', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $item = inventoryItemFor($branch, $owner, [
        'quantity' => 20,
        'price' => '3.00',
        'low_stock_threshold' => 5,
    ]);
    $item->update(['medicine_id' => $medicine->getKey(), 'match_status' => 'confirmed']);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/{$item->getKey()}";

    $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/bulk-publish", [
            'item_ids' => [$item->getKey()],
        ])
        ->assertOk();

    $listing = PublicListing::query()->where('inventory_item_id', $item->getKey())->firstOrFail();
    $confirmedAt = $listing->last_stock_confirmed_at;

    Carbon::setTestNow(now()->addMinutes(5));

    $this->actingAs($owner)
        ->postJson("{$base}/adjustments", ['type' => 'sale_adjustment', 'quantity_delta' => -16])
        ->assertCreated();

    expect($listing->refresh()->availability->value)->toBe('low');

    $listingConfirmedAt = $listing->last_stock_confirmed_at;

    Carbon::setTestNow(now()->addMinutes(10));

    $this->actingAs($owner)
        ->patchJson($base, ['price' => '4.25'])
        ->assertOk();

    $listing->refresh();

    expect($listing->price)->toBe('4.25')
        ->and($listing->last_stock_confirmed_at?->equalTo($listingConfirmedAt))->toBeTrue()
        ->and($listing->last_stock_confirmed_at?->equalTo($confirmedAt))->toBeFalse();
});

it('enforces publish permissions and removes listings on unpublish or archive', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$staff] = tenantWithStaff($organization);
    $branch = branchFor($organization, $owner);
    app(AssignStaffToBranch::class)->handle($branch, $organization, $staff, $owner);

    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $item = inventoryItemFor($branch, $owner, [
        'quantity' => 20,
        'medicine_id' => $medicine->getKey(),
    ]);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory";

    $this->actingAs($staff)
        ->postJson("{$base}/bulk-publish", ['item_ids' => [$item->getKey()]])
        ->assertForbidden();

    $this->actingAs($owner)
        ->postJson("{$base}/bulk-publish", ['item_ids' => [$item->getKey()]])
        ->assertOk();

    expect(PublicListing::query()->count())->toBe(1);

    $this->actingAs($owner)
        ->postJson("{$base}/bulk-unpublish", ['item_ids' => [$item->getKey()]])
        ->assertOk()
        ->assertJsonPath('data.0.is_published', false);

    expect(PublicListing::query()->count())->toBe(0);

    $this->actingAs($owner)
        ->postJson("{$base}/bulk-publish", ['item_ids' => [$item->getKey()]])
        ->assertOk();

    $this->actingAs($owner)
        ->deleteJson("{$base}/{$item->getKey()}")
        ->assertNoContent();

    expect(PublicListing::query()->count())->toBe(0);
    $this->assertSoftDeleted('inventory_items', ['id' => $item->getKey()]);
});
