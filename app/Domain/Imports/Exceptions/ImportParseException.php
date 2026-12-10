<?php

declare(strict_types=1);

namespace App\Domain\Imports\Exceptions;

use App\Domain\Imports\Enums\ImportErrorCode;
use RuntimeException;

final class ImportParseException extends RuntimeException
{
    public function __construct(
        public readonly ImportErrorCode $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }
}
