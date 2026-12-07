<?php

declare(strict_types=1);

return [
    'freshness' => [
        'fresh_hours' => (int) env('FRESHNESS_FRESH_HOURS', 48),
        'unknown_after_hours' => (int) env('FRESHNESS_UNKNOWN_AFTER_HOURS', 168),
    ],
    'low_stock' => [
        'default_threshold' => (int) env('LOW_STOCK_DEFAULT_THRESHOLD', 0),
    ],
];
