<?php

declare(strict_types=1);

return [
    'freshness' => [
        'fresh_hours' => (int) env('FRESHNESS_FRESH_HOURS', 48),
        'unknown_after_hours' => (int) env('FRESHNESS_UNKNOWN_AFTER_HOURS', 168),
    ],

    'radius_options_km' => [2, 5, 10],
    'default_radius_km' => 5,
    'max_radius_km' => (int) env('MAX_SEARCH_RADIUS_KM', 50),
    'per_page_max' => 50,
    'max_branches' => (int) env('MAX_SEARCH_BRANCHES', 200),
    'cache_ttl_seconds' => (int) env('PUBLIC_CACHE_TTL_SECONDS', 30),

    'timezone' => env('PUBLIC_TIMEZONE', 'Asia/Manila'),

    'disclaimer' => 'Availability is reported by pharmacies and may have changed. Please call to confirm.',
];
