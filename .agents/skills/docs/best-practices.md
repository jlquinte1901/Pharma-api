# Backend Best Practices

**Purpose:** how we write code in this Laravel API. Follow these patterns unless a documented decision says otherwise.

---

## 1. Architecture: modular monolith

One Laravel app, organized by **domain module** (`Tenancy`, `Catalog`, `Inventory`, `Imports`, `Discovery`, `Audit`, `Reports`).

Rules:
- Modules talk through **Actions**, **Events**, and **DTOs**, not by reaching into each other's internals.
- `Discovery` may read `public_listings`; it must never read `inventory_items`.
- Cross-module reads of another module's models are allowed only through that module's public query class or Action.
- No microservices, no premature abstraction. Extract only when a module has a proven reason.

### Request lifecycle

```
Route → Middleware (auth, tenant, throttle) → FormRequest (validate + authorize)
      → Controller (thin) → Action (business logic, transaction) → Resource (response)
```

| Layer | Responsibility | Must not |
|---|---|---|
| Controller | Map HTTP ↔ Action | Contain business logic or queries |
| FormRequest | Validation, input normalization | Perform side effects |
| Policy | Authorization | Be bypassed via `Gate::before` shortcuts |
| Action | One use case, wrapped in a transaction | Know about HTTP |
| Model | Relations, casts, scopes | Hold workflow logic |
| Resource | Shape the JSON | Query the DB (eager load beforehand) |
| Job | Async work | Hold unique business rules not in Actions |

### Action example

```php
<?php
declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

final class AdjustStock
{
    public function __construct(private readonly PublishListing $publish) {}

    public function handle(InventoryItem $item, AdjustStockData $data, User $actor): StockMovement
    {
        return DB::transaction(function () use ($item, $data, $actor) {
            /** @var InventoryItem $locked */
            $locked = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);

            $after = $locked->quantity + $data->delta;
            if ($after < 0) {
                throw new InsufficientStockException($locked, $data->delta);
            }

            $locked->update([
                'quantity' => $after,
                'last_stock_confirmed_at' => now(),   // BR-06
            ]);

            $movement = $locked->movements()->create([
                'type'           => $data->type,
                'quantity_delta' => $data->delta,
                'quantity_after' => $after,
                'reason'         => $data->reason,
                'user_id'        => $actor->id,
            ]);

            AuditLog::record($actor, 'inventory.adjusted', $locked, $movement->toArray());
            $this->publish->handle($locked);   // refresh public_listings

            return $movement;
        });
    }
}
```

## 2. Database

### Migrations
- One concern per migration. Never edit a merged migration; add a new one.
- Every foreign key has an index. Add composite FKs for tenant integrity: `branch_id` + `organization_id` referencing `pharmacy_branches(id, organization_id)`.
- Use DB-level constraints for invariants: `CHECK (quantity >= 0)`, partial unique indexes, enum check constraints.
- Enable extensions in an early migration: `postgis`, `pg_trgm`, `uuid-ossp`/`pgcrypto` as needed.
- Make migrations reversible where feasible; for destructive changes, use expand → migrate → contract across releases.

### Queries
- **No N+1.** Eager load (`with`) and use `Model::preventLazyLoading(! app()->isProduction())`.
- Never interpolate user input into SQL. Use bindings, including in `selectRaw`/`whereRaw`.
- Paginate every list endpoint. Cap `per_page` (max 100 for tenant, 50 for public).
- Select only needed columns on hot paths (public search).
- Use `lockForUpdate()` inside transactions for stock changes. Keep transactions short.
- Add indexes for each filter/sort you expose; confirm with `EXPLAIN ANALYZE` on realistic data.

### Spatial queries (PostGIS)

```php
// Branches within radius, with distance in km. All inputs are bound.
$rows = DB::table('public_listings as l')
    ->join('pharmacy_branches as b', 'b.id', '=', 'l.branch_id')
    ->whereRaw('ST_DWithin(b.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
        [$lng, $lat, $radiusKm * 1000])
    ->selectRaw('b.id, ST_Distance(b.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) / 1000 as distance_km',
        [$lng, $lat])
    ->orderBy('distance_km')
    ->limit(50)
    ->get();
```

Note the coordinate order: **longitude, latitude** for `ST_MakePoint`.

### Text search
- Normalize search input (lowercase, trim, strip punctuation) in one `SearchNormalizer`.
- Use `pg_trgm` GIN indexes on normalized names/aliases and full-text for multi-word queries.
- Fuzzy results are suggestions, never auto-confirmations (BR-10).

### Data types
- Primary and public IDs: UUID. Money: `numeric(12,2)`, serialized as string. Quantity: integer in the item's `unit`.
- Timestamps in UTC (`timestampTz`).
- Use soft deletes only on organizations, branches, inventory items. Never soft-delete ledgers.

## 3. Multi-tenancy

Defense in depth, all layers on:

1. **Route scoping:** tenant routes are `…/organizations/{organization}/branches/{branch}/…` with `->scopeBindings()` so a branch not in that organization returns 404.
2. **Middleware** `EnsureOrganizationMembership` resolves the organization, verifies membership, and sets `TenantContext` (also the spatie permission team id).
3. **Global scope** `BelongsToOrganization` on every tenant model, using `TenantContext`.
4. **Policies** on every model action; branch access checked against `branch_assignments` for staff.
5. **DB constraints:** composite FKs. Optional phase-2: PostgreSQL Row-Level Security using `SET LOCAL app.current_org`.
6. **Tests:** automated cross-tenant denial tests in CI.

```php
trait BelongsToOrganization
{
    protected static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $q) {
            if ($org = app(TenantContext::class)->organizationId()) {
                $q->where($q->getModel()->getTable().'.organization_id', $org);
            }
        });
        static::creating(function (Model $m) {
            $m->organization_id ??= app(TenantContext::class)->organizationId();
        });
    }
}
```

Rules:
- `withoutGlobalScopes()` is allowed **only** in Admin code or explicit system jobs, with a comment explaining why.
- Queue jobs for a tenant carry `organization_id` and re-establish `TenantContext` before touching data.
- Never trust an `organization_id` or `branch_id` from the request body; take it from the route.

## 4. Validation, authorization, responses

```php
final class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [InventoryItem::class, $this->route('branch')]);
    }

    public function rules(): array
    {
        return [
            'local_name' => ['required', 'string', 'max:200'],
            'sku'        => ['nullable', 'string', 'max:64'],
            'quantity'   => ['required', 'integer', 'min:0', 'max:10000000'],
            'unit'       => ['required', Rule::enum(StockUnit::class)],
            'price'      => ['nullable', 'decimal:0,2', 'min:0'],
        ];
    }
}
```

- Validate everything, including route-derived values and query params (`per_page`, `sort`, filters). Whitelist sortable columns.
- Use `$request->validated()` only. Never `$request->all()` into a model.
- Set `$fillable` explicitly; avoid `$guarded = []`.
- Always return **Resources**. Use separate resources per audience: `PublicListingResource`, `TenantInventoryItemResource`, `AdminInventoryItemResource`. Do not reuse a tenant resource on a public route.
- Consistent error shape (see API contract): `{ "message", "code", "errors?", "request_id" }`. Register one exception handler mapping domain exceptions → HTTP status + code.
- HTTP semantics: `201` create, `204` delete, `409` state conflicts (invalid import transition, duplicate file), `422` validation, `403` forbidden, `404` for out-of-tenant resources (do not leak existence), `429` rate limit.
- Support an `Idempotency-Key` header on non-idempotent POSTs that may be double-tapped on mobile (stock adjustments, approve import).

## 5. Queues, jobs, and imports

- Queue driver: Redis. Monitor with Horizon. Separate queues: `imports`, `default`, `notifications`.
- Jobs must be **idempotent** and safe to retry. Use `ShouldBeUnique` where relevant, set `tries`, `backoff`, `timeout`, and a `failed()` handler that moves the import to `failed` with an error summary.
- Parse spreadsheets **streaming and chunked** (OpenSpout); never load an entire file into memory. Enforce row, column, and size limits.
- Persist progress (`processed_rows`, `total_rows`) so the UI can poll.
- Each load chunk runs in its own transaction; row results are recorded so a retry skips already-applied rows.
- Imports call the same `AdjustStock` / `UpsertInventoryItem` actions as manual operations. No second code path for writing stock.
- Never delete. Snapshot mode flags missing items; it does not remove them (BR-07, BR-08).
- Store the raw row and normalized row for traceability; store match candidates for review.

## 6. Public API and caching

- Public endpoints read `public_listings` + `pharmacy_branches` only.
- Rate limit by IP (and by reporter token for availability reports). Use named limiters per group.
- Short-lived caching (30–60 s) is acceptable for search keyed by **coarse** location bucket and normalized query. Never cache keyed by precise coordinates.
- Include `generated_at` in responses so clients can show data age.
- Keep `public_listings` in sync via `PublishListing` (called from Actions) and a nightly reconciliation command (`listings:reconcile`) that repairs drift.

## 7. Testing

Use **Pest**. Tests are required for every behavior change.

| Suite | What it covers |
|---|---|
| `Unit` | Normalizers, matching, ranking, freshness/availability derivation, state machine |
| `Feature` | Endpoint happy path, validation, authorization, resource shape |
| `Isolation` | **Cross-tenant denial**: user from org A cannot read/write org B's branches, inventory, imports, reports, staff |
| `Imports` | Golden-file tests using messy real-world samples; idempotency (same file twice); snapshot vs partial; no deletions |
| Concurrency | Parallel stock adjustments never produce negative stock or lost movements |

```php
it('denies access to another organization\'s inventory', function () {
    [$orgA, $userA] = tenantWithOwner();
    [$orgB, , $branchB] = tenantWithBranch();

    actingAs($userA)
        ->getJson("/api/v1/tenant/organizations/{$orgB->id}/branches/{$branchB->id}/inventory")
        ->assertNotFound();    // orgB is outside userA's tenant; do not leak existence

    actingAs($userA)
        ->getJson("/api/v1/tenant/organizations/{$orgA->id}/branches/{$branchB->id}/inventory")
        ->assertNotFound();    // branch is not in orgA (scoped binding)

    actingAs($staffA)
        ->getJson("/api/v1/tenant/organizations/{$orgA->id}/members")
        ->assertForbidden();   // in-tenant but lacks permission
});
```

Also test:
- Public search never returns quantity, private fields, or unpublished items.
- Freshness is unaffected by price edits (BR-06).
- Ranking order across all five tiers.
- Out-of-stock, not-listed, and unknown are distinguishable in the response.

Use factories and a small deterministic seeder. No tests that depend on wall-clock time without `Carbon::setTestNow()`.

## 8. Code quality

- `declare(strict_types=1);`, typed properties, return types, `final` classes by default.
- Laravel Pint (Laravel preset) formatting. Larastan level 8 minimum (raise over time; no baseline growth).
- Prefer constructor injection and DTOs over arrays for Action inputs.
- Backed enums for statuses/types; no magic strings.
- Small methods, early returns, descriptive names. Comments explain *why*, not *what*.
- No dead code, no commented-out code, no `dd()`/`dump()` in commits.
- Domain exceptions (`InsufficientStockException`, `InvalidImportTransition`) instead of generic ones.

## 9. Observability and operations

- Structured JSON logs with a `request_id` correlated to the API error response. **Never** log PII, tokens, file contents, or customer coordinates.
- Error tracking (Sentry) with PII scrubbing.
- Health endpoints: `/up` (liveness) and a protected readiness check (DB, Redis, storage).
- Horizon metrics and alerts for failed jobs and queue latency.
- Scheduled commands: `listings:reconcile`, `imports:expire-stale`, `reminders:stale-stock`, `audit:prune` (per retention policy).
- Environments: local, staging (production-like, anonymized data), production. Config via env; `config:cache` in production.
- Automated daily DB backups, with a **tested restore** at least quarterly.

## 10. API documentation

- OpenAPI is generated from code with Scramble; keep Resources, FormRequests, and return types accurate so docs are correct.
- Export on every API change: `php artisan scramble:export`. The frontend generates TypeScript types from this file.
- Breaking changes require a new version (`/v2`) or a documented deprecation window. Additive changes are fine in `/v1`.

## 11. Git and review

- Trunk-based: short-lived branches, small PRs, Conventional Commits.
- CI on every PR: Pint (check), PHPStan, Pest, `composer audit`.
- PR template checks: tenancy considered, policy added, tests added, OpenAPI updated, audit log considered, no sensitive logging.
- Architecture decisions go in `docs/adr/NNNN-title.md` (context, decision, consequences).

## 12. Anti-patterns (do not do)

- Business logic in controllers, models' `boot` hooks, or Resources.
- `Model::unguard()`, `$guarded = []`, or `$request->all()`.
- Updating quantity or `last_stock_confirmed_at` outside `AdjustStock` / confirm action.
- Querying `inventory_items` from public endpoints.
- Returning Eloquent models or leaking internal IDs/columns.
- Matching or merging catalog entries by name similarity.
- Floats for money; auto-increment IDs in URLs.
- Swallowing exceptions or returning `200` with an error body.
- Skipping or deleting a failing test instead of fixing the cause.
