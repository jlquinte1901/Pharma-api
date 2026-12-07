<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Enums;

enum AliasSource: string
{
    case Admin = 'admin';
    case Import = 'import';
    case Pharmacy = 'pharmacy';
}
