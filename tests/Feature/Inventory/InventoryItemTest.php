<?php

declare(strict_types=1);

use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Actions\AssignStaffToBranch;
use Illuminate\Support\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('creates inventory and derives availability and freshness', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory";

    $response = $this->actingAs($owner)
        ->postJson($base, [
            'local_name' => 'Biogesic 500mg tablet',
            'sku' => 'BIO-500',
            'unit' => 'tablet',
            'quantity' => 20,
            'price' => '3.50',
            'low_stock_threshold' => 5,
            'availability_mode' => 'quantity',
        ])
        ->assertCreated()
        ->assertJsonPath('data.quantity', 20)
        ->assertJsonPath('data.availability', 'in_stock')
        ->assertJsonPath('data.freshness', 'fresh')
        ->assertJsonPath('data.match_status', 'unmatched')
        ->assertJsonPath('data.price.amount', '3.50')
        ->assertJsonPath('data.price.currency', 'PHP');

    $itemId = $response->json('data.id');

    expect(InventoryItem::query()->findOrFail($itemId)->movements()->count())->toBe(1);
    $this->assertDatabaseHas('stock_movements', [
        'inventory_item_id' => $itemId,
        'type' => 'receipt',
        'quantity_delta' => 20,
        'quantity_after' => 20,
    ]);

    $this->actingAs($owner)
        ->getJson($base)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $itemId);
});

it('does not refresh last_stock_confirmed_at on price edits', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 10, 'price' => '2.00']);
    $before = $item->last_stock_confirmed_at?->copy();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/{$item->getKey()}";

    Carbon::setTestNow(now()->addMinutes(10));

    $this->actingAs($owner)
        ->patchJson($base, ['price' => '5.00'])
        ->assertOk()
        ->assertJsonPath('data.price.amount', '5.00')
        ->assertJsonPath('data.quantity', 10);

    $item->refresh();

    expect($item->price)->toBe('5.00')
        ->and($item->quantity)->toBe(10)
        ->and($item->last_stock_confirmed_at?->equalTo($before))->toBeTrue();

    Carbon::setTestNow();
});

it('derives low stock, out of stock, and manual status availability', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory";

    inventoryItemFor($branch, $owner, [
        'local_name' => 'Low item',
        'quantity' => 5,
        'low_stock_threshold' => 10,
    ]);
    inventoryItemFor($branch, $owner, [
        'local_name' => 'Out item',
        'quantity' => 0,
        'low_stock_threshold' => 10,
    ]);
    inventoryItemFor($branch, $owner, [
        'local_name' => 'Manual low item',
        'availability_mode' => AvailabilityMode::StatusOnly,
        'manual_status' => Availability::Low,
    ]);

    $response = $this->actingAs($owner)->getJson($base)->assertOk();
    $items = collect($response->json('data'))->keyBy('local_name');

    expect($items['Low item']['availability'])->toBe('low')
        ->and($items['Low item']['freshness'])->toBe('fresh')
        ->and($items['Out item']['availability'])->toBe('out_of_stock')
        ->and($items['Out item']['freshness'])->toBe('unknown')
        ->and($items['Manual low item']['availability'])->toBe('low');

    $this->actingAs($owner)
        ->getJson("{$base}?low_stock=true")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('limits staff to assigned branches for inventory operations', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$staff] = tenantWithStaff($organization);
    $branch = branchFor($organization, $owner);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory";

    $this->actingAs($staff)->getJson($base)->assertForbidden();
    $this->actingAs($staff)->postJson($base, [
        'local_name' => 'Blocked item',
        'unit' => 'tablet',
        'quantity' => 1,
    ])->assertForbidden();

    app(AssignStaffToBranch::class)->handle($branch, $organization, $staff, $owner);

    $this->actingAs($staff)
        ->postJson($base, [
            'local_name' => 'Staff item',
            'unit' => 'tablet',
            'quantity' => 3,
        ])
        ->assertCreated();

    $this->actingAs($staff)->getJson($base)->assertOk()->assertJsonCount(1, 'data');
});

it('hides another tenant inventory and scoped item bindings', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$organizationB, $ownerB] = tenantWithOwner(null, 'Beta Pharmacy');

    $branchA = branchFor($organizationA, $ownerA);
    $branchB = branchFor($organizationB, $ownerB);
    $itemB = inventoryItemFor($branchB, $ownerB);

    $this->actingAs($ownerA)
        ->getJson("/api/v1/tenant/organizations/{$organizationB->getKey()}/branches/{$branchB->getKey()}/inventory")
        ->assertNotFound();

    $this->actingAs($ownerA)
        ->getJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/branches/{$branchA->getKey()}/inventory/{$itemB->getKey()}")
        ->assertNotFound();
});
