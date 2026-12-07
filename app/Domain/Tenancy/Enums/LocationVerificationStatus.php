<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Enums;

enum LocationVerificationStatus: string
{
    case Declared = 'declared';
    case Verified = 'verified';
}
