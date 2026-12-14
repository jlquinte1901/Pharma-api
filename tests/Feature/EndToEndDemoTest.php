<?php

declare(strict_types=1);

use App\Domain\Tenancy\Models\Organization;
use App\Models\User;

it('completes the public demo story without exposing quantities', function (): void {
    $medicine = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/register', [
            'name' => 'Demo Owner',
            'email' => 'demo-story@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'organization_name' => 'Story Pharmacy',
        ])
        ->assertCreated();

    $owner = User::query()->where('email', 'demo-story@example.com')->firstOrFail();
    $organization = Organization::query()->where('name', 'Story Pharmacy')->firstOrFail();

    $owner->markEmailAsVerified();
    $owner = enableTwoFactorForUser($owner->refresh());
    $admin = platformAdmin();
    $this->flushSession();

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/organizations/{$organization->getKey()}/status", ['status' => 'active'])
        ->assertOk();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}";

    $branch = $this->actingAs($owner)
        ->postJson("{$base}/branches", [
            'name' => 'Story Pharmacy - Downtown',
            'address_line_1' => '123 Demo Street',
            'city_municipality' => 'Cagayan de Oro',
            'province' => 'Misamis Oriental',
            'postal_code' => '9000',
            'latitude' => 8.4851,
            'longitude' => 124.6472,
            'location_source' => 'pin_adjusted',
            'hours' => [
                ['day_of_week' => 1, 'opens_at' => '08:00', 'closes_at' => '18:00'],
            ],
        ])
        ->assertCreated()
        ->json('data');

    $item = $this->actingAs($owner)
        ->postJson("{$base}/branches/{$branch['id']}/inventory", [
            'local_name' => 'Paracetamol 500 mg tablet',
            'unit' => 'tablet',
            'quantity' => 100,
            'price' => 3.50,
            'low_stock_threshold' => 10,
            'medicine_id' => $medicine->getKey(),
        ])
        ->assertCreated()
        ->assertJsonPath('data.quantity', 100)
        ->json('data');

    $this->actingAs($owner)
        ->postJson("{$base}/branches/{$branch['id']}/inventory/bulk-publish", [
            'item_ids' => [$item['id']],
        ])
        ->assertOk();

    $response = $this->getJson(
        '/api/v1/public/search?q=paracetamol&lat=8.4851&lng=124.6472&radius_km=5',
    )->assertOk()
        ->assertJsonPath('data.0.branch.id', $branch['id'])
        ->assertJsonPath('data.0.availability', 'in_stock')
        ->assertJsonPath('data.0.freshness', 'fresh');

    expect($response->json('data.0.listing'))->not->toBeNull()
        ->and($response->json('data.0.price.amount'))->toBe('3.50')
        ->and(json_encode($response->json()))->not->toContain('"quantity"');
});
