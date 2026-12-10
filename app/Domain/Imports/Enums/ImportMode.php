<?php

declare(strict_types=1);

namespace App\Domain\Imports\Enums;

enum ImportMode: string
{
    case Snapshot = 'snapshot';
    case Partial = 'partial';
}
