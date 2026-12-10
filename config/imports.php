<?php

declare(strict_types=1);

return [
    'disk' => env('IMPORT_DISK', 'local'),
    'max_size_kb' => (int) env('IMPORT_MAX_SIZE_KB', 10240),
    'max_rows' => (int) env('IMPORT_MAX_ROWS', 20000),
    'chunk_size' => (int) env('IMPORT_CHUNK_SIZE', 250),
    'preview_page_size' => (int) env('IMPORT_PREVIEW_PAGE_SIZE', 50),
];
