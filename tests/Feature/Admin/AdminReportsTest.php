<?php

declare(strict_types=1);

use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Enums\SuggestionStatus;
use App\Domain\Catalog\Models\CatalogSuggestion;
use App\Domain\Catalog\Models\MedicineAlias;
use App\Domain\Discovery\Models\SearchEvent;

it('returns platform summary and data quality reports', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner);

    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    inventoryItemFor($branch, $owner, [
        'local_name' => 'Duplicate item',
        'unit' => 'tablet',
        'medicine_id' => $medicine->getKey(),
    ]);
    inventoryItemFor($branch, $owner, [
        'local_name' => 'Duplicate item',
        'unit' => 'tablet',
        'medicine_id' => $medicine->getKey(),
    ]);
    inventoryItemFor($branch, $owner, [
        'local_name' => 'Unknown item',
        'unit' => 'tablet',
        'quantity' => 0,
    ]);

    MedicineAlias::query()->create([
        'medicine_id' => $medicine->getKey(),
        'alias' => 'Biogesic',
        'normalized_alias' => 'biogesic',
        'status' => AliasStatus::Pending,
        'source' => AliasSource::Pharmacy,
    ]);
    CatalogSuggestion::query()->create([
        'organization_id' => $organization->getKey(),
        'submitted_by' => $owner->getKey(),
        'proposed_data' => ['proposed_name' => 'Cetirizine', 'strength' => '10 mg', 'dosage_form' => 'tablet'],
        'status' => SuggestionStatus::Pending,
    ]);
    SearchEvent::query()->create([
        'query_term' => 'paracetamol',
        'coarse_grid' => '8.49,124.65',
        'result_count' => 1,
        'created_at' => now(),
    ]);

    $admin = platformAdmin();

    $this->actingAs($admin)
        ->getJson('/api/v1/admin/reports/summary')
        ->assertOk()
        ->assertJsonPath('data.organizations.total', 1)
        ->assertJsonPath('data.branches.total', 1)
        ->assertJsonPath('data.catalog.medicines', 1)
        ->assertJsonPath('data.catalog.pending_aliases', 1)
        ->assertJsonPath('data.catalog.pending_suggestions', 1)
        ->assertJsonPath('data.inventory.items', 3)
        ->assertJsonPath('data.inventory.unmatched_items', 1)
        ->assertJsonPath('data.discovery.searches_today', 1);

    $this->actingAs($admin)
        ->getJson('/api/v1/admin/reports/data-quality')
        ->assertOk()
        ->assertJsonPath('data.pending_aliases', 1)
        ->assertJsonPath('data.pending_catalog_suggestions', 1)
        ->assertJsonPath('data.unmatched_inventory_items', 1)
        ->assertJsonPath('data.duplicate_inventory_groups', 1)
        ->assertJsonPath('data.duplicates.0.item_count', 2);
});
