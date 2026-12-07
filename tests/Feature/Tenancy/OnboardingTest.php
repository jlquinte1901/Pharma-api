<?php

declare(strict_types=1);

use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('onboards an owner through registration, activation, 2FA, and branch pinning', function (): void {
    $register = $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/register', [
            'name' => 'Ana Reyes',
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'organization_name' => 'Reyes Pharmacy',
        ])
        ->assertCreated();

    $owner = User::query()->where('email', 'ana@example.com')->firstOrFail();
    $organization = Organization::query()->where('name', 'Reyes Pharmacy')->firstOrFail();

    $this->assertAuthenticatedAs($owner);

    // Owners must complete 2FA before using tenant endpoints.
    $this->actingAs($owner)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}")
        ->assertStatus(423)
        ->assertJsonPath('code', 'two_factor_required');

    $owner = enableTwoFactorForUser($owner);
    $admin = platformAdmin();

    // Activation requires the owner's email to be verified.
    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/organizations/{$organization->getKey()}/status", ['status' => 'active'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'organization_not_activatable');

    $owner->markEmailAsVerified();
    $owner->refresh();

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/organizations/{$organization->getKey()}/status", ['status' => 'active'])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    $branchResponse = $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches", [
            'name' => 'Reyes Pharmacy - Divisoria',
            'address_line_1' => '123 Main Street',
            'barangay' => 'Barangay 1',
            'city_municipality' => 'Cagayan de Oro',
            'province' => 'Misamis Oriental',
            'postal_code' => '9000',
            'phone' => '+639171234567',
            'latitude' => 8.4542,
            'longitude' => 124.6319,
            'location_source' => 'pin_adjusted',
            'hours' => [
                ['day_of_week' => 1, 'opens_at' => '08:00', 'closes_at' => '18:00'],
                ['day_of_week' => 1, 'opens_at' => '19:00', 'closes_at' => '21:00'],
                ['day_of_week' => 7, 'is_closed' => true],
            ],
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Reyes Pharmacy - Divisoria')
        ->assertJsonPath('data.verification_status', 'declared')
        ->assertJsonPath('data.location_source', 'pin_adjusted')
        ->assertJsonCount(3, 'data.hours');

    $branchId = $branchResponse->json('data.id');

    expect(Str::isUuid($branchId))->toBeTrue();

    $location = DB::selectOne(
        'SELECT ST_Y(location::geometry) AS latitude, ST_X(location::geometry) AS longitude FROM pharmacy_branches WHERE id = ?',
        [$branchId],
    );

    expect((float) $location->latitude)->toEqualWithDelta(8.4542, 0.000001)
        ->and((float) $location->longitude)->toEqualWithDelta(124.6319, 0.000001);

    $index = DB::selectOne(
        "SELECT indexdef FROM pg_indexes WHERE schemaname = current_schema() AND tablename = 'pharmacy_branches' AND indexname = 'pharmacy_branches_location_gist'",
    );

    expect($index)->not->toBeNull()
        ->and(strtolower((string) $index->indexdef))->toContain('using gist');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'branch.created',
        'subject_id' => $branchId,
    ]);
});
