<?php

declare(strict_types=1);

use App\Domain\Inventory\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('adjusts stock with a locked transaction, ledger entry, and audit record', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 100]);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/{$item->getKey()}";

    $this->actingAs($owner)
        ->postJson("{$base}/adjustments", [
            'type' => 'receipt',
            'quantity_delta' => 50,
            'reason' => 'Delivery INV-1',
        ])
        ->assertCreated()
        ->assertJsonPath('data.movement.type', 'receipt')
        ->assertJsonPath('data.movement.quantity_delta', 50)
        ->assertJsonPath('data.movement.quantity_after', 150)
        ->assertJsonPath('data.item.quantity', 150);

    $item->refresh();

    expect($item->quantity)->toBe(150)
        ->and($item->last_stock_confirmed_at)->not->toBeNull()
        ->and($item->movements()->count())->toBe(2);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'inventory.adjusted',
        'subject_id' => $item->getKey(),
    ]);
});

it('rejects adjustments that would make stock negative without writing a movement', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 10]);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/{$item->getKey()}";

    $movementCount = $item->movements()->count();

    $this->actingAs($owner)
        ->postJson("{$base}/adjustments", [
            'type' => 'sale_adjustment',
            'quantity_delta' => -11,
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'insufficient_stock');

    $item->refresh();

    expect($item->quantity)->toBe(10)
        ->and($item->movements()->count())->toBe($movementCount);
});

it('supports set_quantity adjustments and explicit stock confirmation', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 100]);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/{$item->getKey()}";

    $this->actingAs($owner)
        ->postJson("{$base}/adjustments", [
            'type' => 'correction',
            'set_quantity' => 10,
        ])
        ->assertCreated()
        ->assertJsonPath('data.movement.quantity_delta', -90)
        ->assertJsonPath('data.movement.quantity_after', 10);

    $confirmedAt = $item->refresh()->last_stock_confirmed_at;

    Carbon::setTestNow(now()->addHours(2));

    $this->actingAs($owner)
        ->postJson("{$base}/confirm-stock")
        ->assertOk()
        ->assertJsonPath('data.movement.type', 'confirmation')
        ->assertJsonPath('data.movement.quantity_delta', 0)
        ->assertJsonPath('data.movement.quantity_after', 10)
        ->assertJsonPath('data.item.quantity', 10);

    expect($item->refresh()->last_stock_confirmed_at?->greaterThan($confirmedAt))->toBeTrue();

    $this->actingAs($owner)
        ->getJson("{$base}/movements")
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('makes stock adjustment POSTs idempotent per key and user', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 10]);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/inventory/{$item->getKey()}";
    $key = (string) Str::uuid();

    $first = $this->actingAs($owner)
        ->withHeader('Idempotency-Key', $key)
        ->postJson("{$base}/adjustments", [
            'type' => 'receipt',
            'quantity_delta' => 5,
        ])
        ->assertCreated()
        ->assertJsonPath('data.item.quantity', 15);

    $movementCount = $item->movements()->count();

    $this->actingAs($owner)
        ->withHeader('Idempotency-Key', $key)
        ->postJson("{$base}/adjustments", [
            'type' => 'receipt',
            'quantity_delta' => 5,
        ])
        ->assertCreated()
        ->assertHeader('X-Idempotency-Replayed', 'true')
        ->assertContent($first->getContent());

    expect($item->refresh()->quantity)->toBe(15)
        ->and($item->movements()->count())->toBe($movementCount);

    $this->actingAs($owner)
        ->withHeader('Idempotency-Key', $key)
        ->postJson("{$base}/adjustments", [
            'type' => 'receipt',
            'quantity_delta' => 7,
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'idempotency_key_reused');

    $this->actingAs($owner)
        ->withHeader('Idempotency-Key', 'not-a-uuid')
        ->postJson("{$base}/adjustments", [
            'type' => 'receipt',
            'quantity_delta' => 1,
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'validation_failed');
});

it('keeps stock movements append-only', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 10]);
    $movement = StockMovement::query()->where('inventory_item_id', $item->getKey())->firstOrFail();

    expect(fn () => $movement->update(['reason' => 'tampered']))
        ->toThrow(LogicException::class)
        ->and(fn () => $movement->delete())
        ->toThrow(LogicException::class);
});
