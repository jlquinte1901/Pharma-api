<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Public;

use App\Domain\Platform\Support\PlatformSettings;
use Illuminate\Http\JsonResponse;

final class PublicConfigController
{
    public function __invoke(PlatformSettings $settings): JsonResponse
    {
        $values = $settings->all();

        return response()->json([
            'data' => [
                'freshness' => [
                    'fresh_hours' => (int) $values['freshness.fresh_hours'],
                    'unknown_after_hours' => (int) $values['freshness.unknown_after_hours'],
                ],
                'radius_options_km' => $values['radius.options'],
                'max_radius_km' => (int) $values['radius.max_km'],
                'disclaimer' => (string) $values['disclaimer'],
            ],
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
