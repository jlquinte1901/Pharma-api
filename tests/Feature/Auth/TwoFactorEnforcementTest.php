<?php

declare(strict_types=1);

it('requires owners to enable two factor before tenant access', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy', withTwoFactor: false);

    $this->actingAs($owner)
        ->getJson('/api/v1/tenant/organizations')
        ->assertStatus(423)
        ->assertJsonPath('code', 'two_factor_required');

    $this->actingAs($owner)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}")
        ->assertStatus(423)
        ->assertJsonPath('code', 'two_factor_required');

    $this->actingAs(enableTwoFactorForUser($owner))
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.id', $organization->getKey());
});

it('lists the organizations a user belongs to', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');

    $this->actingAs($owner)
        ->getJson('/api/v1/tenant/organizations')
        ->assertOk()
        ->assertJsonPath('data.0.id', $organization->getKey());
});
