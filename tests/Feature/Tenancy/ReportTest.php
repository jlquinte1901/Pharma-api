<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Inventory\Models\InventoryItem;

it('returns tenant-scoped summary and report endpoints', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Report Pharmacy');
    $branch = branchFor($organization, $owner, ['name' => 'Report Branch']);
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $low = inventoryItemFor($branch, $owner, [
        'local_name' => 'Low item',
        'quantity' => 3,
        'low_stock_threshold' => 5,
    ]);
    $out = inventoryItemFor($branch, $owner, [
        'local_name' => 'Out item',
        'quantity' => 0,
        'low_stock_threshold' => 5,
    ]);
    $stale = inventoryItemFor($branch, $owner, [
        'local_name' => 'Stale item',
        'quantity' => 10,
        'low_stock_threshold' => 5,
    ]);
    $movementItem = inventoryItemFor($branch, $owner, [
        'local_name' => 'Movement item',
        'quantity' => 20,
        'low_stock_threshold' => 5,
    ]);
    publishedListingFor($branch, $owner, $medicine, 10, 5, now());

    InventoryItem::query()->whereKey($out->getKey())->update(['last_stock_confirmed_at' => now()]);
    InventoryItem::query()->whereKey($stale->getKey())->update(['last_stock_confirmed_at' => now()->subDays(9)]);

    $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/{$movementItem->getKey()}/adjustments", [
            'type' => 'receipt',
            'quantity_delta' => 5,
        ])
        ->assertCreated();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}";

    $summary = $this->actingAs($owner)
        ->getJson("{$base}/reports/summary")
        ->assertOk()
        ->assertJsonPath('data.items', 5)
        ->assertJsonPath('data.published_items', 1)
        ->assertJsonPath('data.low_stock_items', 1)
        ->assertJsonPath('data.out_of_stock_items', 1)
        ->assertJsonPath('data.stale_items', 1)
        ->assertJsonPath('data.branches', 1)
        ->assertJsonPath('data.members', 1);

    expect($summary->json('data.movements_today'))->toBeGreaterThanOrEqual(1);

    $this->actingAs($owner)
        ->getJson("{$base}/reports/low-stock")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $low->getKey())
        ->assertJsonPath('data.0.branch.id', $branch->getKey());

    $this->actingAs($owner)
        ->getJson("{$base}/reports/stale-items")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $stale->getKey());

    $movements = $this->actingAs($owner)
        ->getJson("{$base}/reports/movements")
        ->assertOk();

    expect(collect($movements->json('data'))->contains(
        fn (array $movement): bool => $movement['item']['id'] === $movementItem->getKey()
            && $movement['quantity_delta'] === 5,
    ))->toBeTrue();

    $this->actingAs($owner)
        ->getJson("{$base}/reports/staff-activity")
        ->assertOk()
        ->assertJsonStructure(['data' => [[
            'id', 'action', 'actor', 'subject_type', 'subject_id', 'before', 'after', 'created_at',
        ]]]);

    $this->actingAs($owner)
        ->getJson("{$base}/audit-logs")
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'action', 'actor', 'created_at']]]);
});

it('never leaks reports across tenants', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Report Pharmacy A');
    $branchA = branchFor($organizationA, $ownerA);
    inventoryItemFor($branchA, $ownerA, ['quantity' => 5, 'low_stock_threshold' => 10]);

    [$organizationB, $ownerB] = tenantWithOwner(null, 'Report Pharmacy B');
    $branchB = branchFor($organizationB, $ownerB);
    inventoryItemFor($branchB, $ownerB, ['quantity' => 5, 'low_stock_threshold' => 10]);
    AuditLog::record($ownerB, 'other.tenant.action', null, [], [], $organizationB);

    $this->actingAs($ownerA)
        ->getJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/reports/summary")
        ->assertOk()
        ->assertJsonPath('data.items', 1)
        ->assertJsonPath('data.branches', 1);

    $audit = $this->actingAs($ownerA)
        ->getJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/audit-logs")
        ->assertOk();

    expect(json_encode($audit->json()))->not->toContain('other.tenant.action');

    $this->actingAs($ownerB)
        ->getJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/reports/summary")
        ->assertNotFound();
});

it('forbids staff from viewing reports and audit logs', function (): void {
    [$organization] = tenantWithOwner(null, 'Report Pharmacy');
    [$staff] = tenantWithStaff($organization);

    $this->actingAs($staff)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/reports/summary")
        ->assertForbidden();

    $this->actingAs($staff)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/audit-logs")
        ->assertForbidden();
});
