<?php

declare(strict_types=1);

use App\Domain\Discovery\Models\SearchEvent;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Models\Invitation;
use App\Notifications\StaleStockReminderNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

it('reconciles published listings and removes orphan listings', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Ops Pharmacy');
    $branch = branchFor($organization, $owner);
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $keptListing = publishedListingFor($branch, $owner, $medicine, 10, 5, now());
    $unpublishedListing = publishedListingFor($branch, $owner, $medicine, 10, 5, now());
    $orphanListing = publishedListingFor($branch, $owner, $medicine, 10, 5, now());

    $orphanItem = InventoryItem::query()->findOrFail($orphanListing->inventory_item_id);
    $orphanItem->delete();

    $unpublishedItem = InventoryItem::query()->findOrFail($unpublishedListing->inventory_item_id);
    $unpublishedItem->update(['is_published' => false]);

    $this->artisan('listings:reconcile')->assertExitCode(0);

    expect(PublicListing::query()->whereKey($keptListing->getKey())->exists())->toBeTrue()
        ->and(PublicListing::query()->whereKey($unpublishedListing->getKey())->exists())->toBeFalse()
        ->and(PublicListing::query()->whereKey($orphanListing->getKey())->exists())->toBeFalse();
});

it('sends stale stock reminders to owners', function (): void {
    Notification::fake();

    [$organization, $owner] = tenantWithOwner(null, 'Ops Pharmacy');
    $branch = branchFor($organization, $owner);
    $item = inventoryItemFor($branch, $owner, ['quantity' => 10]);
    InventoryItem::query()->whereKey($item->getKey())->update([
        'last_stock_confirmed_at' => now()->subDays(9),
    ]);

    $this->artisan('stock:remind-stale')->assertExitCode(0);

    Notification::assertSentTo($owner, StaleStockReminderNotification::class);
});

it('prunes expired invitations, search events, and audit logs', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Ops Pharmacy');
    $branch = branchFor($organization, $owner);

    $invitation = Invitation::query()->create([
        'organization_id' => $organization->getKey(),
        'email' => 'expired@example.com',
        'role' => 'staff',
        'branch_ids' => [$branch->getKey()],
        'token_hash' => hash('sha256', 'expired-token'),
        'expires_at' => now()->subDays(60),
        'invited_by' => $owner->getKey(),
    ]);

    $searchEvent = SearchEvent::query()->create([
        'query_term' => 'expired search',
        'coarse_grid' => '8.49,124.65',
        'result_count' => 0,
        'created_at' => now()->subDays(60),
    ]);

    $oldAuditId = (string) Str::uuid();
    DB::table('audit_logs')->insert([
        'id' => $oldAuditId,
        'action' => 'old.audit',
        'created_at' => now()->subDays(500),
    ]);

    $recentAuditId = (string) Str::uuid();
    DB::table('audit_logs')->insert([
        'id' => $recentAuditId,
        'action' => 'recent.audit',
        'created_at' => now()->subDays(10),
    ]);

    $this->artisan('data:prune')->assertExitCode(0);

    $this->assertDatabaseMissing('invitations', ['id' => $invitation->getKey()]);
    $this->assertDatabaseMissing('search_events', ['id' => $searchEvent->getKey()]);
    $this->assertDatabaseMissing('audit_logs', ['id' => $oldAuditId]);
    $this->assertDatabaseHas('audit_logs', ['id' => $recentAuditId]);
});
