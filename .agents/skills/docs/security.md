# Backend Security

**Purpose:** security and privacy requirements for the PharmaSpot API. Treat every item as a requirement, not a suggestion.
Pharmacy inventory is commercially sensitive, staff data is personal data, and customer location is sensitive.

---

## 1. Threat model summary

| Threat | Example | Primary controls |
|---|---|---|
| Cross-tenant data access | Pharmacy A reads Pharmacy B's stock | Scoped bindings, global scope, policies, composite FKs, isolation tests, optional RLS |
| Account takeover | Credential stuffing on owner accounts | Rate limiting, 2FA, strong password rules, session hardening |
| Privilege escalation | Staff imports/edits beyond branch | Role + branch assignment checks in policies |
| Malicious upload | Macro/formula/oversized/zip-bomb file | Type allowlist, size/row limits, streaming parse, private storage |
| Public API abuse | Scraping all stock, report spam | Rate limits, data minimization, pagination caps, report throttling |
| Data leakage via public API | Exact quantities, private items exposed | `public_listings` read model, dedicated Resources |
| Location privacy breach | Customer coordinates in logs | Never persist/log; strip query strings at the proxy |
| Data tampering / repudiation | Stock silently altered | Append-only movements and audit logs |
| Injection | SQLi, mass assignment, XSS via stored text | Bindings, FormRequests, `$fillable`, output encoding on the client |
| Supply chain | Vulnerable dependency | `composer audit` in CI, lockfile, minimal dependencies |

## 2. Authentication

- **Sanctum SPA cookie authentication** for the pharmacy portal and admin app. No bearer tokens stored in browser JS.
- Frontends call `GET /sanctum/csrf-cookie` first, then send `X-XSRF-TOKEN` on state-changing requests.
- Apps live on sibling subdomains of one parent domain; configure `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`, and CORS with `supports_credentials=true` and an **explicit origin allowlist** (never `*`).
- Session cookies: `Secure`, `HttpOnly`, `SameSite=Lax`, database or Redis driver, short idle timeout for admin, session regeneration on login, invalidation on logout and password change.
- **2FA (TOTP) required** for platform admins and organization owners; staff encouraged. Provide recovery codes.
- Password policy: minimum 12 characters, check against breached passwords (`Password::min(12)->uncompromised()`), no composition theatre. Hash with bcrypt/argon2 (Laravel default).
- Login, password reset, 2FA, and invitation endpoints have strict throttling (per IP **and** per account).
- Generic error messages on login/reset to avoid account enumeration.
- Email verification required before an organization can be activated.
- Staff accounts are **invite-only**: single-use, hashed, expiring tokens (e.g., 72 h); the token is never logged.
- Admin accounts are created by seeding/CLI, never by public registration.

## 3. Authorization

- **Policies for every model.** Controllers call `authorize` (via FormRequest or explicitly). No endpoint ships without a policy test.
- Use `spatie/laravel-permission` with teams; team = organization. Platform admin is a *global* role with no team.
- Policy checks always include: (a) membership in the organization, (b) role/permission, (c) branch assignment for staff, (d) record belongs to the route's organization/branch.
- Return **404** (not 403) when a resource is outside the user's tenant, so existence is not leaked. Return 403 when the resource is in their tenant but they lack permission.
- Never take `organization_id`, `branch_id`, or `user_id` for ownership from the request body.
- Sensitive actions (role changes, member removal, bulk publish, import approve, location change) are audit-logged.
- Admin endpoints are separate controllers and routes. Never reuse tenant controllers with a "is admin" shortcut.

### Permission matrix (MVP)

| Action | Owner | Staff | Platform admin |
|---|---|---|---|
| Manage organization/branches | ✅ | ❌ | ✅ (registry/status) |
| Manage staff & invitations | ✅ | ❌ | ❌ |
| View inventory | ✅ | ✅ (assigned branches) | ❌ |
| Adjust/confirm stock | ✅ | ✅ (assigned branches) | ❌ |
| Import inventory | ✅ | ✅ if `inventory.import` | ❌ |
| Publish/unpublish items | ✅ | ✅ if `inventory.publish` | ❌ |
| View audit log | ✅ (own org) | ❌ | ✅ (all) |
| Manage catalog | ❌ (suggest only) | ❌ | ✅ |
| Verify branch location | ❌ | ❌ | ✅ |

## 4. Tenant isolation

See `docs/best-practices.md` §3 for the mechanism. Security requirements on top:

- Isolation tests exist for **every** tenant endpoint and run in CI. A new tenant endpoint without a denial test fails review.
- Reports, exports, and aggregates are computed per organization. Platform-wide reports are aggregate-only and never reveal a tenant's item-level data to another tenant.
- Background jobs, scheduled commands, and notifications re-establish tenant context explicitly.
- Cache keys for tenant data include the organization id.
- File paths in storage are namespaced by organization and use UUIDs, not user-supplied names.

## 5. Public API hardening

- Reads **only** from `public_listings` and public branch fields. No joins to private tables, no staff names, no import files, no exact quantities (BR-14).
- Dedicated `Public*Resource` classes with an explicit allowlist of fields.
- Only listings whose organization **and** branch are `active` are visible. Suspended tenants disappear immediately.
- Rate limits per IP: search, geocode proxy, branch detail, and a stricter limit for `POST availability-reports`.
- Cap `per_page`, radius, and query length. Reject empty/overbroad queries that would enumerate everything.
- Availability reports: honeypot or lightweight challenge if abused; anonymized reporter token hash for throttling only; length-limited, sanitized free text; never auto-change stock from a report.
- Geocoding proxy keeps the map-provider API key on the server; cache and throttle it.
- Return `Cache-Control: public, max-age=30` (or less) only on cache-safe responses; `no-store` on anything personalized.
- Always include `generated_at`; never imply guaranteed availability.

## 6. File upload and import security

| Control | Requirement |
|---|---|
| Allowlist | `.xlsx`, `.csv`, `.ods` (legacy `.xls` must be converted); verify the extension and read only the first sheet |
| Size & shape limits | Max file size 10 MB and max 20,000 rows by default, configurable in `config/imports.php` |
| Storage | Private object storage, never under `public/`; random UUID filenames; original name stored as metadata only |
| Access | Download only through authorized, time-limited signed URLs, and only for the owning org |
| Parsing | OpenSpout reader with a bounded row limit; only the first sheet; password-protected or macro-enabled files are not accepted; parsing runs in a queued job with a single attempt |
| Content | Treat every cell as untrusted text. Cap string length. Strip control characters. Never `eval`, never use cell content in shell/paths/SQL |
| Formula injection | Cells beginning with `=`, `+`, `-`, `@` are treated as text on import. When **exporting** CSV/XLSX (reports, error files), prefix such cells with `'` |
| Malware | Optional ClamAV scan hook before parsing (recommended for production) |
| Retention | Delete raw files after the configured retention period; keep row-level results |
| Abuse | Per-organization upload rate limit and concurrent-import cap |

## 7. Input validation and injection

- All input goes through Form Requests. Whitelist filters and sortable columns.
- SQL: bindings only; no string concatenation, including `orderBy` from user input and `whereRaw`.
- Mass assignment: explicit `$fillable`; never `$request->all()`.
- Stored text (item names, notes, report notes) is stored as plain text. The API returns JSON only; **the frontend is responsible for output encoding**, and the backend must never return HTML built from user input.
- Reject unexpected content types. JSON APIs set `Accept: application/json` handling consistently (no HTML error pages).
- Server-side URL fetching (if ever added) must use an allowlist to prevent SSRF.

## 8. Transport, headers, CORS

- HTTPS everywhere; HSTS in production; redirect HTTP → HTTPS.
- Response headers: `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: DENY` (or CSP `frame-ancestors 'none'`), restrictive `Permissions-Policy` (geolocation only where the PWA needs it, set on the frontend host).
- CORS: explicit allowlist of the three frontend origins; credentials only for tenant/admin groups; public group needs no credentials.
- Disable debug mode and detailed error pages in production (`APP_DEBUG=false`). Errors return the standard shape with a `request_id`, no stack traces.

## 9. Secrets and configuration

- Secrets live in environment variables / a secret manager; never in git, logs, or error reports.
- `.env.example` documents required variables without real values. Rotate keys if ever exposed.
- Separate credentials per environment. DB user for the app has least privilege (no superuser, no DDL in production runtime; migrations run with a separate role).
- Third-party keys (map/geocoding, Sentry) are scoped and restricted by IP/domain where the provider allows.
- `APP_KEY` rotation procedure documented.

## 10. Privacy and personal data (Philippine Data Privacy Act, RA 10173)

- **Customer location:** used transiently to compute a query. Do **not** store precise coordinates, and do not log them. Configure the reverse proxy to omit query strings for `/api/v1/public/*` from access logs. Anonymous `search_events` store only a coarse grid cell (e.g., ~1–2 km) and the query term.
- No customer accounts in MVP; no customer identifiers (cookies, device IDs) are stored by the backend beyond the hashed rate-limit token.
- **Staff data** (names, emails) is personal data: collect the minimum, restrict visibility to the owning organization, and delete or anonymize on removal per retention policy.
- Maintain a privacy notice, a retention schedule (audit logs, import files, search events), and a process for access/deletion requests.
- Check whether registration with the National Privacy Commission or a Data Protection Officer is required for your processing scale.
- Logs and Sentry events must scrub emails, tokens, IPs where not needed, and any coordinates.

## 11. Audit logging

- Append-only `audit_logs` (no update/delete at the application layer; consider revoking UPDATE/DELETE privileges at the DB level).
- Log: authentication events (login, failed login, 2FA changes), membership/role changes, branch/location changes, imports (upload, approve, result), stock adjustments, publish/unpublish, catalog changes, admin actions, location verification.
- Record actor, organization, action, subject, before/after (excluding secrets), IP, user agent, timestamp.
- Owners can view their organization's log; admins can view all. Neither can alter it.

## 12. Operations security

- Dependencies: pin via lockfile; `composer audit` and automated update PRs; remove unused packages.
- CI secrets are masked; production deploys require review/approval.
- Backups: encrypted, daily, off-site, with a documented and tested restore.
- Principle of least privilege for infrastructure access; MFA on cloud/Git/CI accounts.
- Incident response: document who to contact, how to revoke sessions/keys, how to take a tenant offline (`suspended` status), and how to notify affected parties (including regulatory breach-notification timelines).
- Pre-pilot: run a basic security review (OWASP ASVS L1 checklist) and a dependency scan; consider an external penetration test before wider rollout.

## 13. Security checklist for every PR

- [ ] New endpoint has a Policy, a Form Request, and a Resource (no raw models).
- [ ] Route uses scoped bindings; no ownership IDs taken from the body.
- [ ] Cross-tenant denial test added (and passes).
- [ ] Public endpoints expose only allowlisted fields; no quantities.
- [ ] Inputs validated with limits (length, size, range); sortable/filterable columns whitelisted.
- [ ] No raw SQL with interpolated input.
- [ ] Sensitive action writes an audit log.
- [ ] No secrets, PII, tokens, or coordinates in logs or error messages.
- [ ] Rate limiting applied appropriately to the route group.
- [ ] New dependency justified and audited.

## 14. Things an agent must never do

- Disable or bypass a policy, global scope, CSRF protection, or rate limiter to get something working.
- Add a debug route, backdoor, or hard-coded credential.
- Log request bodies, uploaded file contents, tokens, or coordinates.
- Add public fields to a Resource without confirming they are intended for customers.
- Use `withoutGlobalScopes()` in tenant code.
- Mark a branch location as verified from application code that is not an admin verification action.

## 15. Phase 9 hardening baseline (implemented)

- `SecurityHeaders` middleware sets `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies`, and HSTS only on HTTPS/production responses.
- `GET /api/v1/health` checks database, cache, and storage and returns `503` when degraded. Laravel's `/up`
  remains available for simple liveness checks.
- CORS uses an explicit origin allowlist and explicit methods/headers; credentials remain enabled for the SPA.
- Logs include the request id in the Monolog `extra` context. Request bodies, tokens, and coordinates are never
  logged by application code.
- Named rate limiters cover login, password reset, 2FA, tenant APIs, admin APIs, public search/geocode/config,
  availability reports, and inventory uploads.
- `.github/workflows/backend.yml` runs tests, Pint, PHPStan, `composer audit`, and the OpenAPI diff check against
  a PostGIS service.

## 16. Production readiness runbook

Before exposing the API to real users:

1. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` to the HTTPS origin, and
   `SESSION_SECURE_COOKIE=true`. Keep `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS` to real hosts only.
2. Run `php artisan migrate --force`, clear/rebuild config and route caches, and run one queue worker plus
   `php artisan schedule:work` (or cron for `schedule:run`).
3. Back up PostgreSQL with PostGIS using `pg_dump`, encrypt the dump, copy it off-site, and test a restore into a
   separate database at least once per release cycle.
4. Keep the app database role least-privileged; run migrations with a separate DDL role.
5. Terminate TLS at the proxy, set `TRUSTED_PROXIES` to the proxy IPs/CIDRs, forward only the required headers,
   and configure the proxy to omit query strings from `/api/v1/public/*` access logs so coordinates are not retained.
6. Verify `/api/v1/health` and `/up` from the load balancer, monitor `429` and `5xx` rates, and alert on failed
   queue jobs and stale imports.
7. Rotate `APP_KEY` only with the documented key-rotation procedure; rotate database, map, and mail credentials
   on staff changes or suspected exposure.
8. Keep the incident-response contacts, tenant suspension procedure, and breach-notification timeline current.
