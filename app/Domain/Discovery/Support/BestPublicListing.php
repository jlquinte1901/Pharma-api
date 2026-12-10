<?php

declare(strict_types=1);

namespace App\Domain\Discovery\Support;

use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\Freshness;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Inventory\Support\FreshnessCalculator;
use Illuminate\Support\Collection;

final class BestPublicListing
{
    public function __construct(private readonly FreshnessCalculator $freshness) {}

    /**
     * @param  Collection<int, PublicListing>  $listings
     * @return array{listing: PublicListing, rank_tier: int, freshness: Freshness}|null
     */
    public function select(Collection $listings): ?array
    {
        $best = null;

        foreach ($listings as $listing) {
            $freshness = $this->freshness->calculate($listing->last_stock_confirmed_at);
            $rank = $this->rank($listing->availability, $freshness);

            if ($best === null) {
                $best = [
                    'listing' => $listing,
                    'rank_tier' => $rank,
                    'freshness' => $freshness,
                ];

                continue;
            }

            $isNewer = $listing->last_stock_confirmed_at !== null
                && ($best['listing']->last_stock_confirmed_at === null
                    || $listing->last_stock_confirmed_at->greaterThan($best['listing']->last_stock_confirmed_at));

            if ($rank < $best['rank_tier'] || ($rank === $best['rank_tier'] && $isNewer)) {
                $best = [
                    'listing' => $listing,
                    'rank_tier' => $rank,
                    'freshness' => $freshness,
                ];
            }
        }

        return $best;
    }

    public function rank(Availability $availability, Freshness $freshness): int
    {
        if ($availability === Availability::OutOfStock) {
            return 4;
        }

        return match ($freshness) {
            Freshness::Fresh => 1,
            Freshness::Overdue => 2,
            Freshness::Unknown => 3,
        };
    }
}
