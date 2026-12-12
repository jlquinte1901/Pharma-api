<?php

declare(strict_types=1);

it('lists and shows organizations for platform admins', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Alpha Pharmacy');
    branchFor($organizationA, $ownerA);
    [$organizationB, $ownerB] = tenantWithOwner(null, 'Beta Pharmacy');
    branchFor($organizationB, $ownerB);

    $admin = platformAdmin();

    $this->actingAs($admin)
        ->getJson('/api/v1/admin/organizations?search=Alpha')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Alpha Pharmacy')
        ->assertJsonPath('data.0.branches_count', 1);

    $this->actingAs($admin)
        ->getJson("/api/v1/admin/organizations/{$organizationA->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.id', $organizationA->getKey())
        ->assertJsonPath('data.members_count', 1);
});

it('lists and shows branches with organization context', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branch = branchFor($organization, $owner, ['name' => 'Alpha Main']);
    inventoryItemFor($branch, $owner, ['quantity' => 10]);

    $admin = platformAdmin();

    $this->actingAs($admin)
        ->getJson("/api/v1/admin/branches?organization_id={$organization->getKey()}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Alpha Main')
        ->assertJsonPath('data.0.organization.name', 'Alpha Pharmacy')
        ->assertJsonPath('data.0.inventory_items_count', 1);

    $this->actingAs($admin)
        ->getJson("/api/v1/admin/branches/{$branch->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.id', $branch->getKey());
});

it('requires a platform admin with two factor for the registry', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Alpha Pharmacy');

    $this->actingAs($owner)
        ->getJson('/api/v1/admin/organizations')
        ->assertForbidden();

    $this->actingAs(platformAdmin(withTwoFactor: false))
        ->getJson('/api/v1/admin/organizations')
        ->assertStatus(423)
        ->assertJsonPath('code', 'two_factor_required');

    $this->actingAs(platformAdmin())
        ->getJson("/api/v1/admin/organizations/{$organization->getKey()}")
        ->assertOk();
});
