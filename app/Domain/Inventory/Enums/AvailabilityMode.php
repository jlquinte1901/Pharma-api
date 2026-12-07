<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

enum AvailabilityMode: string
{
    case Quantity = 'quantity';
    case StatusOnly = 'status_only';
}
