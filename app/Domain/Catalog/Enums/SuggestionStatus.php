<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Enums;

enum SuggestionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Merged = 'merged';
}
