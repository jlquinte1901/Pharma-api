<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Support;

use App\Domain\Inventory\Enums\Freshness;
use Carbon\CarbonInterface;

final class FreshnessCalculator
{
    public function calculate(?CarbonInterface $lastConfirmedAt): Freshness
    {
        if ($lastConfirmedAt === null) {
            return Freshness::Unknown;
        }

        $freshHours = (int) config('inventory.freshness.fresh_hours', 48);
        $unknownAfterHours = (int) config('inventory.freshness.unknown_after_hours', 168);

        if ($lastConfirmedAt->greaterThanOrEqualTo(now()->subHours($freshHours))) {
            return Freshness::Fresh;
        }

        if ($lastConfirmedAt->greaterThanOrEqualTo(now()->subHours($unknownAfterHours))) {
            return Freshness::Overdue;
        }

        return Freshness::Unknown;
    }
}
