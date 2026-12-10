<?php

declare(strict_types=1);

it('returns public freshness, radius, and disclaimer configuration', function (): void {
    $response = $this->getJson('/api/v1/public/config')
        ->assertOk()
        ->assertJsonPath('data.freshness.fresh_hours', 48)
        ->assertJsonPath('data.freshness.unknown_after_hours', 168)
        ->assertJsonPath('data.radius_options_km', [2, 5, 10])
        ->assertJsonPath('data.max_radius_km', 50)
        ->assertJsonStructure(['data' => ['disclaimer'], 'generated_at']);

    expect($response->headers->get('Cache-Control'))->toContain('max-age=30');
});
