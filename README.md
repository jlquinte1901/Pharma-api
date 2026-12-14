# PharmaSpot API

Laravel REST API for PharmaSpot: multi-tenant pharmacy inventory, safe spreadsheet imports, and public medicine discovery.

## Requirements

- PHP 8.3+ with `pdo_pgsql`
- PostgreSQL 16+ with **PostGIS**
- Composer
- Redis is recommended for production cache/queues; the local default is database-backed cache/queue.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Run queue and scheduler processes for imports, reminders, and pruning:

```bash
php artisan queue:work
php artisan schedule:work
```

Database defaults in `.env.example`:

```text
DB_DATABASE=pharmaspot
DB_USERNAME=postgres
DB_PASSWORD=
```

Tests use the separate `pharmaspot_testing` database configured in `phpunit.xml`.

## Demo data

`php artisan migrate:fresh --seed` creates:

- 3 active pharmacies: **Demo Pharmacy**, **CarePoint Pharmacy**, and **MediLink Pharmacy**
- 3 branches per pharmacy around Cagayan de Oro
- 100 active medicines in stock per pharmacy
- mixed availability and freshness: fresh, overdue, unknown, low stock, and out of stock
- published listings suitable for public search demos

Demo accounts (password `password`):

| Email | Role | Pharmacy |
|---|---|---|
| `demo-owner@pharmaspot.local` | Owner | Demo Pharmacy |
| `carepoint-owner@pharmaspot.local` | Owner | CarePoint Pharmacy |
| `medilink-owner@pharmaspot.local` | Owner | MediLink Pharmacy |
| `demo-staff@pharmaspot.local` | Staff | Demo Pharmacy (Downtown only) |
| `carepoint-staff@pharmaspot.local` | Staff | CarePoint Pharmacy (Gusa only) |
| `medilink-staff@pharmaspot.local` | Staff | MediLink Pharmacy (Center only) |

In the local environment, demo owners are seeded with 2FA enabled using the development-only
TOTP secret `JBSWY3DPEHPK3PXP` (and demo recovery codes). Staff accounts do not require 2FA.

Create a platform admin with:

```bash
php artisan platform:create-admin admin@pharmaspot.local --password=password
```

Platform admins also require 2FA.

## API contract

- Generated OpenAPI: [`api.json`](api.json)
- Regenerate with `php artisan scramble:export`
- Public config: `GET /api/v1/public/config`
- Health: `GET /api/v1/health` or `/up`

Sanctum SPA flow:

1. `GET /sanctum/csrf-cookie`
2. Send `X-XSRF-TOKEN` on state-changing requests
3. Keep the frontend origin in `SANCTUM_STATEFUL_DOMAINS` and `CORS_ALLOWED_ORIGINS`

## Verification

```bash
php artisan test --compact
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G --no-progress
composer audit
php artisan migrate --force
php artisan scramble:export --fail-on-unknown
```

Scramble reads model columns from the database. If you export against an empty database,
run migrations first or it will emit `MD001` warnings and may omit model fields.

## Documentation

- [Domain and business rules](.agents/skills/docs/project-description.md)
- [Engineering practices](.agents/skills/docs/best-practices.md)
- [Security and operations](.agents/skills/docs/security.md)
- [Agent conventions](AGENTS.md)
