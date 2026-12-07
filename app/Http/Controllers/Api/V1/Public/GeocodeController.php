<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Requests\PublicApi\GeocodeRequest;
use App\Support\Geo\MapboxGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class GeocodeController
{
    public function __invoke(GeocodeRequest $request, MapboxGeocoder $geocoder): JsonResponse
    {
        $query = (string) $request->validated('q');
        $limit = (int) ($request->validated('limit') ?? 5);

        $cacheKey = 'geocode:'.sha1(Str::lower($query).'|'.$limit);

        $results = Cache::remember(
            $cacheKey,
            now()->addDay(),
            fn (): array => $geocoder->search($query, $limit),
        );

        return response()->json([
            'data' => $results,
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
