<?php

declare(strict_types=1);

namespace App\Domain\Discovery\Actions;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Discovery\DTOs\PublicSearchResultData;
use App\Domain\Discovery\DTOs\SearchPublicListingsData;
use App\Domain\Discovery\Support\BestPublicListing;
use App\Domain\Discovery\Support\BranchOpenStatus;
use App\Domain\Inventory\Enums\Freshness;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Models\Branch;
use Illuminate\Support\Collection;

final class SearchPublicListings
{
    public function __construct(
        private readonly ResolveSearchMedicine $resolveMedicine,
        private readonly BestPublicListing $bestListing,
        private readonly BranchOpenStatus $openStatus,
    ) {}

    /**
     * @return array{results: array<int, PublicSearchResultData>, total: int, medicine_id: string|null}
     */
    public function handle(SearchPublicListingsData $data): array
    {
        $medicine = $this->resolveMedicine->handle(
            $data->query,
            $data->medicineId,
            $data->strength,
            $data->dosageForm,
        );

        if ($medicine === null) {
            return ['results' => [], 'total' => 0, 'medicine_id' => null];
        }

        $branches = $this->branchesNear($data);

        if ($branches->isEmpty()) {
            return ['results' => [], 'total' => 0, 'medicine_id' => $medicine->getKey()];
        }

        /** @var Collection<string, Collection<int, PublicListing>> $listings */
        $listings = PublicListing::query()
            ->with('product')
            ->whereIn('branch_id', $branches->pluck('id'))
            ->where('medicine_id', $medicine->getKey())
            ->get()
            ->groupBy('branch_id');

        $results = [];

        foreach ($branches as $branch) {
            $best = $this->bestListing->select($listings->get($branch->getKey(), collect()));
            $listing = $best['listing'] ?? null;

            $results[] = $this->result(
                $branch,
                $medicine,
                $best,
                $listing,
            );
        }

        usort($results, static function (PublicSearchResultData $left, PublicSearchResultData $right): int {
            return [$left->rankTier, $left->distanceKm] <=> [$right->rankTier, $right->distanceKm];
        });

        return ['results' => $results, 'total' => count($results), 'medicine_id' => $medicine->getKey()];
    }

    /**
     * @return Collection<int, Branch>
     */
    private function branchesNear(SearchPublicListingsData $data): Collection
    {
        return Branch::query()
            ->join('pharmacy_organizations', 'pharmacy_organizations.id', '=', 'pharmacy_branches.organization_id')
            ->where('pharmacy_organizations.status', OrganizationStatus::Active->value)
            ->whereNull('pharmacy_organizations.deleted_at')
            ->where('pharmacy_branches.status', BranchStatus::Active->value)
            ->whereNull('pharmacy_branches.deleted_at')
            ->whereNotNull('pharmacy_branches.location')
            ->whereRaw(
                'ST_DWithin(pharmacy_branches.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
                [$data->longitude, $data->latitude, $data->radiusKm * 1000],
            )
            ->select('pharmacy_branches.*')
            ->selectRaw(
                'ST_Distance(pharmacy_branches.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) / 1000 AS distance_km',
                [$data->longitude, $data->latitude],
            )
            ->with(['organization', 'hours'])
            ->orderBy('distance_km')
            ->limit((int) config('public.max_branches', 200))
            ->get();
    }

    /**
     * @param  array{listing: PublicListing, rank_tier: int, freshness: Freshness}|null  $best
     */
    private function result(Branch $branch, Medicine $medicine, ?array $best, ?PublicListing $listing): PublicSearchResultData
    {
        return new PublicSearchResultData(
            branch: $branch,
            medicine: $medicine,
            product: $listing?->product,
            listing: $listing,
            rankTier: $best['rank_tier'] ?? 5,
            availability: $listing?->availability->value ?? 'not_listed',
            freshness: $best['freshness'] ?? null,
            distanceKm: round((float) $branch->distance_km, 2),
            lastConfirmedAt: $listing?->last_stock_confirmed_at,
            price: $listing?->price !== null
                ? ['amount' => $listing->price, 'currency' => 'PHP']
                : null,
            isOpenNow: $this->openStatus->isOpenNow($branch),
        );
    }
}
