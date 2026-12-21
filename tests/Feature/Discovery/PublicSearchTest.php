<?php

declare(strict_types=1);

use App\Domain\Discovery\Models\SearchEvent;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('ranks public search results through all five tiers and never leaks quantities', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Discovery Pharmacy');
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $centerLat = 8.4851;
    $centerLng = 124.6472;

    $fresh = branchFor($organization, $owner, ['name' => 'Fresh', 'latitude' => $centerLat, 'longitude' => $centerLng]);
    $overdue = branchFor($organization, $owner, ['name' => 'Overdue', 'latitude' => 8.4951, 'longitude' => $centerLng]);
    $unknown = branchFor($organization, $owner, ['name' => 'Unknown', 'latitude' => 8.5051, 'longitude' => $centerLng]);
    $out = branchFor($organization, $owner, ['name' => 'Out', 'latitude' => 8.5151, 'longitude' => $centerLng]);
    $notListed = branchFor($organization, $owner, ['name' => 'Not listed', 'latitude' => 8.5251, 'longitude' => $centerLng]);

    publishedListingFor($fresh, $owner, $medicine, 100, 20, now());
    publishedListingFor($overdue, $owner, $medicine, 100, 20, now()->subDays(3));
    publishedListingFor($unknown, $owner, $medicine, 100, 20, now()->subDays(9));
    publishedListingFor($out, $owner, $medicine, 0, 20, now());

    $response = $this->getJson(
        "/api/v1/public/search?q=paracetamol&lat={$centerLat}&lng={$centerLng}&radius_km=5",
    )
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.rank_tier', 1)
        ->assertJsonPath('data.0.availability', 'in_stock')
        ->assertJsonPath('data.0.freshness', 'fresh')
        ->assertJsonPath('data.1.rank_tier', 2)
        ->assertJsonPath('data.1.freshness', 'overdue')
        ->assertJsonPath('data.2.rank_tier', 3)
        ->assertJsonPath('data.2.freshness', 'unknown')
        ->assertJsonPath('data.3.rank_tier', 4)
        ->assertJsonPath('data.3.availability', 'out_of_stock')
        ->assertJsonPath('data.4.rank_tier', 5)
        ->assertJsonPath('data.4.availability', 'not_listed')
        ->assertJsonPath('data.4.freshness', null)
        ->assertJsonPath('data.4.listing', null)
        ->assertJsonPath('data.4.last_confirmed_at', null)
        ->assertJsonStructure([
            'data' => [[
                'branch' => ['id', 'name', 'organization_name', 'address', 'location', 'hours', 'is_open_now'],
                'medicine' => ['id', 'generic_name', 'label', 'strength', 'dosage_form'],
                'rank_tier',
                'availability',
                'freshness',
                'distance_km',
                'listing',
            ]],
            'generated_at',
            'disclaimer',
        ]);

    $encoded = json_encode($response->json());

    expect($encoded)->not->toContain('"quantity"')
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=30');

    $event = SearchEvent::query()->firstOrFail();

    expect($event->query_term)->toBe('paracetamol')
        ->and($event->coarse_grid)->toBe('8.49,124.65')
        ->and($event->result_count)->toBe(5);
});

it('excludes suspended organizations and branches from public search', function (): void {
    [$activeOrganization, $owner] = tenantWithOwner(null, 'Active Pharmacy');
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $activeBranch = branchFor($activeOrganization, $owner, [
        'name' => 'Active',
        'latitude' => 8.4851,
        'longitude' => 124.6472,
    ]);
    publishedListingFor($activeBranch, $owner, $medicine, 100, 20, now());

    [$suspendedOrganization, $suspendedOwner] = tenantWithOwner(null, 'Suspended Pharmacy');
    $suspendedBranch = branchFor($suspendedOrganization, $suspendedOwner, [
        'name' => 'Suspended',
        'latitude' => 8.4852,
        'longitude' => 124.6472,
    ]);
    publishedListingFor($suspendedBranch, $suspendedOwner, $medicine, 100, 20, now());

    Organization::query()->whereKey($suspendedOrganization->getKey())->update(['status' => 'suspended']);

    $this->getJson('/api/v1/public/search?q=paracetamol&lat=8.4851&lng=124.6472&radius_km=5')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.branch.id', $activeBranch->getKey());
});

it('accepts an area by geocoding it server-side', function (): void {
    config(['services.mapbox.access_token' => 'test-token']);

    [$organization, $owner] = tenantWithOwner(null, 'Discovery Pharmacy');
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $branch = branchFor($organization, $owner, [
        'name' => 'Downtown',
        'latitude' => 8.4851,
        'longitude' => 124.6472,
    ]);
    publishedListingFor($branch, $owner, $medicine, 100, 20, now());

    Http::fake([
        'api.mapbox.com/*' => Http::response([
            'features' => [[
                'id' => 'place.1',
                'place_name' => 'Cagayan de Oro',
                'center' => [124.6472, 8.4851],
                'place_type' => ['place'],
            ]],
        ]),
    ]);

    $this->getJson('/api/v1/public/search?q=paracetamol&area=Cagayan%20de%20Oro&radius_km=5')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.branch.id', $branch->getKey());
});

it('serves a repeated identical search from the database cache without DTO unserialization errors', function (): void {
    config([
        'cache.default' => 'database',
        'cache.serializable_classes' => false,
    ]);
    Cache::store('database')->flush();

    [$organization, $owner] = tenantWithOwner(null, 'Discovery Pharmacy');
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $branch = branchFor($organization, $owner, [
        'name' => 'Cached branch',
        'latitude' => 8.4851,
        'longitude' => 124.6472,
    ]);
    publishedListingFor($branch, $owner, $medicine, 100, 20, now());

    $url = '/api/v1/public/search?q=paracetamol&lat=8.4851&lng=124.6472&radius_km=5';

    $this->getJson($url)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rank_tier', 1)
        ->assertJsonPath('data.0.availability', 'in_stock');

    $this->getJson($url)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.branch.name', 'Cached branch')
        ->assertJsonPath('data.0.rank_tier', 1)
        ->assertJsonPath('data.0.availability', 'in_stock')
        ->assertJsonStructure([
            'data' => [[
                'branch' => ['id', 'name', 'organization_name', 'address', 'location', 'hours', 'is_open_now'],
                'medicine' => ['id', 'generic_name', 'label', 'strength', 'dosage_form'],
                'rank_tier',
                'availability',
                'freshness',
                'distance_km',
                'listing',
                'price',
                'is_open_now',
            ]],
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            'links' => ['first', 'last', 'prev', 'next'],
            'generated_at',
            'disclaimer',
        ]);
});

it('requires a location or area for public search', function (): void {
    $this->getJson('/api/v1/public/search?q=paracetamol')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['area']);
});
