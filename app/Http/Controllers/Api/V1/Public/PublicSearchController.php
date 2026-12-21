<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Public;

use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Domain\Discovery\Actions\SearchPublicListings;
use App\Domain\Discovery\DTOs\PublicSearchResultData;
use App\Domain\Discovery\DTOs\SearchPublicListingsData;
use App\Domain\Discovery\Models\SearchEvent;
use App\Http\Requests\PublicApi\PublicSearchRequest;
use App\Http\Resources\PublicSearchResultResource;
use App\Support\Geo\MapboxGeocoder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

final class PublicSearchController
{
    public function __invoke(
        PublicSearchRequest $request,
        SearchPublicListings $search,
        MapboxGeocoder $geocoder,
        MedicineNormalizer $normalizer,
    ): AnonymousResourceCollection {
        $validated = $request->validated();
        $latitude = isset($validated['lat']) ? (float) $validated['lat'] : null;
        $longitude = isset($validated['lng']) ? (float) $validated['lng'] : null;

        if ($latitude === null || $longitude === null) {
            $matches = $geocoder->search((string) $validated['area'], 1);

            if ($matches === []) {
                throw ValidationException::withMessages([
                    'area' => ['No matching area was found.'],
                ]);
            }

            $latitude = $matches[0]['lat'];
            $longitude = $matches[0]['lng'];
        }

        $radius = (float) ($validated['radius_km'] ?? config('public.default_radius_km', 5));
        $perPage = min((int) ($validated['per_page'] ?? 25), (int) config('public.per_page_max', 50));
        $page = (int) ($validated['page'] ?? 1);

        $cacheKey = 'public-search:'.sha1((string) json_encode([
            'q' => $normalizer->normalizeText((string) $validated['q']),
            'medicine_id' => $validated['medicine_id'] ?? null,
            'strength' => $normalizer->normalizeStrengthExpression((string) ($validated['strength'] ?? '')),
            'dosage_form' => $normalizer->normalizeDosageForm((string) ($validated['dosage_form'] ?? '')),
            'lat' => round($latitude, 2),
            'lng' => round($longitude, 2),
            'radius' => $radius,
        ]));

        $payload = Cache::remember(
            $cacheKey,
            now()->addSeconds((int) config('public.cache_ttl_seconds', 30)),
            static function () use ($search, $validated, $latitude, $longitude, $radius, $page, $perPage): array {
                $fresh = $search->handle(new SearchPublicListingsData(
                    query: (string) $validated['q'],
                    medicineId: $validated['medicine_id'] ?? null,
                    strength: $validated['strength'] ?? null,
                    dosageForm: $validated['dosage_form'] ?? null,
                    latitude: $latitude,
                    longitude: $longitude,
                    radiusKm: $radius,
                    page: $page,
                    perPage: $perPage,
                ));

                // Cache plain arrays only: DTO objects cannot be unserialized when the
                // cache store disallows serializable classes (see config/cache.php).
                return [
                    'medicine_id' => $fresh['medicine_id'],
                    'total' => $fresh['total'],
                    'results' => array_map(
                        static fn (PublicSearchResultData $result): array => (new PublicSearchResultResource($result))->resolve(request()),
                        $fresh['results'],
                    ),
                ];
            },
        );

        // Analytics are best-effort: a failure must never break public search.
        rescue(function () use ($validated, $payload, $latitude, $longitude): void {
            SearchEvent::query()->create([
                'query_term' => mb_substr((string) $validated['q'], 0, 200),
                'medicine_id' => $payload['medicine_id'] ?? null,
                'coarse_grid' => round($latitude, 2).','.round($longitude, 2),
                'result_count' => (int) $payload['total'],
                'created_at' => now(),
            ]);
        }, report: false);

        $items = collect($payload['results'])
            ->forPage($page, $perPage)
            ->values();

        $paginator = new LengthAwarePaginator(
            $items,
            (int) $payload['total'],
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return PublicSearchResultResource::collection($paginator)->additional([
            'generated_at' => now()->toIso8601String(),
            'disclaimer' => (string) config('public.disclaimer'),
        ]);
    }
}
