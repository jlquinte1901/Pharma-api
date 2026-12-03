<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

it('enables, confirms, challenges, and disables two factor authentication', function (): void {
    $user = User::factory()->create([
        'email' => 'ana@example.com',
        'password' => 'correct-horse-battery',
    ]);

    $enable = $this->actingAs($user)
        ->postJson('/api/v1/auth/two-factor/enable')
        ->assertOk()
        ->assertJsonStructure(['data' => ['secret', 'qr_code_svg', 'recovery_codes']]);

    $secret = $enable->json('data.secret');
    $recoveryCode = $enable->json('data.recovery_codes.0');

    expect($secret)->toBeString()->not->toBeEmpty()
        ->and($recoveryCode)->toBeString()->not->toBeEmpty();

    $code = app(Google2FA::class)->getCurrentOtp($secret);

    $this->actingAs($user)
        ->postJson('/api/v1/auth/two-factor/confirm', ['code' => $code])
        ->assertOk();

    expect($user->fresh()->two_factor_confirmed_at)->not->toBeNull();

    // The confirm step consumed the current TOTP in Fortify's replay guard.
    Cache::flush();
    Auth::guard('web')->logout();
    $this->app['auth']->forgetGuards();

    $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/login', [
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
        ])
        ->assertStatus(423)
        ->assertJsonPath('code', 'two_factor_required');

    $challengeCode = app(Google2FA::class)->getCurrentOtp(
        Fortify::currentEncrypter()->decrypt($user->fresh()->two_factor_secret),
    );

    $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/two-factor-challenge', ['code' => $challengeCode])
        ->assertOk()
        ->assertJsonPath('data.id', $user->getKey());

    $this->assertAuthenticatedAs($user);

    $this->actingAs($user)
        ->deleteJson('/api/v1/auth/two-factor/disable', ['password' => 'correct-horse-battery'])
        ->assertNoContent();

    expect($user->fresh()->two_factor_secret)->toBeNull()
        ->and($user->fresh()->two_factor_confirmed_at)->toBeNull();
});

it('accepts a recovery code as a second factor', function (): void {
    $user = User::factory()->create([
        'email' => 'ana@example.com',
        'password' => 'correct-horse-battery',
    ]);

    $enable = $this->actingAs($user)
        ->postJson('/api/v1/auth/two-factor/enable')
        ->assertOk();

    $secret = $enable->json('data.secret');
    $recoveryCode = $enable->json('data.recovery_codes.0');

    $this->actingAs($user)
        ->postJson('/api/v1/auth/two-factor/confirm', [
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])
        ->assertOk();

    Cache::flush();
    Auth::guard('web')->logout();
    $this->app['auth']->forgetGuards();

    $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/login', [
            'email' => 'ana@example.com',
            'password' => 'correct-horse-battery',
        ])
        ->assertStatus(423);

    $this->withHeader('Origin', config('app.frontend_url'))
        ->postJson('/api/v1/auth/two-factor-challenge', ['recovery_code' => $recoveryCode])
        ->assertOk();

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->recoveryCodes())->not->toContain($recoveryCode);
});
