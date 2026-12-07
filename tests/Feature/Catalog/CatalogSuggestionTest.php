<?php

declare(strict_types=1);

it('submits and lists an organization catalog suggestion', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/catalog/suggestions";

    $response = $this->actingAs($owner)
        ->postJson($base, [
            'proposed_name' => '  Cetirizine  ',
            'strength' => '10 mg',
            'dosage_form' => 'Tab',
            'brand' => 'Zyrtec',
            'notes' => 'Common allergy medicine.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.proposed_data.normalized_name', 'cetirizine')
        ->assertJsonPath('data.proposed_data.dosage_form', 'tablet')
        ->assertJsonPath('data.submitted_by.id', $owner->getKey());

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'catalog.suggestion_submitted',
        'subject_id' => $response->json('data.id'),
    ]);

    $this->actingAs($owner)
        ->getJson($base)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'pending')
        ->assertJsonPath('data.0.proposed_data.proposed_name', 'Cetirizine');
});

it('lets only owners submit and view catalog suggestions', function (): void {
    [$organization] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$staff] = tenantWithStaff($organization);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/catalog/suggestions";

    $this->actingAs($staff)
        ->postJson($base, [
            'proposed_name' => 'Cetirizine',
            'strength' => '10 mg',
            'dosage_form' => 'tablet',
        ])
        ->assertForbidden();

    $this->actingAs($staff)
        ->getJson($base)
        ->assertForbidden();
});

it('validates suggestion submissions and keeps them tenant-scoped', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Alpha Pharmacy');
    [, $userB] = tenantWithOwner(null, 'Beta Pharmacy');

    $baseA = "/api/v1/tenant/organizations/{$organizationA->getKey()}/catalog/suggestions";

    $this->actingAs($ownerA)
        ->postJson($baseA, [
            'strength' => '10 mg',
            'dosage_form' => 'tablet',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('proposed_name');

    $this->actingAs($userB)
        ->getJson($baseA)
        ->assertNotFound();
});
