<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Enums;

enum BranchStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
}
