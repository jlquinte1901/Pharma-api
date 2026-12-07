<?php

declare(strict_types=1);

it('suggests medicines by generic name, alias, and brand', function (): void {
    $paracetamol500 = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $paracetamol250 = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 250, 'unit' => 'mg'],
    ], false);
    medicineFor('Ibuprofen', 'tablet', [
        ['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg'],
    ], false);

    productFor($paracetamol500, 'Biogesic', 100, 'tablet');
    aliasFor($paracetamol500, 'Acetaminophen');

    $response = $this->getJson('/api/v1/public/medicines/suggest?q=para')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $results = collect($response->json('data'));
    $fiveHundred = $results->firstWhere('medicine_id', $paracetamol500->getKey());
    $twoFifty = $results->firstWhere('medicine_id', $paracetamol250->getKey());

    expect($fiveHundred)->not->toBeNull()
        ->and($fiveHundred['label'])->toBe('Paracetamol 500 mg tablet')
        ->and($fiveHundred['strength'])->toBe('500 mg')
        ->and($fiveHundred['brands'])->toContain('Biogesic')
        ->and($twoFifty)->not->toBeNull()
        ->and($twoFifty['label'])->toBe('Paracetamol 250 mg tablet');

    $this->getJson('/api/v1/public/medicines/suggest?q=acetaminophen')
        ->assertOk()
        ->assertJsonPath('data.0.medicine_id', $paracetamol500->getKey());

    $this->getJson('/api/v1/public/medicines/suggest?q=biogesic')
        ->assertOk()
        ->assertJsonPath('data.0.medicine_id', $paracetamol500->getKey());

    $this->getJson('/api/v1/public/medicines/suggest?q=para&limit=1')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/public/medicines/suggest?q=p')
        ->assertStatus(422)
        ->assertJsonValidationErrors('q');
});

it('lets tenant members read the catalog and products', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$staff] = tenantWithStaff($organization);

    $paracetamol = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    productFor($paracetamol, 'Biogesic', 100, 'tablet');

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}";

    $this->actingAs($owner)
        ->getJson("{$base}/catalog/medicines?q=paracetamol")
        ->assertOk()
        ->assertJsonPath('data.0.label', 'Paracetamol 500 mg tablet')
        ->assertJsonPath('data.0.products.0.brand_name', 'Biogesic');

    $this->actingAs($staff)
        ->getJson("{$base}/catalog/medicines?q=paracetamol")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($staff)
        ->getJson("{$base}/catalog/products?medicine_id={$paracetamol->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.0.brand_name', 'Biogesic')
        ->assertJsonPath('data.0.pack_label', '100 tablets');

    $this->actingAs($owner)
        ->getJson("{$base}/catalog/products?medicine_id=not-a-uuid")
        ->assertStatus(422)
        ->assertJsonValidationErrors('medicine_id');
});

it('does not expose the catalog to another tenant', function (): void {
    [$organizationA] = tenantWithOwner(null, 'Alpha Pharmacy');
    [, $userB] = tenantWithOwner(null, 'Beta Pharmacy');

    $this->actingAs($userB)
        ->getJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/catalog/medicines?q=paracetamol")
        ->assertNotFound();
});
