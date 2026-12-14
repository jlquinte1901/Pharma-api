<?php

declare(strict_types=1);

namespace App\Support\Geo;

use App\Domain\Discovery\Exceptions\GeocodingFailedException;
use App\Domain\Discovery\Exceptions\GeocodingUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class MapboxGeocoder
{
    /**
     * @return array<int, array{label: string, lat: float, lng: float, type: string|null, place_id: string|null}>
     */
    public function search(string $query, int $limit = 5): array
    {
        $accessToken = config('services.mapbox.access_token');

        if (! is_string($accessToken) || $accessToken === '') {
            throw new GeocodingUnavailableException('Geocoding is not configured.');
        }

        $baseUrl = rtrim((string) config('services.mapbox.base_url'), '/');

        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->get($baseUrl.'/'.rawurlencode($query).'.json', [
                    'access_token' => $accessToken,
                    'country' => 'ph',
                    'limit' => max(1, min($limit, 5)),
                    'language' => 'en',
                    'types' => 'address,place,locality,neighborhood,poi',
                ]);
        } catch (ConnectionException $exception) {
            throw new GeocodingFailedException('The geocoding provider is unavailable.', previous: $exception);
        }

        if ($response->failed()) {
            throw new GeocodingFailedException('The geocoding provider returned an error.');
        }

        $features = $response->json('features', []);

        if (! is_array($features)) {
            return [];
        }

        $results = [];

        foreach ($features as $feature) {
            if (! is_array($feature) || ! isset($feature['center'][0], $feature['center'][1], $feature['place_name'])) {
                continue;
            }

            $longitude = $feature['center'][0];
            $latitude = $feature['center'][1];

            if (! is_numeric($longitude) || ! is_numeric($latitude)) {
                continue;
            }

            $placeType = is_array($feature['place_type'] ?? null)
                ? ($feature['place_type'][0] ?? null)
                : null;

            $results[] = [
                'label' => (string) $feature['place_name'],
                'lat' => (float) $latitude,
                'lng' => (float) $longitude,
                'type' => $placeType === null ? null : (string) $placeType,
                'place_id' => isset($feature['id']) ? (string) $feature['id'] : null,
            ];
        }

        return $results;
    }
}
