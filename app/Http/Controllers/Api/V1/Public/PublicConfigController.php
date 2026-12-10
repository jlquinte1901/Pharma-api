<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Public;

use Illuminate\Http\JsonResponse;

final class PublicConfigController
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'freshness' => [
                    'fresh_hours' => (int) config('public.freshness.fresh_hours', 48),
                    'unknown_after_hours' => (int) config('public.freshness.unknown_after_hours', 168),
                ],
                'radius_options_km' => config('public.radius_options_km', [2, 5, 10]),
                'max_radius_km' => (int) config('public.max_radius_km', 50),
                'disclaimer' => (string) config('public.disclaimer'),
            ],
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
