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
.agents/skills/docs/
```

## Documentation index

| Doc | Read it when you are… |
|---|---|
| [.agents/skills/docs/project-description.md](.agents/skills/docs/project-description.md) | starting any task: domain, ERD, business rules, state machines |
| [.agents/skills/docs/best-practices.md](.agents/skills/docs/best-practices.md) | writing code: layering, patterns, DB, queues, testing |
| [.agents/skills/docs/security.md](.agents/skills/docs/security.md) | touching auth, tenancy, uploads, public API, logging, privacy |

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
8. **Never store or log a customer's precise location.** See `.agents/skills/docs/security.md`.
9. **Never mark a location "verified" unless an admin actually verified it.** Declared ≠ verified.
10. **Return API Resources, never raw Eloquent models.** Validate with Form Requests. Authorize with Policies.
11. **Migrations are immutable once merged.** Add a new migration instead of editing an old one.
12. **No secrets in the repo.** Use environment variables; keep `.env.example` current.

## How to work (agent workflow)

1. Read this file and the relevant docs. Restate the task and list the files you expect to touch.
2. For non-trivial work, propose a short plan before writing code.
3. Implement in thin vertical steps: migration → model → policy → request → action → resource → controller → route → tests.
4. Write or update tests in the same change (see "Testing" in `.agents/skills/docs/best-practices.md`).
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

- [ ] Behavior matches `.agents/skills/docs/project-description.md` business rules.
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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
