<?php

declare(strict_types=1);

namespace App\Domain\Catalog\DTOs;

final readonly class SubmitCatalogSuggestionData
{
    public function __construct(
        public string $proposedName,
        public string $strength,
        public string $dosageForm,
        public ?string $brand = null,
        public ?string $notes = null,
    ) {}
}
