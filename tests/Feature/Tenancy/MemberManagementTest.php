<?php

declare(strict_types=1);

it('updates staff branch assignments', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Member Pharmacy');
    [$staff, $membership] = tenantWithStaff($organization);
    $branchA = branchFor($organization, $owner, ['name' => 'Branch A']);
    $branchB = branchFor($organization, $owner, ['name' => 'Branch B']);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/members/{$membership->getKey()}";

    $this->actingAs($owner)
        ->patchJson($base, ['branch_ids' => [$branchA->getKey()]])
        ->assertOk()
        ->assertJsonPath('data.branch_ids', [$branchA->getKey()]);

    $this->actingAs($staff)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branchA->getKey()}/inventory")
        ->assertOk();

    $this->actingAs($staff)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branchB->getKey()}/inventory")
        ->assertForbidden();

    $this->actingAs($owner)
        ->patchJson($base, ['branch_ids' => [$branchA->getKey(), $branchB->getKey()]])
        ->assertOk();

    $this->actingAs($staff)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branchB->getKey()}/inventory")
        ->assertOk();
});

it('protects the last owner and self-removal', function (): void {
    [$organization, $owner, $membership] = tenantWithOwner(null, 'Member Pharmacy');

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/members/{$membership->getKey()}";

    $this->actingAs($owner)
        ->patchJson($base, ['role' => 'staff', 'branch_ids' => []])
        ->assertStatus(422)
        ->assertJsonValidationErrors('role');

    $this->actingAs($owner)
        ->deleteJson($base)
        ->assertStatus(422)
        ->assertJsonValidationErrors('membership');
});

it('removes a staff member', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Member Pharmacy');
    [$staff, $membership] = tenantWithStaff($organization);

    $this->actingAs($owner)
        ->deleteJson("/api/v1/tenant/organizations/{$organization->getKey()}/members/{$membership->getKey()}")
        ->assertNoContent();

    $this->actingAs($staff)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/branches")
        ->assertNotFound();
});

it('forbids staff from managing members', function (): void {
    [$organization] = tenantWithOwner(null, 'Member Pharmacy');
    [$staff, $staffMembership] = tenantWithStaff($organization);
    [$otherStaff, $otherMembership] = tenantWithStaff($organization);

    $this->actingAs($staff)
        ->patchJson("/api/v1/tenant/organizations/{$organization->getKey()}/members/{$staffMembership->getKey()}", [
            'branch_ids' => [],
        ])
        ->assertForbidden();

    $this->actingAs($staff)
        ->deleteJson("/api/v1/tenant/organizations/{$organization->getKey()}/members/{$otherMembership->getKey()}")
        ->assertForbidden();
});

it('scopes member updates to the organization', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Member Pharmacy A');
    [$organizationB] = tenantWithOwner(null, 'Member Pharmacy B');
    [, $membershipB] = tenantWithStaff($organizationB);

    $this->actingAs($ownerA)
        ->patchJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/members/{$membershipB->getKey()}", [
            'role' => 'staff',
        ])
        ->assertNotFound();
});
