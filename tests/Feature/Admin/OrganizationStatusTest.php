<?php

declare(strict_types=1);

it('requires a platform admin with two factor to change organization status', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $withoutTwoFactor = platformAdmin(withTwoFactor: false);

    $this->actingAs($owner)
        ->patchJson("/api/v1/admin/organizations/{$organization->getKey()}/status", ['status' => 'suspended'])
        ->assertForbidden();

    $this->actingAs($withoutTwoFactor)
        ->patchJson("/api/v1/admin/organizations/{$organization->getKey()}/status", ['status' => 'suspended'])
        ->assertStatus(423)
        ->assertJsonPath('code', 'two_factor_required');

    $admin = platformAdmin();

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/organizations/{$organization->getKey()}/status", ['status' => 'suspended'])
        ->assertOk()
        ->assertJsonPath('data.status', 'suspended');

    $this->actingAs($admin)
        ->patchJson("/api/v1/admin/organizations/{$organization->getKey()}/status", ['status' => 'active'])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'organization.status_changed',
        'subject_id' => $organization->getKey(),
    ]);
});
