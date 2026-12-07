<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

enum MovementType: string
{
    case Receipt = 'receipt';
    case SaleAdjustment = 'sale_adjustment';
    case Damage = 'damage';
    case Correction = 'correction';
    case Import = 'import';
    case Confirmation = 'confirmation';
}
