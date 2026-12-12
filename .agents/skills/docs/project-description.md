# PharmaSpot — Project Description (Backend Perspective)

**Purpose of this document:** the single source of truth for *what* the backend must do: domain, data model,
business rules, state machines, and API surface. Read before building or changing any feature.

---

## 1. Overview

PharmaSpot is a multi-tenant pharmacy inventory management and medicine discovery platform.

- **Pharmacies** get private workspaces to manage branch inventory, import existing Excel/CSV data, track stock
  movements, and choose what to publish.
- **Customers** use a public Progressive Web App to search for a medicine, see nearby participating pharmacies
  on a map and list, and compare *reported* availability, freshness, and distance.
- **Platform administrators** maintain the shared medicine catalog, review data quality, and handle reports.

**Defining feature:** connecting pharmacy-managed inventory to location-based medicine discovery. It is not a
mere directory, and not a POS replacement.

## 2. Problem and goals

| Audience | Problem |
|---|---|
| Pharmacies | Inventory lives in inconsistent spreadsheets/POS exports; re-encoding is costly; no easy way to be discoverable. |
| Customers | Don't know which nearby pharmacy carries a medicine; a directory doesn't say whether it's in stock. |

**Goals:** (1) isolated inventory workspaces per organization and branch; (2) safe ETL import; (3) manage
stock, prices, and movements; (4) a shared, clinically careful medicine catalog; (5) fast public search by
location; (6) honest freshness indicators; (7) audit trails and strong authorization.

## 3. Actors and roles

| Role | Scope | Can do |
|---|---|---|
| **Owner** | One organization (all its branches) | Manage org/branches, staff, imports, inventory, publishing, reports, audit log |
| **Staff** | Assigned branch(es) only | View/update inventory, adjust/confirm stock, low-stock review; import only with `inventory.import` permission |
| **Platform admin** | Global (not a tenant role) | Manage registrations, catalog, data quality, reports, audit; **not** day-to-day stock |
| **Customer** | Anonymous (no account in MVP) | Search, browse, view listings, report inaccuracies |

Rules:
- A user may belong to multiple organizations (`pharmacy_memberships`), with a role per organization.
- Staff **must** be assigned to at least one branch (`branch_assignments`); owners implicitly access all branches.
- Owners invite staff by email. Invitation tokens are stored hashed, are single-use, and expire after
  **72 hours** (configurable). Accepting an invitation creates the membership and branch assignments atomically.
- An organization must always keep at least one owner. The last owner cannot be demoted or removed.
- Staff responses expose only their assigned `branch_ids`; owners return `branch_ids: null` (all branches).
- Platform admin is a global role, separate from tenant roles, and requires 2FA.
- Registration collects *declared* business info; no document upload is required. Never represent declared
  data as verified.

## 4. Scope

**MVP:** auth + role permissions; organizations and branches with map pin; manual inventory; Excel/CSV import
with validation and preview; shared catalog + matching; stock, price, timestamps; public search; radius
discovery; preferred pharmacy (client-side); freshness indicators; basic reports, import history, audit logs.

**Later:** POS integrations, automated sync, purchase orders/suppliers, batches/expiry, customer accounts and
alerts, advanced analytics, road distance/travel time, pickup reservations.

**Out of scope (first release):** payments, delivery, POS replacement, prescription management,
diagnosis/treatment advice, mandatory customer accounts, forcing pharmacies to replace existing systems.

## 5. Modules

| Module | Responsibility |
|---|---|
| **Tenancy** | Organizations, branches (with geography), hours, memberships, branch assignments, invitations |
| **Catalog** | Medicines (generic identity), products (brand/pack), aliases, suggestions |
| **Inventory** | Branch-local items, stock adjustments, movement ledger, publishing → `public_listings` |
| **Imports** | Upload, parse, column mapping, matching, preview, approve, load, history, templates |
| **Discovery** | Public search, nearby branches, ranking, freshness/availability derivation |
| **Audit** | Append-only audit log |
| **Reports** | Tenant and platform reports (never cross-tenant leakage) |

## 6. Data model

### 6.1 Design principles

- One shared database; tenant data is scoped by `organization_id` and `branch_id`.
- **Inventory is branch-local and may be unmatched.** Imports always contain rows that don't match the catalog.
- **Catalog has two layers:** generic `medicines` (ingredient + strength + dosage form) and branded
  `medicine_products` (brand, manufacturer, pack size, barcode).
- **Public read model:** `public_listings` is a separate table containing only intended public fields.
- Composite foreign keys ensure a branch belongs to the organization it references.
- UUID primary keys for public-facing tables; soft deletes on organizations, branches, inventory items.

### 6.2 ERD

```mermaid
erDiagram
  USERS ||--o{ PHARMACY_MEMBERSHIPS : has
  PHARMACY_ORGANIZATIONS ||--o{ PHARMACY_MEMBERSHIPS : has
  PHARMACY_ORGANIZATIONS ||--o{ INVITATIONS : issues
  PHARMACY_ORGANIZATIONS ||--o{ PHARMACY_BRANCHES : owns
  PHARMACY_BRANCHES ||--o{ BRANCH_HOURS : has
  PHARMACY_BRANCHES ||--o{ BRANCH_ASSIGNMENTS : restricts
  USERS ||--o{ BRANCH_ASSIGNMENTS : assigned

  MEDICINES ||--o{ MEDICINE_INGREDIENTS : composed_of
  MEDICINES ||--o{ MEDICINE_PRODUCTS : has
  MEDICINES ||--o{ MEDICINE_ALIASES : known_as
  PHARMACY_ORGANIZATIONS ||--o{ CATALOG_SUGGESTIONS : submits

  PHARMACY_BRANCHES ||--o{ INVENTORY_ITEMS : stocks
  MEDICINES |o--o{ INVENTORY_ITEMS : matched_to
  MEDICINE_PRODUCTS |o--o{ INVENTORY_ITEMS : matched_to
  INVENTORY_ITEMS ||--o{ STOCK_MOVEMENTS : ledger
  INVENTORY_ITEMS ||--o| PUBLIC_LISTINGS : published_as

  PHARMACY_BRANCHES ||--o{ INVENTORY_IMPORTS : receives
  INVENTORY_IMPORTS ||--o{ INVENTORY_IMPORT_ROWS : contains
  PHARMACY_BRANCHES ||--o{ IMPORT_TEMPLATES : saves

  PUBLIC_LISTINGS ||--o{ AVAILABILITY_REPORTS : reported
  USERS ||--o{ AUDIT_LOGS : performs
```

### 6.3 Tables and key columns

**Tenancy**

| Table | Key columns / notes |
|---|---|
| `users` | id (uuid), name, email (unique), password, status, 2FA fields |
| `pharmacy_organizations` | id, name, status (`pending`/`active`/`suspended`), declared business info, soft deletes |
| `pharmacy_branches` | id, organization_id, name, address fields, `location geography(Point,4326)` + GIST index, `location_source` (`geocoded`/`pin_adjusted`/`gps`), `location_confirmed_at`, `verification_status` (`declared`/`verified`), `status`, phone, soft deletes. Composite unique `(id, organization_id)` |
| `branch_hours` | branch_id, day_of_week, opens_at, closes_at, is_closed (multiple rows per day allowed for split hours) |
| `pharmacy_memberships` | organization_id, user_id, role; unique `(organization_id, user_id)` |
| `branch_assignments` | user_id, branch_id, organization_id (composite FK to branch) |
| `invitations` | organization_id, email, role, branch_ids, token_hash, expires_at, accepted_at |

**Catalog**

| Table | Key columns / notes |
|---|---|
| `medicines` | id, generic_name, dosage_form, `fingerprint` (unique, normalized identity key), status (`active`/`deprecated`), `is_prescription_only` (nullable; see Open Questions) |
| `medicine_ingredients` | medicine_id, ingredient_name, strength_value, strength_unit (supports combination drugs) |
| `medicine_products` | id, medicine_id, brand_name, manufacturer, pack_size, pack_unit, barcode (nullable, unique when present), status |
| `medicine_aliases` | medicine_id or product_id, alias, `status` (`pending`/`approved`/`rejected`), `source` (`admin`/`import`/`pharmacy`) |
| `catalog_suggestions` | organization_id, submitted_by, proposed data (json), status (`pending`/`approved`/`rejected`/`merged`), resolved_by, resolved_to_medicine_id |

**Inventory**

| Table | Key columns / notes |
|---|---|
| `inventory_items` | id, organization_id, branch_id (composite FK), `local_name`, `sku`, `medicine_id` (nullable), `product_id` (nullable), `match_status` (`unmatched`/`suggested`/`confirmed`), `quantity` (int ≥ 0), `unit` (e.g. tablet/strip/box), `price` numeric(12,2) nullable, `low_stock_threshold`, `availability_mode` (`quantity`/`status_only`), `manual_status` (nullable), `is_published`, `last_stock_confirmed_at`, `not_in_latest_snapshot_at` (nullable), soft deletes |
| `stock_movements` | id, inventory_item_id, type (`receipt`/`sale_adjustment`/`damage`/`correction`/`import`/`confirmation`), quantity_delta, quantity_after, reason, user_id, import_id (nullable), created_at. **Append-only** |
| `public_listings` | inventory_item_id (unique), branch_id, medicine_id, product_id (nullable), `availability` (`in_stock`/`low`/`out_of_stock`), price (nullable), `last_stock_confirmed_at`, published_at. No quantities, no private fields |

Constraints:
- `CHECK (quantity >= 0)`.
- If `product_id` is set, `medicine_id` must equal that product's medicine (enforced in action + test; DB trigger optional).
- Unique `(branch_id, product_id) WHERE product_id IS NOT NULL`; unique `(branch_id, sku) WHERE sku IS NOT NULL`.
- Items with only `medicine_id` may legitimately repeat (different units); surface duplicates as a data-quality warning.
- Only items with a non-null `medicine_id` can be published.

**Imports**

| Table | Key columns / notes |
|---|---|
| `inventory_imports` | id, organization_id, branch_id, uploaded_by, `mode` (`snapshot`/`partial`), `status`, `file_hash`, file_path (private storage), original_filename, `column_mapping` (json), counts, error summary, timestamps |
| `inventory_import_rows` | import_id, row_number, `raw_data`, `normalized_data`, `match_candidates`, `matched_medicine_id`/`matched_product_id`, `match_status`, `action` (`create`/`update`/`skip`/`reject`), `error_code`, `error_message` |
| `import_templates` | branch_id/organization_id, name, column_mapping, created_by |
| `saved_matches` | organization_id, normalized local name (+ strength/form), medicine_id/product_id: remembers confirmed mappings so future imports auto-match |

**Cross-cutting**

| Table | Key columns / notes |
|---|---|
| `audit_logs` | actor_id, organization_id (nullable), action, subject_type, subject_id, before (json), after (json), ip, user_agent, created_at. **Append-only** |
| `availability_reports` | public_listing_id / inventory_item_id, branch_id, reason, note, status (`open`/`resolved`/`dismissed`), resolved_by, reporter_token_hash (rate limiting, not identity), created_at |
| `search_events` | anonymized: query term, medicine_id (if resolved), coarse grid cell (never precise coordinates), result_count, created_at |
| `platform_settings` | key/value for freshness thresholds, search radii, disclaimer text |

## 7. Business rules and invariants

| ID | Rule |
|---|---|
| BR-01 | Every tenant query is scoped to the active organization (and branch where applicable). |
| BR-02 | A branch must belong to the organization it references (composite FK + scoped route binding). |
| BR-03 | Quantity can never be negative. |
| BR-04 | Every quantity change creates a `stock_movements` row in the same transaction, under a row lock. |
| BR-05 | Movements and audit logs are append-only at the application layer: never updated, and never deleted by users. Only the scheduled retention job may prune audit logs older than the configured window. |
| BR-06 | `last_stock_confirmed_at` updates **only** on: stock adjustment, explicit "confirm stock", or an import row that carries a quantity. Price/name/metadata edits do not touch it. |
| BR-07 | Imports never delete records. |
| BR-08 | In **snapshot** mode, items absent from the file get `not_in_latest_snapshot_at` set; in **partial** mode, absent items are untouched. |
| BR-09 | The same file (hash) cannot be applied twice to the same branch and mode without an explicit override. |
| BR-10 | Medicines are never matched on name similarity alone; fuzzy results are suggestions requiring human confirmation. |
| BR-11 | Auto-match requires exact normalized generic + strength + dosage form, or an approved alias/saved match. |
| BR-12 | The catalog never merges medicines that differ in strength, dosage form, or ingredient set. |
| BR-13 | The public API reads only `public_listings` of active organizations/branches. |
| BR-14 | Public responses never include exact quantities. Price appears only if the pharmacy supplied and published it. |
| BR-15 | "Out of stock" (recorded zero), "Not listed" (no record), and "Unknown" (freshness expired) are distinct states. |
| BR-16 | Location is "declared" until a platform admin verifies it; the API must expose `verification_status` honestly. |
| BR-17 | Customer precise coordinates are used for the query only and never persisted or logged. |
| BR-18 | Staff only access branches they are assigned to. |
| BR-19 | Platform admins manage the catalog and platform data; they do not adjust tenant stock. |
| BR-20 | Every inventory-changing or security-relevant action writes an audit log entry. |
| BR-21 | Invitations are single-use, stored as a hash, and expire after 72 hours by default. Expired or revoked tokens are rejected. |
| BR-22 | Only owners manage staff, roles, branch assignments, invitations, reports, and audit logs. Staff receive `403`. |
| BR-23 | Reports and audit logs are always scoped to the active organization; they never include another tenant's rows. |
| BR-24 | Search analytics store the query term, resolved medicine, result count, and a rounded coarse grid cell only. Precise customer coordinates are never stored. |
| BR-25 | Import previews are side-effect free: they never create or change inventory. Inventory changes happen only on explicit approval, and snapshot absence marking is skipped when any row was rejected. |
| BR-26 | Platform settings are the canonical source for freshness thresholds, public radius options/cap, and the public disclaimer. Admin changes are audited, and the public config reflects them. |

## 8. Availability and freshness model

Two independent axes, never merged into one label.

**Availability** (what the pharmacy reports):

| Value | Derived from |
|---|---|
| `in_stock` | `quantity > low_stock_threshold` (mode `quantity`) or manual status |
| `low` | `0 < quantity <= low_stock_threshold` or manual status |
| `out_of_stock` | `quantity = 0` or manual status |
| `not_listed` | No published listing exists. **Derived by absence; never stored.** |

**Freshness** (how recent the report is), computed at query time from `last_stock_confirmed_at`:

| Value | Rule (configurable defaults, tune during pilot) |
|---|---|
| `fresh` | confirmed within **48 hours** |
| `overdue` | between 48 hours and **7 days** |
| `unknown` | older than 7 days (auto-expires) |

Do not store derived freshness; store the timestamp and compute, so thresholds can change without backfills.
A fresh quantity is still reported information, not a shelf guarantee. The API always returns the timestamp.

**Housekeeping.** Scheduled jobs keep derived/public data and analytics healthy:

- `listings:reconcile` (hourly) rebuilds public listings from published inventory and removes orphan listings.
- `stock:remind-stale` (daily 08:00) notifies owners of items not confirmed for 7+ days.
- `data:prune` (daily 03:00) removes expired invitations (30 days), old anonymized search events (30 days), and
  audit logs older than the retention period (365 days by default). Retention windows are configurable in
  `config/tenancy.php`.

## 9. Search ranking

Radius search with `ST_DWithin` on `geography` and distance sorting (straight-line). No road routing in MVP.
Radius options: 2 km, 5 km, 10 km, wider (admin-configurable cap).

Result tiers (within a tier, sort by distance ascending):

1. Matching medicine, available (`in_stock`/`low`), **fresh**.
2. Matching medicine, available, **overdue**.
3. Matching medicine, available, freshness **unknown**.
4. Matching medicine, **out_of_stock** (reported).
5. Other nearby pharmacies with no listing (optional alternatives; `not_listed`).

Each result carries `rank_tier`, `availability`, `freshness`, `distance_km`, `last_confirmed_at`.

## 10. Import pipeline

### 10.1 ETL stages

1. **Extract:** upload CSV, XLSX, or ODS (legacy `.xls` must be converted to `.xlsx`), enforce size and row limits, store privately, compute a SHA-256 file hash, and read the first sheet.
2. **Transform:** detect the header row (first 25 rows), map common header aliases (for example *Item Description*, *Stock Qty*, *SRP (PHP)*, *Available*, *Barcode*), allow a manual mapping override, normalize units/prices, validate quantity and availability, detect duplicate rows, and match to the catalog.
3. **Preview:** classify each row as create / update / skip / reject, retain the raw and normalized data, and surface unresolved matches for review. Confirming a match remembers it as a saved match for that organization.
4. **Load:** after explicit approval, apply rows in chunks inside transactions, write stock movements and audit entries, then record results. Import jobs are queued so large files do not block web requests.

### 10.2 State machine

```
uploaded → parsing → parsed → mapped → previewing → previewed → approved → loading → completed
                                   │         │            │          │          └──► failed
                                   └─────────┴────────────┴──────────┴──► cancelled / expired
```

- Transitions are enforced in one place (`ImportStateMachine`); invalid transitions return `422` validation errors.
- Jobs are idempotent and chunked; a retry must never double-apply a row.
- Applying the same file hash to the same branch and mode is blocked unless `force=true` is explicitly sent.
- In snapshot mode, items absent from the file get `not_in_latest_snapshot_at`. Absence marking is skipped when
  any row was rejected, so an unreadable row cannot make an existing item look absent. Imports never delete items.
- Uploaded files are retained privately only as long as the retention policy requires.

### 10.3 Matching strategy (ordered)

1. Normalize (case, punctuation, `tab`→`tablet`, `cap`→`capsule`, unit parsing `mg`/`mcg`/`g`/`ml`).
2. Barcode match to an active product.
3. Saved match for this organization (previously confirmed during import review).
4. Approved alias match.
5. Brand/product match, then exact generic + strength + dosage form.
6. Multiple exact candidates → `suggested`, requires human confirmation. Fuzzy name similarity alone is never
   accepted automatically.
7. Otherwise `unmatched`. The row is still imported as an unpublished local item.

## 11. API surface

Three route groups, each with its own middleware, rate limits, and Resources:

| Group | Prefix | Auth | Purpose |
|---|---|---|---|
| Public | `/api/v1/public` | none | Search, nearby branches, branch detail, geocoding proxy, availability reports, config |
| Tenant | `/api/v1/tenant/organizations/{organization}/…` | Sanctum + membership | Branches, inventory, imports, staff, reports, audit |
| Admin | `/api/v1/admin` | Sanctum + platform admin + 2FA | Registry, catalog, data quality, reports, settings |

Import endpoints live under
`/tenant/organizations/{organization}/branches/{branch}/imports`: list, upload, show, rows, row match
confirmation, mapping override, approve, and cancel. Reusable column layouts are stored under
`…/import-templates`.

The admin surface covers the organization/branch registry, medicine and product maintenance, alias review,
catalog-suggestion resolution, platform summaries/data-quality reports, and platform settings. Data quality
includes pending reviews, unverified branches, unmatched inventory, and duplicate inventory groups.

The detailed request/response contract lives in the frontend repo (`docs/api-contract.md`); the generated
OpenAPI spec from this repo is authoritative if they ever differ.

## 12. Non-functional requirements (proposed targets, validate in pilot)

- Public search p95 < 500 ms at pilot scale (≈ 50 branches, ≈ 100k listings).
- Import of 10,000 rows completes in < 5 minutes without blocking web requests.
- Zero cross-tenant data exposure (verified by automated isolation tests in CI).
- Daily automated backups with a tested restore procedure.
- Public API rate-limited and cacheable for short periods.

## 13. Glossary

| Term | Meaning |
|---|---|
| Organization | A pharmacy business (tenant) |
| Branch | A physical pharmacy location with its own coordinates and inventory |
| Medicine | Generic identity: ingredient(s) + strength + dosage form |
| Product | A branded/packaged form of a medicine |
| Inventory item | A branch-local stock record, matched or unmatched |
| Listing | The public, sanitized view of a published inventory item |
| Freshness | How recently stock was confirmed |
| Snapshot / Partial | Import modes: the file is the full inventory / only selected changes |

## 14. Open questions (resolve before or during pilot)

1. Initial catalog source: Philippine FDA registered-products data, Philippine National Formulary, or a curated seed? Confirm licensing and format.
2. How are prescription-only medicines displayed publicly? Check local pharmacy and FDA rules; `is_prescription_only` supports hiding or flagging.
3. Final freshness thresholds (48h / 7d are starting points, now admin-configurable through platform settings).
4. Whether pharmacies are comfortable publishing price; default to **unpublished price**, opt-in.
5. Retention period for uploaded import files (initial defaults: invitations and search events 30 days, audit logs 365 days).
6. Geocoding/map provider (commercial or self-hosted); OSM public servers are not for production traffic.
7. Data Privacy Act (RA 10173) obligations: privacy notice, retention policy, registration thresholds.
