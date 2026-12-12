<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Support;

use App\Domain\Inventory\Enums\Freshness;
use App\Domain\Platform\Support\PlatformSettings;
use Carbon\CarbonInterface;

final class FreshnessCalculator
{
    public function __construct(private readonly PlatformSettings $settings) {}

    public function calculate(?CarbonInterface $lastConfirmedAt): Freshness
    {
        if ($lastConfirmedAt === null) {
            return Freshness::Unknown;
        }

        $freshness = $this->settings->freshness();
        $freshHours = $freshness['fresh_hours'];
        $unknownAfterHours = $freshness['unknown_after_hours'];

        if ($lastConfirmedAt->greaterThanOrEqualTo(now()->subHours($freshHours))) {
            return Freshness::Fresh;
        }

        if ($lastConfirmedAt->greaterThanOrEqualTo(now()->subHours($unknownAfterHours))) {
            return Freshness::Overdue;
        }

        return Freshness::Unknown;
    }
}
