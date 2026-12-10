<?php

declare(strict_types=1);

namespace App\Domain\Imports\Enums;

enum ImportStatus: string
{
    case Uploaded = 'uploaded';
    case Parsing = 'parsing';
    case Parsed = 'parsed';
    case Mapped = 'mapped';
    case Previewing = 'previewing';
    case Previewed = 'previewed';
    case Approved = 'approved';
    case Loading = 'loading';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Uploaded => [self::Parsing, self::Failed, self::Cancelled],
            self::Parsing => [self::Parsed, self::Failed],
            self::Parsed => [self::Mapped, self::Previewing, self::Failed],
            self::Mapped => [self::Previewing, self::Failed],
            self::Previewing => [self::Previewed, self::Failed],
            self::Previewed => [self::Previewing, self::Approved, self::Failed, self::Cancelled],
            self::Approved => [self::Loading, self::Failed],
            self::Loading => [self::Completed, self::Failed],
            self::Completed => [],
            self::Failed => [self::Parsing],
            self::Cancelled => [],
            self::Expired => [],
        }, true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled, self::Expired], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Uploaded, self::Parsed, self::Mapped, self::Previewed, self::Failed], true);
    }
}
