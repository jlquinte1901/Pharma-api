<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Enums;

enum AliasStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
