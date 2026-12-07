<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Domain\Catalog\Queries\MedicineSearchQuery;
use App\Domain\Inventory\Actions\AdjustStock;
use App\Domain\Inventory\Actions\ArchiveInventoryItem;
use App\Domain\Inventory\Actions\ConfirmStock;
use App\Domain\Inventory\Actions\CreateInventoryItem;
use App\Domain\Inventory\Actions\MatchInventoryItem;
use App\Domain\Inventory\Actions\SetInventoryPublication;
use App\Domain\Inventory\Actions\UpdateInventoryItem;
use App\Domain\Inventory\DTOs\AdjustStockData;
use App\Domain\Inventory\DTOs\CreateInventoryItemData;
use App\Domain\Inventory\DTOs\MatchInventoryItemData;
use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Enums\MovementType;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\AdjustStockRequest;
use App\Http\Requests\Tenant\BulkPublishRequest;
use App\Http\Requests\Tenant\ConfirmStockRequest;
use App\Http\Requests\Tenant\InventoryIndexRequest;
use App\Http\Requests\Tenant\MatchCandidatesRequest;
use App\Http\Requests\Tenant\MatchInventoryItemRequest;
use App\Http\Requests\Tenant\StockMovementIndexRequest;
use App\Http\Requests\Tenant\StoreInventoryItemRequest;
use App\Http\Requests\Tenant\UpdateInventoryItemRequest;
use App\Http\Resources\InventoryItemResource;
use App\Http\Resources\MedicineMatchCandidateResource;
use App\Http\Resources\StockAdjustmentResource;
use App\Http\Resources\StockMovementResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

final class InventoryController extends Controller
{
    public function index(
        InventoryIndexRequest $request,
        Organization $organization,
        Branch $branch,
    ): AnonymousResourceCollection {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $query = InventoryItem::query()
            ->where('branch_id', $branch->getKey())
            ->with(['medicine.ingredients', 'product']);

        if ($request->filled('search')) {
            $search = '%'.(string) $request->validated('search').'%';

            $query->where(function ($inner) use ($search): void {
                $inner->where('local_name', 'like', $search)
                    ->orWhere('sku', 'like', $search)
                    ->orWhereHas('medicine', fn ($medicineQuery) => $medicineQuery->where('normalized_name', 'like', $search))
                    ->orWhereHas('product', fn ($productQuery) => $productQuery->where('normalized_brand_name', 'like', $search));
            });
        }

        if ($request->filled('match_status')) {
            $query->where('match_status', (string) $request->validated('match_status'));
        }

        if ($request->boolean('low_stock')) {
            $query->where(function ($inner): void {
                $inner->where(function ($quantityQuery): void {
                    $quantityQuery->where('availability_mode', AvailabilityMode::Quantity->value)
                        ->where('quantity', '>', 0)
                        ->whereRaw('quantity <= COALESCE(low_stock_threshold, 0)');
                })->orWhere(function ($statusQuery): void {
                    $statusQuery->where('availability_mode', AvailabilityMode::StatusOnly->value)
                        ->where('manual_status', Availability::Low->value);
                });
            });
        }

        if ($request->has('published')) {
            $query->where('is_published', $request->boolean('published'));
        }

        if ($request->filled('freshness')) {
            $freshCutoff = now()->subHours((int) config('inventory.freshness.fresh_hours', 48));
            $unknownCutoff = now()->subHours((int) config('inventory.freshness.unknown_after_hours', 168));

            $freshness = (string) $request->validated('freshness');

            if ($freshness === 'fresh') {
                $query->where('last_stock_confirmed_at', '>=', $freshCutoff);
            } elseif ($freshness === 'overdue') {
                $query->whereBetween('last_stock_confirmed_at', [$unknownCutoff, $freshCutoff]);
            } else {
                $query->where(function ($inner) use ($unknownCutoff): void {
                    $inner->whereNull('last_stock_confirmed_at')
                        ->orWhere('last_stock_confirmed_at', '<', $unknownCutoff);
                });
            }
        }

        if ($request->boolean('not_in_snapshot')) {
            $query->whereNotNull('not_in_latest_snapshot_at');
        }

        $sort = (string) ($request->validated('sort') ?? 'local_name');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $query->orderBy(ltrim($sort, '-'), $direction);

        return InventoryItemResource::collection(
            $query->paginate($perPage)->withQueryString(),
        );
    }

    public function store(
        StoreInventoryItemRequest $request,
        Organization $organization,
        Branch $branch,
        CreateInventoryItem $createInventoryItem,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $availabilityMode = isset($validated['availability_mode'])
            ? AvailabilityMode::from((string) $validated['availability_mode'])
            : AvailabilityMode::Quantity;

        $item = $createInventoryItem->handle(
            $organization,
            $branch,
            new CreateInventoryItemData(
                localName: (string) $validated['local_name'],
                unit: (string) $validated['unit'],
                quantity: (int) $validated['quantity'],
                sku: $request->filled('sku') ? (string) $validated['sku'] : null,
                price: $request->filled('price') ? (string) $validated['price'] : null,
                lowStockThreshold: isset($validated['low_stock_threshold']) ? (int) $validated['low_stock_threshold'] : null,
                availabilityMode: $availabilityMode,
                manualStatus: $availabilityMode === AvailabilityMode::StatusOnly && isset($validated['manual_status'])
                    ? Availability::from((string) $validated['manual_status'])
                    : null,
                medicineId: isset($validated['medicine_id']) ? (string) $validated['medicine_id'] : null,
                productId: isset($validated['product_id']) ? (string) $validated['product_id'] : null,
            ),
            $user,
        );

        return (new InventoryItemResource($item))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Organization $organization, Branch $branch, InventoryItem $item): InventoryItemResource
    {
        $this->authorize('view', [$item, $branch]);

        return new InventoryItemResource($item->load(['medicine.ingredients', 'product']));
    }

    public function update(
        UpdateInventoryItemRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryItem $item,
        UpdateInventoryItem $updateInventoryItem,
    ): InventoryItemResource {
        /** @var User $user */
        $user = $request->user();

        $attributes = Arr::only($request->validated(), [
            'local_name',
            'sku',
            'unit',
            'price',
            'low_stock_threshold',
            'availability_mode',
            'manual_status',
        ]);

        $item = $updateInventoryItem->handle($item, $attributes, $user);

        return new InventoryItemResource($item);
    }

    public function destroy(
        Request $request,
        Organization $organization,
        Branch $branch,
        InventoryItem $item,
        ArchiveInventoryItem $archiveInventoryItem,
    ): Response {
        $this->authorize('delete', [$item, $branch]);

        /** @var User $user */
        $user = $request->user();
        $archiveInventoryItem->handle($item, $user);

        return response()->noContent();
    }

    public function adjustments(
        AdjustStockRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryItem $item,
        AdjustStock $adjustStock,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $movement = $adjustStock->handle(
            $item,
            new AdjustStockData(
                type: MovementType::from((string) $validated['type']),
                delta: $request->validated('quantity_delta') !== null ? (int) $validated['quantity_delta'] : null,
                setQuantity: $request->validated('set_quantity') !== null ? (int) $validated['set_quantity'] : null,
                reason: $request->filled('reason') ? (string) $validated['reason'] : null,
            ),
            $user,
        );

        $item = $item->refresh()->load(['medicine.ingredients', 'product']);

        return (new StockAdjustmentResource($movement, $item))
            ->response()
            ->setStatusCode(201);
    }

    public function confirmStock(
        ConfirmStockRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryItem $item,
        ConfirmStock $confirmStock,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $movement = $confirmStock->handle($item, $user);
        $item = $item->refresh()->load(['medicine.ingredients', 'product']);

        return (new StockAdjustmentResource($movement, $item))
            ->response()
            ->setStatusCode(200);
    }

    public function movements(
        StockMovementIndexRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryItem $item,
    ): AnonymousResourceCollection {
        $perPage = (int) ($request->validated('per_page') ?? 25);

        $movements = $item->movements()
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return StockMovementResource::collection($movements);
    }

    public function matchCandidates(
        MatchCandidatesRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryItem $item,
        MedicineSearchQuery $searchQuery,
    ): AnonymousResourceCollection {
        $query = (string) ($request->validated('q') ?? $item->local_name);
        $limit = (int) ($request->validated('limit') ?? 10);

        $medicines = $searchQuery->query($query)->limit($limit)->get();

        return MedicineMatchCandidateResource::collection($medicines);
    }

    public function match(
        MatchInventoryItemRequest $request,
        Organization $organization,
        Branch $branch,
        InventoryItem $item,
        MatchInventoryItem $matchInventoryItem,
    ): InventoryItemResource {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $item = $matchInventoryItem->handle(
            $item,
            new MatchInventoryItemData(
                medicineId: (string) $validated['medicine_id'],
                productId: isset($validated['product_id']) ? (string) $validated['product_id'] : null,
            ),
            $user,
        );

        return new InventoryItemResource($item);
    }

    public function bulkPublish(
        BulkPublishRequest $request,
        Organization $organization,
        Branch $branch,
        SetInventoryPublication $setInventoryPublication,
    ): AnonymousResourceCollection {
        return $this->setPublication($request, $branch, true, $setInventoryPublication);
    }

    public function bulkUnpublish(
        BulkPublishRequest $request,
        Organization $organization,
        Branch $branch,
        SetInventoryPublication $setInventoryPublication,
    ): AnonymousResourceCollection {
        return $this->setPublication($request, $branch, false, $setInventoryPublication);
    }

    private function setPublication(
        BulkPublishRequest $request,
        Branch $branch,
        bool $published,
        SetInventoryPublication $setInventoryPublication,
    ): AnonymousResourceCollection {
        $this->authorize('view', $branch);

        /** @var User $user */
        $user = $request->user();
        $itemIds = array_values((array) $request->validated('item_ids'));

        $items = InventoryItem::query()
            ->where('branch_id', $branch->getKey())
            ->whereIn('id', $itemIds)
            ->get();

        if ($items->count() !== count($itemIds)) {
            throw ValidationException::withMessages([
                'item_ids' => ['One or more inventory items do not belong to this branch.'],
            ]);
        }

        foreach ($items as $item) {
            $this->authorize('publish', [$item, $branch]);
        }

        $items = $setInventoryPublication->handle($branch, $itemIds, $published, $user);

        return InventoryItemResource::collection($items);
    }
}
