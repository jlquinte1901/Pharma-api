<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Reports\DTOs\ReportSummaryData;
use App\Domain\Tenancy\Models\Invitation;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Requests\Tenant\AuditLogIndexRequest;
use App\Http\Requests\Tenant\ReportFilterRequest;
use App\Http\Resources\AuditLogResource;
use App\Http\Resources\ReportInventoryItemResource;
use App\Http\Resources\ReportSummaryResource;
use App\Http\Resources\StockMovementReportResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ReportController
{
    public function summary(ReportFilterRequest $request, Organization $organization): ReportSummaryResource
    {
        $base = InventoryItem::query()->where('organization_id', $organization->getKey());
        $staleCutoff = now()->subDays((int) config('tenancy.stale_stock_days', 7));

        $data = new ReportSummaryData([
            'items' => (clone $base)->count(),
            'published_items' => (clone $base)->where('is_published', true)->count(),
            'low_stock_items' => $this->applyLowStock(clone $base)->count(),
            'out_of_stock_items' => $this->applyOutOfStock(clone $base)->count(),
            'stale_items' => $this->applyStale(clone $base, $staleCutoff)->count(),
            'branches' => $organization->branches()->count(),
            'members' => $organization->memberships()->count(),
            'pending_invitations' => Invitation::query()
                ->where('organization_id', $organization->getKey())
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->count(),
            'movements_today' => StockMovement::query()
                ->whereHas('inventoryItem', fn (Builder $query) => $query->where('organization_id', $organization->getKey()))
                ->where('created_at', '>=', now()->startOfDay())
                ->count(),
            'generated_at' => now()->toIso8601String(),
        ]);

        return new ReportSummaryResource($data);
    }

    public function lowStock(ReportFilterRequest $request, Organization $organization): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = InventoryItem::query()
            ->where('organization_id', $organization->getKey())
            ->with(['medicine.ingredients', 'product', 'branch']);

        $this->applyLowStock($query);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', (string) $request->validated('branch_id'));
        }

        return ReportInventoryItemResource::collection(
            $query->orderBy('quantity')->paginate($perPage)->withQueryString(),
        );
    }

    public function staleItems(ReportFilterRequest $request, Organization $organization): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);
        $staleCutoff = now()->subDays((int) config('tenancy.stale_stock_days', 7));

        $query = InventoryItem::query()
            ->where('organization_id', $organization->getKey())
            ->with(['medicine.ingredients', 'product', 'branch']);

        $this->applyStale($query, $staleCutoff);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', (string) $request->validated('branch_id'));
        }

        return ReportInventoryItemResource::collection(
            $query->orderBy('last_stock_confirmed_at')->paginate($perPage)->withQueryString(),
        );
    }

    public function movements(ReportFilterRequest $request, Organization $organization): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = StockMovement::query()
            ->with(['inventoryItem.branch', 'user'])
            ->whereHas('inventoryItem', fn (Builder $inner) => $inner->where('organization_id', $organization->getKey()));

        if ($request->filled('branch_id')) {
            $query->whereHas('inventoryItem', fn (Builder $inner) => $inner->where('branch_id', (string) $request->validated('branch_id')));
        }

        if ($request->filled('inventory_item_id')) {
            $query->where('inventory_item_id', (string) $request->validated('inventory_item_id'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', (string) $request->validated('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', (string) $request->validated('to'));
        }

        return StockMovementReportResource::collection(
            $query->latest('created_at')->paginate($perPage)->withQueryString(),
        );
    }

    public function staffActivity(ReportFilterRequest $request, Organization $organization): AnonymousResourceCollection
    {
        return $this->auditQuery($request, $organization, true);
    }

    public function auditLogs(AuditLogIndexRequest $request, Organization $organization): AnonymousResourceCollection
    {
        return $this->auditQuery($request, $organization, false);
    }

    private function auditQuery(FormRequest $request, Organization $organization, bool $staffOnly): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = AuditLog::query()
            ->with('actor')
            ->where('organization_id', $organization->getKey());

        if ($staffOnly) {
            $query->whereNotNull('actor_id');
        }

        if ($request->filled('actor_id')) {
            $query->where('actor_id', (string) $request->validated('actor_id'));
        }

        if ($request->filled('action')) {
            $query->where('action', 'like', '%'.(string) $request->validated('action').'%');
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', (string) $request->validated('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', (string) $request->validated('to'));
        }

        return AuditLogResource::collection(
            $query->latest('created_at')->paginate($perPage)->withQueryString(),
        );
    }

    /**
     * @param  Builder<InventoryItem>  $query
     * @return Builder<InventoryItem>
     */
    private function applyLowStock(Builder $query): Builder
    {
        return $query->where(function (Builder $inner): void {
            $inner->where(function (Builder $quantity): void {
                $quantity->where('availability_mode', AvailabilityMode::Quantity->value)
                    ->where('quantity', '>', 0)
                    ->whereRaw('quantity <= COALESCE(low_stock_threshold, 0)');
            })->orWhere(function (Builder $status): void {
                $status->where('availability_mode', AvailabilityMode::StatusOnly->value)
                    ->where('manual_status', Availability::Low->value);
            });
        });
    }

    /**
     * @param  Builder<InventoryItem>  $query
     * @return Builder<InventoryItem>
     */
    private function applyOutOfStock(Builder $query): Builder
    {
        return $query->where(function (Builder $inner): void {
            $inner->where(function (Builder $quantity): void {
                $quantity->where('availability_mode', AvailabilityMode::Quantity->value)
                    ->where('quantity', 0);
            })->orWhere(function (Builder $status): void {
                $status->where('availability_mode', AvailabilityMode::StatusOnly->value)
                    ->where('manual_status', Availability::OutOfStock->value);
            });
        });
    }

    /**
     * @param  Builder<InventoryItem>  $query
     * @return Builder<InventoryItem>
     */
    private function applyStale(Builder $query, \DateTimeInterface $cutoff): Builder
    {
        return $query->where(function (Builder $inner) use ($cutoff): void {
            $inner->whereNull('last_stock_confirmed_at')
                ->orWhere('last_stock_confirmed_at', '<', $cutoff);
        });
    }
}
