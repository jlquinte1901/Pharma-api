<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

enum Freshness: string
{
    case Fresh = 'fresh';
    case Overdue = 'overdue';
    case Unknown = 'unknown';
}
