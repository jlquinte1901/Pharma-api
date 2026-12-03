<?php

declare(strict_types=1);

use App\Domain\Tenancy\Models\Membership;
use App\Support\TenantContext;

it('requires authentication for tenant routes', function (): void {
    $this->getJson('/api/v1/tenant/organizations')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'unauthenticated');
});

it('denies a user from another tenant on organization routes', function (): void {
    [$organizationA, $userA] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$organizationB, $userB] = tenantWithOwner(null, 'Beta Pharmacy');

    $this->actingAs($userA)
        ->getJson("/api/v1/tenant/organizations/{$organizationB->getKey()}")
        ->assertNotFound();

    $this->actingAs($userA)
        ->getJson("/api/v1/tenant/organizations/{$organizationA->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.id', $organizationA->getKey());

    $membershipB = Membership::query()
        ->withoutGlobalScope('organization')
        ->where('organization_id', $organizationB->getKey())
        ->where('user_id', $userB->getKey())
        ->firstOrFail();

    // Scoped route bindings must hide a child that does not belong to the route organization.
    $this->actingAs($userA)
        ->getJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/members/{$membershipB->getKey()}")
        ->assertNotFound();
});

it('forbids staff from listing organization members', function (): void {
    [$organization] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$staff] = tenantWithStaff($organization);

    $this->actingAs($staff)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/members")
        ->assertForbidden()
        ->assertJsonPath('code', 'forbidden');
});

it('scopes tenant models to the active organization', function (): void {
    [$organizationA] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$organizationB] = tenantWithOwner(null, 'Beta Pharmacy');

    $all = Membership::query()->withoutGlobalScope('organization')->count();

    expect($all)->toBe(2)
        ->and(withTenantContext($organizationA, fn (): int => Membership::query()->count()))->toBe(1)
        ->and(withTenantContext($organizationB, fn (): int => Membership::query()->count()))->toBe(1)
        ->and(app(TenantContext::class)->hasOrganization())->toBeFalse();
});
