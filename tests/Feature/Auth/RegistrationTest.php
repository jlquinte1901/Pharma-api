<?php

declare(strict_types=1);

use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

it('registers an owner with a pending organization', function (): void {
    Notification::fake();

    $response = $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/register', [
            'name' => 'Ana Reyes',
            'email' => 'ANA@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'organization_name' => 'Reyes Pharmacy',
        ]);

    $response->assertCreated()
        ->assertJsonPath('data.email', 'ana@example.com')
        ->assertJsonPath('data.two_factor_enabled', false)
        ->assertJsonStructure(['data' => ['id', 'name', 'email', 'status', 'created_at']]);

    $user = User::query()->where('email', 'ana@example.com')->firstOrFail();

    expect(Str::isUuid($user->getKey()))->toBeTrue()
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check('correct-horse-battery', $user->password))->toBeTrue();

    $organization = Organization::query()->where('name', 'Reyes Pharmacy')->firstOrFail();

    expect($organization->status)->toBe(OrganizationStatus::Pending);

    $membership = Membership::query()
        ->withoutGlobalScope('organization')
        ->where('organization_id', $organization->getKey())
        ->where('user_id', $user->getKey())
        ->firstOrFail();

    expect($membership->role)->toBe(TenantRole::Owner)
        ->and(withTenantContext($organization, fn (): bool => $user->fresh()->hasRole(TenantRole::Owner->value)))->toBeTrue();

    Notification::assertSentTo($user, VerifyEmail::class);
    $this->assertAuthenticatedAs($user);
});

it('rejects weak passwords and duplicate emails', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Ana Reyes',
        'email' => 'ana@example.com',
        'password' => 'short',
        'password_confirmation' => 'short',
        'organization_name' => 'Reyes Pharmacy',
    ])->assertStatus(422)
        ->assertJsonPath('code', 'validation_failed')
        ->assertJsonValidationErrors('password');

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Ana Reyes',
        'email' => 'taken@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
        'organization_name' => 'Reyes Pharmacy',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('email');
});
