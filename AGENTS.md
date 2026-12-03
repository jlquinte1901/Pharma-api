# AGENTS.md — PharmaSpot Backend

Instructions for AI coding agents (and humans) working in this repository.
Read this file first. Then read the docs linked below that are relevant to your task.

## What this project is

PharmaSpot is a **multi-tenant pharmacy inventory management and medicine discovery platform**.
Pharmacies manage branch inventory (manually or via Excel/CSV import). Customers use a public PWA to find
nearby pharmacies that *report* having a medicine. This repository is the **Laravel REST API** that serves
three clients: the pharmacy portal, the platform admin app, and the customer PWA.

Availability data is **pharmacy-reported information, not a guarantee**. Correctness and honesty about data
freshness matter more than speed or convenience in every design decision.

## Tech stack

| Concern | Choice |
|---|---|
| Language / framework | PHP 8.3+, Laravel (current stable), modular monolith |
| Database | PostgreSQL 16+ with **PostGIS** (required, not optional) |
| Cache / queues / rate limits | Redis, Laravel Horizon |
| Auth | Laravel Sanctum (SPA cookie auth) + Fortify 2FA |
| Permissions | `spatie/laravel-permission` with teams (team = organization) |
| Search | PostgreSQL `pg_trgm` + full-text search (no Elasticsearch) |
| Spreadsheet parsing | `openspout/openspout` (streaming, chunked) |
| API docs | `dedoc/scramble` (OpenAPI generated from code) |
| Testing | Pest, Larastan (PHPStan), Laravel Pint |
| File storage | Private S3-compatible object storage (local disk only in dev) |

## Commands

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed          # dev seed data only
php artisan serve
php artisan horizon                 # queue workers (or: php artisan queue:work)

php artisan test                    # Pest: full suite
php artisan test --filter=CrossTenant
./vendor/bin/pint                   # format (must pass before commit)
./vendor/bin/phpstan analyse        # static analysis (must pass before commit)
composer audit                      # dependency vulnerabilities
php artisan scramble:export         # regenerate OpenAPI spec -> api.json
```

> Adjust commands if the repo uses Sail/Docker (`./vendor/bin/sail ...`). Check the README.

## Project structure

```
app/
  Domain/                      # business logic, grouped by module
    Tenancy/                   # organizations, branches, memberships, invitations
    Catalog/                   # medicines, products, aliases, suggestions
    Inventory/                 # inventory items, stock movements, public listings
    Imports/                   # ETL: parse, map, match, preview, load
    Discovery/                 # public search, nearby queries, ranking
    Audit/                     # audit logs
    Reports/                   # reporting queries
    (each module: Models/, Actions/, DTOs/, Enums/, Policies/, Events/, Jobs/)
  Http/
    Controllers/Api/V1/{Public,Tenant,Admin}/
    Requests/  Resources/  Middleware/
  Support/                     # cross-cutting helpers (TenantContext, Money, Geo)
database/migrations/  database/factories/  database/seeders/
routes/api/{public,tenant,admin}.php
tests/{Unit,Feature,Isolation,Imports}/
docs/
```

## Documentation index

| Doc | Read it when you are… |
|---|---|
| [docs/project-description.md](docs/project-description.md) | starting any task: domain, ERD, business rules, state machines |
| [docs/best-practices.md](docs/best-practices.md) | writing code: layering, patterns, DB, queues, testing |
| [docs/security.md](docs/security.md) | touching auth, tenancy, uploads, public API, logging, privacy |

If a doc and the code disagree, **stop and flag it**; do not silently pick one.

## Non-negotiable rules

1. **Tenant isolation.** Every tenant-owned query is scoped to the active organization. Never disable scopes or
   policies to "make a test pass". Cross-tenant access must be impossible, and tested.
2. **Public API reads only `public_listings`.** It never touches `inventory_items`, import tables, staff data,
   or audit logs. It never exposes exact quantities.
3. **Quantity changes go through one action** (`AdjustStock`), inside a transaction with a row lock, and always
   write an append-only `stock_movements` row. Never `->update(['quantity' => ...])` anywhere else.
4. **Freshness comes from `last_stock_confirmed_at` only.** Price, name, or metadata edits must not refresh it.
5. **Imports never delete.** A row missing from a file is flagged, never removed. Imports are idempotent
   (file hash) and require an explicit preview + approval step.
6. **Never auto-match medicines by name similarity alone.** Fuzzy matches are suggestions that need human
   confirmation. Strength and dosage form must match.
7. **Zero stock ≠ not listed ≠ unknown.** Keep these three states distinct in data, API, and logic.
8. **Never store or log a customer's precise location.** See `docs/security.md`.
9. **Never mark a location "verified" unless an admin actually verified it.** Declared ≠ verified.
10. **Return API Resources, never raw Eloquent models.** Validate with Form Requests. Authorize with Policies.
11. **Migrations are immutable once merged.** Add a new migration instead of editing an old one.
12. **No secrets in the repo.** Use environment variables; keep `.env.example` current.

## How to work (agent workflow)

1. Read this file and the relevant docs. Restate the task and list the files you expect to touch.
2. For non-trivial work, propose a short plan before writing code.
3. Implement in thin vertical steps: migration → model → policy → request → action → resource → controller → route → tests.
4. Write or update tests in the same change (see "Testing" in `docs/best-practices.md`).
5. Run `pint`, `phpstan`, and `php artisan test`. Fix failures; do not skip or delete tests.
6. If you change a response shape, regenerate OpenAPI (`scramble:export`) and note it in the PR, because the
   frontend repo consumes it.
7. Keep changes small and focused: one concern per PR.

## Ask before you…

- add a new Composer dependency;
- change an existing table in a way that affects data (rename/drop column, change type);
- change authentication, authorization, or tenancy mechanics;
- change a public or tenant response shape in a breaking way;
- add a new background job type or external service;
- delete or rewrite existing tests.

## Definition of done

- [ ] Behavior matches `docs/project-description.md` business rules.
- [ ] Policy + Form Request + Resource in place for every new endpoint.
- [ ] Tests added: happy path, validation, authorization, and **cross-tenant denial** for tenant endpoints.
- [ ] `pint`, `phpstan`, and tests pass locally.
- [ ] OpenAPI regenerated if the API changed.
- [ ] No N+1 queries on list endpoints; indexes exist for new filters.
- [ ] Audit log entry written for security-relevant or inventory-changing actions.
- [ ] No PII, secrets, or precise customer coordinates in logs.

## Conventions

- Code, comments, and commit messages in English. Conventional Commits (`feat:`, `fix:`, `refactor:`, `test:`, `docs:`, `chore:`).
- `declare(strict_types=1);` in every PHP file. Type-hint parameters and returns.
- Public identifiers are **UUIDs**. Never expose auto-increment IDs.
- Money: `numeric(12,2)` in DB, string in JSON, currency `PHP`. Never floats.
- Timestamps: UTC in DB and API (ISO 8601).
- Enums: native PHP backed enums, mirrored by DB check constraints where practical.
