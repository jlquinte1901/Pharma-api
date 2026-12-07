<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Queries;

use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Enums\MedicineStatus;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Support\MedicineNormalizer;
use Illuminate\Database\Eloquent\Builder;

final class MedicineSearchQuery
{
    public function __construct(private readonly MedicineNormalizer $normalizer) {}

    /**
     * @return Builder<Medicine>
     */
    public function query(string $search): Builder
    {
        $normalized = $this->normalizer->normalizeText($search);

        return Medicine::query()
            ->select('medicines.*')
            ->selectRaw('similarity(medicines.normalized_name, ?) as search_score', [$normalized])
            ->where('status', MedicineStatus::Active->value)
            ->where(function (Builder $query) use ($normalized): void {
                $like = '%'.$normalized.'%';

                $query->where('normalized_name', 'like', $like)
                    ->orWhereHas('aliases', function (Builder $aliasQuery) use ($like, $normalized): void {
                        $aliasQuery->where('status', AliasStatus::Approved->value)
                            ->where(function (Builder $inner) use ($like, $normalized): void {
                                $inner->where('normalized_alias', 'like', $like)
                                    ->orWhereRaw('normalized_alias % ?', [$normalized]);
                            });
                    })
                    ->orWhereHas('products', function (Builder $productQuery) use ($like, $normalized): void {
                        $productQuery->where('status', ProductStatus::Active->value)
                            ->where(function (Builder $inner) use ($like, $normalized): void {
                                $inner->where('normalized_brand_name', 'like', $like)
                                    ->orWhereRaw('normalized_brand_name % ?', [$normalized]);
                            });
                    });

                if (mb_strlen($normalized) >= 3) {
                    $query->orWhereRaw('normalized_name % ?', [$normalized]);
                }
            })
            ->with([
                'ingredients',
                'products' => fn ($query) => $query->where('status', ProductStatus::Active->value)->orderBy('brand_name'),
                'aliases' => fn ($query) => $query->where('status', AliasStatus::Approved->value)->orderBy('alias'),
            ])
            ->orderByDesc('search_score')
            ->orderBy('generic_name');
    }
}
