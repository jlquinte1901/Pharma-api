<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('logs a user in and reports the session', function (): void {
    $user = User::factory()->create([
        'email' => 'ana@example.com',
        'password' => Hash::make('correct-horse-battery'),
    ]);

    $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/login', [
            'email' => 'ANA@example.com',
            'password' => 'correct-horse-battery',
        ])
        ->assertOk()
        ->assertJsonPath('data.id', $user->getKey())
        ->assertJsonPath('data.two_factor_enabled', false);

    $this->assertAuthenticatedAs($user);
});

it('returns a generic validation error for bad credentials', function (): void {
    User::factory()->create([
        'email' => 'ana@example.com',
        'password' => Hash::make('correct-horse-battery'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'ana@example.com',
        'password' => 'wrong-password',
    ])->assertStatus(422)
        ->assertJsonPath('code', 'validation_failed')
        ->assertJsonValidationErrors('email');
});

it('logs the user out and invalidates the session', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    $this->assertGuest('web');
});
