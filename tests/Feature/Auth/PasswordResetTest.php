<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('sends a reset link without revealing whether the email exists', function (): void {
    Notification::fake();

    $user = User::factory()->create(['email' => 'ana@example.com']);

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ana@example.com'])
        ->assertStatus(202);

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'missing@example.com'])
        ->assertStatus(202);

    Notification::assertSentTo($user, ResetPassword::class);
});

it('resets a password with a valid token', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'ana@example.com',
        'password' => Hash::make('old-password-123'),
    ]);

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ana@example.com'])
        ->assertStatus(202);

    $token = null;

    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        },
    );

    expect($token)->toBeString();

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'ana@example.com',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertOk();

    expect(Hash::check('new-password-456', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid reset token', function (): void {
    $user = User::factory()->create([
        'email' => 'ana@example.com',
        'password' => Hash::make('old-password-123'),
    ]);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'invalid-token',
        'email' => 'ana@example.com',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertStatus(422)
        ->assertJsonPath('code', 'validation_failed')
        ->assertJsonValidationErrors('email');
});
