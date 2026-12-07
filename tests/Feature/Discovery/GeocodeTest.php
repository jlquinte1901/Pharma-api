<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

it('proxies geocoding through Mapbox without exposing the token', function (): void {
    config(['services.mapbox.access_token' => 'test-token']);

    Http::fake([
        'api.mapbox.com/*' => Http::response([
            'features' => [
                [
                    'id' => 'place.123',
                    'place_name' => 'Divisoria, Cagayan de Oro, Misamis Oriental, Philippines',
                    'center' => [124.6472, 8.4851],
                    'place_type' => ['neighborhood'],
                ],
            ],
        ]),
    ]);

    $response = $this->getJson('/api/v1/public/geocode?q=Divisoria&limit=3')
        ->assertOk()
        ->assertJsonPath('data.0.label', 'Divisoria, Cagayan de Oro, Misamis Oriental, Philippines')
        ->assertJsonPath('data.0.lat', 8.4851)
        ->assertJsonPath('data.0.lng', 124.6472);

    expect($response->getContent())->not->toContain('test-token');

    Http::assertSent(function ($request): bool {
        return str_contains($request->url(), '/geocoding/v5/mapbox.places/Divisoria.json')
            && $request['access_token'] === 'test-token'
            && $request['country'] === 'ph'
            && $request['limit'] === 3;
    });
});

it('returns 503 when geocoding is not configured', function (): void {
    config(['services.mapbox.access_token' => '']);

    $this->getJson('/api/v1/public/geocode?q=Divisoria')
        ->assertStatus(503)
        ->assertJsonPath('code', 'geocoder_unavailable');
});

it('validates geocoding queries', function (): void {
    $this->getJson('/api/v1/public/geocode')
        ->assertStatus(422)
        ->assertJsonPath('code', 'validation_failed')
        ->assertJsonValidationErrors('q');
});
