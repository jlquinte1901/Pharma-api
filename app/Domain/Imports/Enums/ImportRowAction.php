<?php

declare(strict_types=1);

namespace App\Domain\Imports\Enums;

enum ImportRowAction: string
{
    case Create = 'create';
    case Update = 'update';
    case Skip = 'skip';
    case Reject = 'reject';
}
