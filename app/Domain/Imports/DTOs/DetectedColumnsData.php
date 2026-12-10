<?php

declare(strict_types=1);

namespace App\Domain\Imports\DTOs;

final readonly class DetectedColumnsData
{
    /**
     * @param  array<string, int>  $mapping
     * @param  array<int, string>  $headers
     */
    public function __construct(
        public int $headerRow,
        public array $mapping,
        public array $headers,
    ) {}
}
