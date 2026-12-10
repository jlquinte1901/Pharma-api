<?php

declare(strict_types=1);

use App\Domain\Tenancy\Models\Invitation;
use App\Domain\Tenancy\Models\Membership;
use App\Models\User;
use App\Notifications\StaffInvitationNotification;
use Illuminate\Support\Facades\Notification;

it('invites staff and accepts the invitation with branch assignments', function (): void {
    Notification::fake();

    [$organization, $owner] = tenantWithOwner(null, 'Invite Pharmacy');
    $assignedBranch = branchFor($organization, $owner, ['name' => 'Assigned Branch']);
    $otherBranch = branchFor($organization, $owner, ['name' => 'Other Branch']);

    $response = $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations", [
            'email' => 'staff@example.com',
            'role' => 'staff',
            'branch_ids' => [$assignedBranch->getKey()],
        ])
        ->assertCreated()
        ->assertJsonPath('data.email', 'staff@example.com')
        ->assertJsonPath('data.role', 'staff')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.branch_ids', [$assignedBranch->getKey()]);

    $invitation = Invitation::query()->findOrFail($response->json('data.id'));

    expect($invitation->token_hash)->not->toBe('')
        ->and($invitation->token_hash)->not->toBe('staff@example.com');

    $token = null;

    Notification::assertSentOnDemand(
        StaffInvitationNotification::class,
        function (StaffInvitationNotification $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        },
    );

    expect($token)->toBeString();

    $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/accept-invitation', [
            'token' => $token,
            'name' => 'Staff Member',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])
        ->assertOk()
        ->assertJsonPath('data.email', 'staff@example.com');

    $staff = User::query()->where('email', 'staff@example.com')->firstOrFail();
    $membership = Membership::query()
        ->withoutGlobalScope('organization')
        ->where('organization_id', $organization->getKey())
        ->where('user_id', $staff->getKey())
        ->firstOrFail();

    expect($membership->role->value)->toBe('staff')
        ->and($invitation->refresh()->accepted_at)->not->toBeNull();

    $inventoryBase = "/api/v1/tenant/organizations/{$organization->getKey()}/branches";

    $this->actingAs($staff)
        ->getJson("{$inventoryBase}/{$assignedBranch->getKey()}/inventory")
        ->assertOk();

    $this->actingAs($staff)
        ->getJson("{$inventoryBase}/{$otherBranch->getKey()}/inventory")
        ->assertForbidden();
});

it('revokes invitations and rejects reused tokens', function (): void {
    Notification::fake();

    [$organization, $owner] = tenantWithOwner(null, 'Invite Pharmacy');
    $branch = branchFor($organization, $owner);

    $response = $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations", [
            'email' => 'revoked@example.com',
            'role' => 'staff',
            'branch_ids' => [$branch->getKey()],
        ])
        ->assertCreated();

    $token = null;
    Notification::assertSentOnDemand(
        StaffInvitationNotification::class,
        function (StaffInvitationNotification $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        },
    );

    $invitationId = $response->json('data.id');

    $this->actingAs($owner)
        ->deleteJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations/{$invitationId}")
        ->assertNoContent();

    $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/accept-invitation', [
            'token' => $token,
            'name' => 'Revoked User',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('token');
});

it('rejects duplicate invitations and cross-tenant branches', function (): void {
    Notification::fake();

    [$organization, $owner] = tenantWithOwner(null, 'Invite Pharmacy');
    $branch = branchFor($organization, $owner);
    [$organizationB, $ownerB] = tenantWithOwner(null, 'Other Pharmacy');
    $branchB = branchFor($organizationB, $ownerB);

    $payload = [
        'email' => 'staff@example.com',
        'role' => 'staff',
        'branch_ids' => [$branch->getKey()],
    ];

    $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations", $payload)
        ->assertCreated();

    $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations", $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations", [
            'email' => 'other@example.com',
            'role' => 'staff',
            'branch_ids' => [$branchB->getKey()],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('branch_ids.0');
});

it('requires branches for staff invitations', function (): void {
    Notification::fake();

    [$organization, $owner] = tenantWithOwner(null, 'Invite Pharmacy');

    $this->actingAs($owner)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations", [
            'email' => 'staff@example.com',
            'role' => 'staff',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('branch_ids');
});

it('cannot revoke another tenant invitation', function (): void {
    Notification::fake();

    [$organizationA, $ownerA] = tenantWithOwner(null, 'Invite Pharmacy A');
    [$organizationB, $ownerB] = tenantWithOwner(null, 'Invite Pharmacy B');
    $branchB = branchFor($organizationB, $ownerB);

    $invitationId = $this->actingAs($ownerB)
        ->postJson("/api/v1/tenant/organizations/{$organizationB->getKey()}/invitations", [
            'email' => 'staff@example.com',
            'role' => 'staff',
            'branch_ids' => [$branchB->getKey()],
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($ownerA)
        ->deleteJson("/api/v1/tenant/organizations/{$organizationA->getKey()}/invitations/{$invitationId}")
        ->assertNotFound();

    expect(Invitation::query()->findOrFail($invitationId)->revoked_at)->toBeNull();
});

it('forbids staff from managing invitations', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Invite Pharmacy');
    [$staff] = tenantWithStaff($organization);
    $branch = branchFor($organization, $owner);

    $this->actingAs($staff)
        ->getJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations")
        ->assertForbidden();

    $this->actingAs($staff)
        ->postJson("/api/v1/tenant/organizations/{$organization->getKey()}/invitations", [
            'email' => 'blocked@example.com',
            'role' => 'staff',
            'branch_ids' => [$branch->getKey()],
        ])
        ->assertForbidden();
});
