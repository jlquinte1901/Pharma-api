<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Enums\SuggestionStatus;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\LocationVerificationStatus;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class ReportController
{
    public function summary(): JsonResponse
    {
        $now = now();

        return response()->json([
            'data' => [
                'organizations' => [
                    'total' => DB::table('pharmacy_organizations')->whereNull('deleted_at')->count(),
                    'active' => DB::table('pharmacy_organizations')->whereNull('deleted_at')->where('status', OrganizationStatus::Active->value)->count(),
                    'pending' => DB::table('pharmacy_organizations')->whereNull('deleted_at')->where('status', OrganizationStatus::Pending->value)->count(),
                    'suspended' => DB::table('pharmacy_organizations')->whereNull('deleted_at')->where('status', OrganizationStatus::Suspended->value)->count(),
                ],
                'branches' => [
                    'total' => DB::table('pharmacy_branches')->whereNull('deleted_at')->count(),
                    'active' => DB::table('pharmacy_branches')->whereNull('deleted_at')->where('status', BranchStatus::Active->value)->count(),
                    'unverified' => DB::table('pharmacy_branches')->whereNull('deleted_at')->where('verification_status', LocationVerificationStatus::Declared->value)->count(),
                ],
                'users' => DB::table('users')->count(),
                'memberships' => DB::table('pharmacy_memberships')->count(),
                'catalog' => [
                    'medicines' => DB::table('medicines')->count(),
                    'products' => DB::table('medicine_products')->count(),
                    'pending_aliases' => DB::table('medicine_aliases')->where('status', AliasStatus::Pending->value)->count(),
                    'pending_suggestions' => DB::table('catalog_suggestions')->where('status', SuggestionStatus::Pending->value)->count(),
                ],
                'inventory' => [
                    'items' => DB::table('inventory_items')->whereNull('deleted_at')->count(),
                    'published_items' => DB::table('inventory_items')->whereNull('deleted_at')->where('is_published', true)->count(),
                    'unmatched_items' => DB::table('inventory_items')->whereNull('deleted_at')->where('match_status', 'unmatched')->count(),
                ],
                'discovery' => [
                    'searches_today' => DB::table('search_events')->where('created_at', '>=', $now->copy()->startOfDay())->count(),
                    'searches_last_7_days' => DB::table('search_events')->where('created_at', '>=', $now->copy()->subDays(7))->count(),
                ],
                'imports' => [
                    'completed' => DB::table('inventory_imports')->where('status', 'completed')->count(),
                    'failed' => DB::table('inventory_imports')->where('status', 'failed')->count(),
                ],
                'generated_at' => $now->toIso8601String(),
            ],
        ]);
    }

    public function dataQuality(): JsonResponse
    {
        $duplicateGroups = DB::table('inventory_items')
            ->selectRaw('branch_id, lower(local_name) as normalized_name, unit, count(*) as item_count')
            ->whereNull('deleted_at')
            ->groupBy('branch_id', DB::raw('lower(local_name)'), 'unit')
            ->havingRaw('count(*) > 1')
            ->get();

        return response()->json([
            'data' => [
                'pending_organizations' => DB::table('pharmacy_organizations')->whereNull('deleted_at')->where('status', OrganizationStatus::Pending->value)->count(),
                'unverified_branches' => DB::table('pharmacy_branches')->whereNull('deleted_at')->where('verification_status', LocationVerificationStatus::Declared->value)->count(),
                'pending_aliases' => DB::table('medicine_aliases')->where('status', AliasStatus::Pending->value)->count(),
                'pending_catalog_suggestions' => DB::table('catalog_suggestions')->where('status', SuggestionStatus::Pending->value)->count(),
                'unmatched_inventory_items' => DB::table('inventory_items')->whereNull('deleted_at')->where('match_status', 'unmatched')->count(),
                'duplicate_inventory_groups' => $duplicateGroups->count(),
                'duplicates' => $duplicateGroups->map(fn ($row): array => [
                    'branch_id' => (string) $row->branch_id,
                    'normalized_name' => (string) $row->normalized_name,
                    'unit' => (string) $row->unit,
                    'item_count' => (int) $row->item_count,
                ])->values()->all(),
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
