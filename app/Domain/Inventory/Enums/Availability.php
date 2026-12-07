<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

enum Availability: string
{
    case InStock = 'in_stock';
    case Low = 'low';
    case OutOfStock = 'out_of_stock';
}
