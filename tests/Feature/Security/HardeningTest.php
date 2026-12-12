<?php

declare(strict_types=1);

it('reports health and applies baseline security headers', function (): void {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('checks.database', 'ok')
        ->assertJsonPath('checks.cache', 'ok')
        ->assertJsonPath('checks.storage', 'ok')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Request-Id');

    expect($response->headers->get('Permissions-Policy'))->toContain('geolocation=()');
});

it('applies security headers to API errors', function (): void {
    $this->getJson('/api/v1/tenant/organizations/00000000-0000-0000-0000-000000000000')
        ->assertUnauthorized()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY');
});
