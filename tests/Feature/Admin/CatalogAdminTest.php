<?php

declare(strict_types=1);

use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineAlias;

it('creates, searches, shows, and updates medicines', function (): void {
    $admin = platformAdmin();

    $payload = [
        'generic_name' => 'Paracetamol',
        'dosage_form' => 'tablet',
        'ingredients' => [
            ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
        ],
        'is_prescription_only' => false,
    ];

    $response = $this->actingAs($admin)
        ->postJson('/api/v1/admin/medicines', $payload)
        ->assertCreated()
        ->assertJsonPath('data.generic_name', 'Paracetamol')
        ->assertJsonPath('data.status', 'active');

    $medicineId = $response->json('data.id');

    $this->actingAs($admin)
        ->postJson('/api/v1/admin/medicines', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('generic_name');

    $this->actingAs($admin)
        ->getJson('/api/v1/admin/medicines?search=Paracetamol')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $medicineId);

    $this->actingAs($admin)
        ->getJson("/api/v1/admin/medicines/{$medicineId}")
        ->assertOk()
        ->assertJsonPath('data.id', $medicineId);

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/medicines/{$medicineId}", [
            'status' => 'deprecated',
            'is_prescription_only' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'deprecated')
        ->assertJsonPath('data.is_prescription_only', true);
});

it('rejects duplicate medicine edits', function (): void {
    $admin = platformAdmin();

    medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $ibuprofen = medicineFor('Ibuprofen', 'tablet', [
        ['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg'],
    ], false);

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/medicines/{$ibuprofen->getKey()}", [
            'generic_name' => 'Paracetamol',
            'ingredients' => [
                ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
            ],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('generic_name');
});

it('creates, lists, and updates medicine products', function (): void {
    $admin = platformAdmin();
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $response = $this->actingAs($admin)
        ->postJson("/api/v1/admin/medicines/{$medicine->getKey()}/products", [
            'brand_name' => 'Biogesic',
            'manufacturer' => 'GSK',
            'pack_size' => 10,
            'pack_unit' => 'tablet',
            'barcode' => '480000000001',
        ])
        ->assertCreated()
        ->assertJsonPath('data.brand_name', 'Biogesic');

    $productId = $response->json('data.id');

    $this->actingAs($admin)
        ->getJson("/api/v1/admin/products?medicine_id={$medicine->getKey()}&search=Biogesic")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/products/{$productId}", [
            'status' => 'deprecated',
            'barcode' => null,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'deprecated');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'catalog.product_updated',
        'subject_id' => $productId,
    ]);
});

it('reviews pending aliases', function (): void {
    $admin = platformAdmin();
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $alias = MedicineAlias::query()->create([
        'medicine_id' => $medicine->getKey(),
        'alias' => 'Biogesic',
        'normalized_alias' => 'biogesic',
        'status' => AliasStatus::Pending,
        'source' => AliasSource::Pharmacy,
    ]);

    $this->actingAs($admin)
        ->getJson('/api/v1/admin/aliases?status=pending')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.alias', 'Biogesic')
        ->assertJsonPath('data.0.medicine.medicine_id', $medicine->getKey());

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/aliases/{$alias->getKey()}", ['status' => 'approved'])
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'catalog.alias_reviewed',
        'subject_id' => $alias->getKey(),
    ]);
});

it('approves a catalog suggestion into a medicine', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');

    $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/catalog/suggestions", [
            'proposed_name' => 'Cetirizine',
            'strength' => '10 mg',
            'dosage_form' => 'tablet',
            'brand' => 'Zyrtec',
        ])
        ->assertCreated();

    $admin = platformAdmin();

    $suggestion = $this->actingAs($admin)
        ->getJson('/api/v1/admin/catalog-suggestions?status=pending')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->json('data.0');

    $this->actingAs($admin)
        ->postJson("/api/v1/admin/catalog-suggestions/{$suggestion['id']}/resolve", [
            'action' => 'approve',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    $medicine = Medicine::query()->where('generic_name', 'Cetirizine')->firstOrFail();

    expect($medicine->dosage_form)->toBe('tablet')
        ->and($medicine->products()->where('brand_name', 'Zyrtec')->exists())->toBeTrue();

    $this->assertDatabaseHas('catalog_suggestions', [
        'id' => $suggestion['id'],
        'status' => 'approved',
        'resolved_to_medicine_id' => $medicine->getKey(),
    ]);
});

it('rejects and merges catalog suggestions', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $target = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $admin = platformAdmin();

    foreach (['First', 'Second'] as $name) {
        $this->actingAs($owner)
            ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/catalog/suggestions", [
                'proposed_name' => $name,
                'strength' => '5 mg',
                'dosage_form' => 'tablet',
            ])
            ->assertCreated();
    }

    $suggestions = $this->actingAs($admin)
        ->getJson('/api/v1/admin/catalog-suggestions?status=pending')
        ->assertOk()
        ->json('data');

    $this->actingAs($admin)
        ->postJson("/api/v1/admin/catalog-suggestions/{$suggestions[0]['id']}/resolve", [
            'action' => 'reject',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');

    $this->actingAs($admin)
        ->postJson("/api/v1/admin/catalog-suggestions/{$suggestions[1]['id']}/resolve", [
            'action' => 'merge',
            'medicine_id' => $target->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'merged')
        ->assertJsonPath('data.resolved_to_medicine.medicine_id', $target->getKey());
});
