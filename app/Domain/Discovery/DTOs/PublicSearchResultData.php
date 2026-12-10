<?php

declare(strict_types=1);

namespace App\Domain\Discovery\DTOs;

final readonly class PublicSearchResultData
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(public array $data) {}
}
