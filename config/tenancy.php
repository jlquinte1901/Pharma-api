<?php

declare(strict_types=1);

return [
    'invitation_ttl_hours' => (int) env('INVITATION_TTL_HOURS', 72),
    'stale_stock_days' => (int) env('STALE_STOCK_DAYS', 7),
    'search_events_retention_days' => (int) env('SEARCH_EVENTS_RETENTION_DAYS', 30),
    'invitation_retention_days' => (int) env('INVITATION_RETENTION_DAYS', 30),
    'audit_log_retention_days' => (int) env('AUDIT_LOG_RETENTION_DAYS', 365),
];
