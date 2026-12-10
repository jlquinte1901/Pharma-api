<?php

declare(strict_types=1);

namespace App\Domain\Discovery\Enums;

enum ReportReason: string
{
    case OutOfStock = 'out_of_stock';
    case WrongPrice = 'wrong_price';
    case WrongInfo = 'wrong_info';
    case Closed = 'closed';
    case Other = 'other';
}
