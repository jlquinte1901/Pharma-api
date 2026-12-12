<?php

declare(strict_types=1);

it('updates platform settings and exposes them publicly', function (): void {
    $admin = platformAdmin();

    $this->actingAs($admin)
        ->getJson('/api/v1/admin/settings')
        ->assertOk()
        ->assertJsonPath('data.freshness.fresh_hours', 48)
        ->assertJsonPath('data.radius.max_km', 50);

    $this->actingAs($admin)
        ->patchJson('/api/v1/admin/settings', [
            'freshness' => [
                'fresh_hours' => 24,
                'unknown_after_hours' => 72,
            ],
            'radius' => [
                'options' => [1, 3, 7],
                'max_km' => 30,
            ],
            'disclaimer' => 'Call the pharmacy before visiting.',
        ])
        ->assertOk()
        ->assertJsonPath('data.freshness.fresh_hours', 24)
        ->assertJsonPath('data.radius.options', [1, 3, 7])
        ->assertJsonPath('data.radius.max_km', 30)
        ->assertJsonPath('data.disclaimer', 'Call the pharmacy before visiting.');

    $this->getJson('/api/v1/public/config')
        ->assertOk()
        ->assertJsonPath('data.freshness.fresh_hours', 24)
        ->assertJsonPath('data.freshness.unknown_after_hours', 72)
        ->assertJsonPath('data.radius_options_km', [1, 3, 7])
        ->assertJsonPath('data.max_radius_km', 30)
        ->assertJsonPath('data.disclaimer', 'Call the pharmacy before visiting.');

    $this->getJson('/api/v1/public/search?q=paracetamol&lat=8.45&lng=124.63&radius_km=40')
        ->assertStatus(422)
        ->assertJsonValidationErrors('radius_km');

    $this->assertDatabaseHas('audit_logs', ['action' => 'platform.settings_updated']);
});

it('forbids non-admins from changing platform settings', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');

    $this->actingAs($owner)
        ->patchJson('/api/v1/admin/settings', ['disclaimer' => 'Nope'])
        ->assertForbidden();
});
