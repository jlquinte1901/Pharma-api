<?php

declare(strict_types=1);

use App\Models\User;

it('returns memberships, roles, and permissions for the authenticated user', function (): void {
    $user = User::factory()->create();
    [$organizationA] = tenantWithOwner($user, 'Alpha Pharmacy');
    [$organizationB] = tenantWithOwner(null, 'Beta Pharmacy');

    tenantWithStaff($organizationB, $user);

    $response = $this->actingAs($user)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.is_platform_admin', false)
        ->assertJsonCount(2, 'data.memberships');

    $memberships = collect($response->json('data.memberships'));

    $ownerMembership = $memberships->firstWhere('organization.id', $organizationA->getKey());
    $staffMembership = $memberships->firstWhere('organization.id', $organizationB->getKey());

    expect($ownerMembership)->not->toBeNull()
        ->and($ownerMembership['role'])->toBe('owner')
        ->and($ownerMembership['permissions'])->toContain('organization.manage')
        ->and($ownerMembership['permissions'])->toContain('audit.view')
        ->and($ownerMembership['branch_ids'])->toBeNull();

    expect($staffMembership)->not->toBeNull()
        ->and($staffMembership['role'])->toBe('staff')
        ->and($staffMembership['permissions'])->toContain('inventory.view')
        ->and($staffMembership['permissions'])->not->toContain('organization.manage')
        ->and($staffMembership['branch_ids'])->toBe([]);
});
