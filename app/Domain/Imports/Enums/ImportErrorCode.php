<?php

declare(strict_types=1);

namespace App\Domain\Imports\Enums;

enum ImportErrorCode: string
{
    case MissingName = 'missing_name';
    case InvalidQuantity = 'invalid_quantity';
    case InvalidPrice = 'invalid_price';
    case InvalidAvailability = 'invalid_availability';
    case DuplicateRow = 'duplicate_row';
    case AmbiguousMatch = 'ambiguous_match';
    case UnsupportedFile = 'unsupported_file';
    case UnreadableFile = 'unreadable_file';
    case MissingHeader = 'missing_header';
}
