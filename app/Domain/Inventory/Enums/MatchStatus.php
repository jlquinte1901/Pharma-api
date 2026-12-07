<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

enum MatchStatus: string
{
    case Unmatched = 'unmatched';
    case Suggested = 'suggested';
    case Confirmed = 'confirmed';
}
