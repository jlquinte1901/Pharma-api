<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Enums;

enum LocationSource: string
{
    case Geocoded = 'geocoded';
    case PinAdjusted = 'pin_adjusted';
    case Gps = 'gps';
}
