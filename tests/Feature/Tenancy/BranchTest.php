<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('creates a branch with a pinned location and split hours', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');

    $response = $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches", [
            'name' => 'Alpha - Downtown',
            'address_line_1' => '45 Rizal Street',
            'city_municipality' => 'Cagayan de Oro',
            'province' => 'Misamis Oriental',
            'latitude' => 8.4851,
            'longitude' => 124.6472,
            'location_source' => 'geocoded',
            'hours' => [
                ['day_of_week' => 2, 'opens_at' => '08:00', 'closes_at' => '12:00'],
                ['day_of_week' => 2, 'opens_at' => '13:00', 'closes_at' => '17:00'],
            ],
        ])
        ->assertCreated()
        ->assertJsonPath('data.address.city_municipality', 'Cagayan de Oro')
        ->assertJsonPath('data.location.lat', 8.4851)
        ->assertJsonPath('data.location.lng', 124.6472)
        ->assertJsonCount(2, 'data.hours');

    $branchId = $response->json('data.id');

    $this->actingAs($owner)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branchId}")
        ->assertOk()
        ->assertJsonPath('data.id', $branchId);
});

it('validates branch coordinates and opening hours', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');

    $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches", [
            'name' => 'Alpha - Invalid',
            'address_line_1' => '45 Rizal Street',
            'city_municipality' => 'Cagayan de Oro',
            'province' => 'Misamis Oriental',
            'latitude' => 100,
            'longitude' => 124.6472,
            'location_source' => 'geocoded',
            'hours' => [
                ['day_of_week' => 2, 'opens_at' => '18:00', 'closes_at' => '08:00'],
            ],
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'validation_failed')
        ->assertJsonValidationErrors(['latitude', 'hours.0.closes_at']);
});

it('limits staff to assigned branches and restricts branch management to owners', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$staff] = tenantWithStaff($organization);

    $branch = branchFor($organization, $owner, ['name' => 'Alpha - Main']);
    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches";

    $this->actingAs($staff)
        ->getJson("{$base}/{$branch->getKey()}")
        ->assertForbidden();

    $this->actingAs($staff)
        ->getJson($base)
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $assignment = $this->actingAs($owner)
        ->postJson("{$base}/{$branch->getKey()}/assignments", ['user_id' => $staff->getKey()])
        ->assertCreated()
        ->assertJsonPath('data.user.id', $staff->getKey());

    $this->actingAs($staff)
        ->getJson("{$base}/{$branch->getKey()}")
        ->assertOk();

    $this->actingAs($staff)
        ->getJson($base)
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($staff)
        ->patchJson("{$base}/{$branch->getKey()}", ['name' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($owner)
        ->deleteJson("{$base}/{$branch->getKey()}/assignments/{$assignment->json('data.id')}")
        ->assertNoContent();

    $this->actingAs($staff)
        ->getJson("{$base}/{$branch->getKey()}")
        ->assertForbidden();
});

it('denies cross-tenant branch access and cross-tenant staff assignment', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$organizationB, $ownerB] = tenantWithOwner(null, 'Beta Pharmacy');
    [$staffB] = tenantWithStaff($organizationB);

    $branchA = branchFor($organizationA, $ownerA, ['name' => 'Alpha - Main']);
    $branchB = branchFor($organizationB, $ownerB, ['name' => 'Beta - Main']);

    $this->actingAs($ownerA)
        ->getJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/branches/{$branchB->getKey()}")
        ->assertNotFound();

    $this->actingAs($ownerA)
        ->postJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/branches/{$branchA->getKey()}/assignments", [
            'user_id' => $staffB->getKey(),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('user_id');
});

it('allows a platform admin to suspend a branch', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $admin = platformAdmin();
    $branch = branchFor($organization, $owner);

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/branches/{$branch->getKey()}/status", ['status' => 'suspended'])
        ->assertOk()
        ->assertJsonPath('data.status', 'suspended');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'branch.status_changed',
        'subject_id' => $branch->getKey(),
    ]);
});

it('resets location verification when a pin moves but keeps it on metadata edits', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $admin = platformAdmin();
    $branch = branchFor($organization, $owner);

    $this->actingAs($admin)
        ->postJson("/api/v1/admin/branches/{$branch->getKey()}/verify-location")
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'verified');

    $this->actingAs($owner)
        ->patchJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}", [
            'name' => 'Alpha - Renamed',
        ])
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'verified');

    $this->actingAs($owner)
        ->patchJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}", [
            'latitude' => 8.5000,
            'longitude' => 124.7000,
            'location_source' => 'pin_adjusted',
        ])
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'declared');

    $location = DB::selectOne(
        'SELECT ST_Y(location::geometry) AS latitude, ST_X(location::geometry) AS longitude FROM pharmacy_branches WHERE id = ?',
        [$branch->getKey()],
    );

    expect((float) $location->latitude)->toEqualWithDelta(8.5, 0.000001)
        ->and((float) $location->longitude)->toEqualWithDelta(124.7, 0.000001);
});
