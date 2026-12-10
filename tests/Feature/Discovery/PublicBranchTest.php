<?php

declare(strict_types=1);

use App\Domain\Tenancy\Models\Organization;
use Illuminate\Support\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('returns nearby branches ordered by distance with public-only fields', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Nearby Pharmacy');

    $center = branchFor($organization, $owner, [
        'name' => 'Center',
        'latitude' => 8.4851,
        'longitude' => 124.6472,
    ]);
    $near = branchFor($organization, $owner, [
        'name' => 'Near',
        'latitude' => 8.4951,
        'longitude' => 124.6472,
    ]);
    branchFor($organization, $owner, [
        'name' => 'Far',
        'latitude' => 8.6000,
        'longitude' => 124.6472,
    ]);

    $response = $this->getJson('/api/v1/public/branches/nearby?lat=8.4851&lng=124.6472&radius_km=5')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $center->getKey())
        ->assertJsonPath('data.1.id', $near->getKey())
        ->assertJsonPath('data.0.distance_km', 0)
        ->assertJsonStructure([
            'data' => [[
                'id', 'name', 'organization_name', 'address', 'location',
                'phone', 'location_verification', 'hours', 'is_open_now', 'distance_km',
            ]],
            'generated_at',
            'disclaimer',
        ]);

    expect(json_encode($response->json()))->not->toContain('"quantity"');
});

it('computes is_open_now from branch hours', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Manila'));

    [$organization, $owner] = tenantWithOwner(null, 'Hours Pharmacy');

    $open = branchFor($organization, $owner, [
        'name' => 'Open',
        'hours' => [
            ['day_of_week' => 4, 'opens_at' => '08:00', 'closes_at' => '18:00'],
        ],
    ]);
    $closed = branchFor($organization, $owner, [
        'name' => 'Closed',
        'hours' => [
            ['day_of_week' => 4, 'opens_at' => '20:00', 'closes_at' => '22:00'],
        ],
    ]);

    $this->getJson("/api/v1/public/branches/{$open->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.is_open_now', true);

    $this->getJson("/api/v1/public/branches/{$closed->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.is_open_now', false);
});

it('includes a medicine listing in branch detail without exposing quantities', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Detail Pharmacy');
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $branch = branchFor($organization, $owner, [
        'name' => 'Detail Branch',
        'latitude' => 8.4851,
        'longitude' => 124.6472,
    ]);
    $otherBranch = branchFor($organization, $owner, [
        'name' => 'No Listing Branch',
        'latitude' => 8.4900,
        'longitude' => 124.6500,
    ]);

    publishedListingFor($branch, $owner, $medicine, 100, 20, now());

    $response = $this->getJson("/api/v1/public/branches/{$branch->getKey()}?medicine_id={$medicine->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.medicine.id', $medicine->getKey())
        ->assertJsonPath('data.availability', 'in_stock')
        ->assertJsonPath('data.freshness', 'fresh')
        ->assertJsonPath('data.listing.availability', 'in_stock');

    expect(json_encode($response->json()))->not->toContain('"quantity"');

    $this->getJson("/api/v1/public/branches/{$otherBranch->getKey()}?medicine_id={$medicine->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.availability', 'not_listed')
        ->assertJsonPath('data.freshness', null)
        ->assertJsonPath('data.listing', null);
});

it('hides suspended branches from public detail', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Suspended Detail Pharmacy');
    $branch = branchFor($organization, $owner, ['name' => 'Suspended Branch']);

    Organization::query()
        ->whereKey($organization->getKey())
        ->update(['status' => 'suspended']);

    $this->getJson("/api/v1/public/branches/{$branch->getKey()}")->assertNotFound();
});
