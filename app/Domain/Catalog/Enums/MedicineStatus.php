<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Enums;

enum MedicineStatus: string
{
    case Active = 'active';
    case Deprecated = 'deprecated';
}
