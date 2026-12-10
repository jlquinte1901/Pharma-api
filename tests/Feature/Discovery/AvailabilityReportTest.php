<?php

declare(strict_types=1);

it('stores an anonymized availability report without changing stock', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Report Pharmacy');
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $branch = branchFor($organization, $owner, ['name' => 'Report Branch']);
    $listing = publishedListingFor($branch, $owner, $medicine, 100, 20, now());

    $this->withHeader('X-Reporter-Token', 'secret-reporter-token')
        ->postJson('/api/v1/public/availability-reports', [
            'public_listing_id' => $listing->getKey(),
            'reason' => 'out_of_stock',
            'note' => 'Empty shelf when I visited.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.reason', 'out_of_stock');

    $this->assertDatabaseHas('availability_reports', [
        'public_listing_id' => $listing->getKey(),
        'branch_id' => $branch->getKey(),
        'reason' => 'out_of_stock',
        'status' => 'open',
        'reporter_token_hash' => hash('sha256', 'secret-reporter-token'),
    ]);

    expect($listing->refresh()->availability->value)->toBe('in_stock');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'public.availability_reported',
    ]);

    $this->assertDatabaseMissing('availability_reports', [
        'reporter_token_hash' => 'secret-reporter-token',
    ]);
});

it('validates availability report reasons', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Report Pharmacy');
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $branch = branchFor($organization, $owner, ['name' => 'Report Branch']);
    $listing = publishedListingFor($branch, $owner, $medicine, 100, 20, now());

    $this->postJson('/api/v1/public/availability-reports', [
        'public_listing_id' => $listing->getKey(),
        'reason' => 'not-a-reason',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');
});

it('throttles availability reports by reporter token', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Report Pharmacy');
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $branch = branchFor($organization, $owner, ['name' => 'Report Branch']);
    $listing = publishedListingFor($branch, $owner, $medicine, 100, 20, now());

    $token = 'throttled-reporter-token';

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->withHeader('X-Reporter-Token', $token)
            ->postJson('/api/v1/public/availability-reports', [
                'public_listing_id' => $listing->getKey(),
                'reason' => 'wrong_info',
            ])
            ->assertCreated();
    }

    $this->withHeader('X-Reporter-Token', $token)
        ->postJson('/api/v1/public/availability-reports', [
            'public_listing_id' => $listing->getKey(),
            'reason' => 'wrong_info',
        ])
        ->assertStatus(429)
        ->assertJsonPath('code', 'rate_limited');
});
