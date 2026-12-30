# TrackRide — Architecture

> Distilled from [architecture-and-implementation-plan.md](architecture-and-implementation-plan.md)
> (the full plan, incl. milestone history and ADR rationale). Companion docs:
> [Security & privacy](security-and-privacy.md) · [Hosting requirements](hosting-requirements.md) · [API v1](api-v1.md)

## Principle: boring, synchronous, hostable anywhere

TrackRide is a Laravel application designed to run on the cheapest ordinary PHP shared hosting:
**PHP + MySQL/MariaDB only.** There are no queue workers, no Redis, no WebSockets, no Docker and no
Node.js on the production server. Everything happens inside ordinary HTTP requests or short
cron-invoked Artisan commands (`QUEUE_CONNECTION=sync`, cache/session in MySQL, adaptive HTTP
polling instead of push). See *Hosting requirements* for the exact minimum spec.

## Stack

| Area | Choice |
|---|---|
| Runtime | Laravel 13, PHP `^8.3` (Composer platform pinned to 8.3.38 so the lockfile resolves Symfony 7.4 and installs on 8.3+) |
| Database | MySQL 8.x or MariaDB ≥ 10.6 (`utf8mb4`, InnoDB, foreign keys) |
| Dispatcher/customer UI | Blade + Alpine.js, Leaflet for maps; assets built with Vite in CI and shipped prebuilt |
| Driver app | Native Android (future milestone) against the frozen [API v1](api-v1.md) |
| Device auth | Hashed, revocable per-device bearer tokens (`driver_devices`) |
| QR codes | `bacon/bacon-qr-code` (pure PHP; SVG in-browser, PNG via GD for e-mail) |
| Scheduling | Host cron → `php artisan schedule:run` (pruning jobs only) |

## System overview

```
Dispatcher (browser) ──session──▶ Laravel web UI ──▶ MySQL
Driver phone (Android) ──device token──▶ /api/v1/device/* ──▶ MySQL
Customer (browser) ──tracking token──▶ /t/{token} page ──poll──▶ /api/v1/public/tracking/{token}
Simulator (CLI) ──same services──▶ RouteProgressService / LocationIngestService
Cron ──▶ locations:prune, pairings:prune
```

## Tenancy

One codebase, SaaS-ready from day one: **every company-owned table carries `company_id`**
(foreign key, indexed). The canonical tenant key is that column — never a client-supplied value.

- `TenantContext` (Support) resolves the scope mode per request: `tenant` (web user or device ⇒
  fixed `company_id`), `platform` (`platform_admin` user ⇒ cross-company *metadata only*),
  `system` (console/installer — unscoped, callers set `company_id` explicitly), `public`
  (tracking-token resolution only).
- `CompanyScope` + `BelongsToCompany` apply the tenant scope automatically and stamp
  `company_id` on creation from the authenticated principal.
- Policies (`DriverPolicy`, `RoutePolicy`, `StopPolicy`, `CompanySettingPolicy`,
  `DriverDevicePolicy`, `UserPolicy`) deny `platform_admin` users on all tenant resources and
  check company equality for tenant users. Role middleware enforces the same separation at the
  route level (`EnsureTenantUser` / `EnsurePlatformAdmin` / `EnsureCloudEdition`).

### Roles (all on the single `users` table)

| Role | Scope | Purpose |
|---|---|---|
| `platform_admin` | global (`company_id` NULL, DB `CHECK` constraint) | SaaS operator: company metadata list, suspend/reactivate. Never sees tenant customer data. Cloud edition only; created via `trackride:platform-admin` Artisan command |
| `admin` | one company | Company owner/governor: settings, SMTP, user management, device pairing/revocation, audit log — plus all dispatcher powers |
| `dispatcher` | one company | Daily operations: routes, stops, tracking links, monitoring |

Drivers are deliberately **not** users: a `Driver` is an employee record (routes are assigned to
them); the phone authenticates with a device token, never a password. A driver may optionally
link a login account (`drivers.user_id`) if they also dispatch.

## Domain model (summary)

Full column-level schema: plan §3. Relationships:

```
Company ──< Users (platform_admin has company_id NULL)
        ──1:1── CompanySetting (visibility defaults, retention, mail_*, …)
        ──< Drivers ──< DriverDevices (1 active at a time; history kept)
        │           └──< DevicePairingTokens (10-min, single-use invitations)
        └──< Routes ──< Stops (position = visit order, unique per route)
                        └──1:1── TrackingLink (hashed customer token)
Driver  ──1:1── Location (latest ping, upsert)  · · · < LocationHistories (optional, pruned)
Route   ──< LocationHistories / Locations (current route's pings)
Any     ──< AuditEvents (actor_type user|device|system)
Stop address ── GeocodeCache (per-company address → coordinates)
Route   ──1:1── RouteImportToken (M1.5 driver handoff QR, additive migration)
```

Key invariants:

- **Routes:** many per driver per day are normal (morning/afternoon rounds); at most one
  `active` at a time (enforced transactionally — MySQL has no partial unique indexes).
  `routes.company_id` always equals its driver's company (set server-side at creation;
  `drivers.company_id` is immutable). `Route::driverCompany()` (`hasOneThrough` via Driver)
  exists for convenience and is test-verified to agree with the direct FK.
- **Stops:** `position` is the visit sequence (unique per route). Current stop = lowest
  non-final position; queue counts and customer ETA derive from `position` + `status` on read —
  nothing order-related is stored redundantly. Status machine
  `pending → en_route → arrived → in_service → completed` (+ `skipped`/`cancelled`), enforced
  server-side with row locks; duplicate driver actions are idempotent.
- **Locations:** `locations` holds exactly one row per driver (upsert on every accepted ping —
  the customer poll reads one row). `location_histories` is written only when the company
  enables it, deduplicated by `client_event_id`, and pruned by retention.
- **Tokens:** tracking links, pairing tokens, route-import tokens and device credentials are
  all 32-byte random values stored only as SHA-256 hashes; raw values are shown/emailed once.

## Services (all synchronous — no workers, by design)

| Service | Responsibility |
|---|---|
| `PairingService` | Pairing-token mint/exchange (latest pairing revokes previous devices), device revocation |
| `TrackingTokenService` | Customer link create/rotate/revoke/resolve (generic failure response) |
| `CustomerVisibilityService` | The privacy core: builds the allowlisted customer payload; the *only* place coordinates can enter a customer response |
| `RouteProgressService` | Route start/end, stop transitions, reorder (pending stops only), queue counts |
| `LocationIngestService` | Active-route validation, latest-location upsert, optional history, `last_seen_at` touch |
| `GeocodingService` | Optional per-company address → coordinates (Nominatim-format adapter, cached); map-pin fallback in the UI |
| `RouteImportService` | Driver handoff QR tokens: mint/rotate/revoke, device exchange, QR PNG/SVG rendering, e-mail sending |
| `CompanyMailService` | DB-stored SMTP → runtime config (precedence DB > env > log), test mail, hostile-host rejection |
| `AuditLogger` | Synchronous `audit_events` writes inside the action's transaction where feasible |
| `InstallerService` | Host checks, DB test/write, migrate, company+admin creation, install lock |

## Request flows

**Daily operations.** Dispatcher creates a route and stops in the web UI (coordinates via
geocoder lookup, map pin, or typed). Each stop gets a tracking link to share manually
(WhatsApp/e-mail/SMS — no provider integrations in MVP). The driver phone, once paired, fetches
`GET /api/v1/driver/route/current`, then: start route → `depart` (this is the moment live
visibility is granted to that customer) → location pings every 10–15 s → `arrive` → `complete`
→ next stop. The customer page polls the public endpoint at a server-provided interval
(120 s → 10 s as the appointment approaches, stops when final).

**Driver handoff (M1.5).** From a route, an admin/dispatcher can e-mail the driver a QR code
(attachment, token only — no route data) or download it for any channel. The paired work phone
exchanges it via `POST /api/v1/device/route-import` and loads the live route. Cancelling or
reassigning the route revokes outstanding tokens.

**Background work.** Only pruning exists, via cron: expired pairing tokens daily, location
history beyond retention daily. There is deliberately nothing else to queue.

## Frontend

Blade views with Alpine.js (polling, stop reordering) and Leaflet (stop-editor pin placement,
customer live map — loaded only when the server authorizes a location). Assets are built with
Vite in CI and shipped in the release ZIP; the production server never runs Node. Retry/backoff
and visibility handling live in `resources/js/customer-tracking.js`.

## Testing & CI

PHPUnit feature tests against a real MySQL/MariaDB database (no SQLite divergence), run in
GitHub Actions across PHP 8.3/8.4/8.5 × MySQL 8.0/MariaDB 10.6. Privacy and tenant-isolation
suites are release blockers. A CLI simulator (`tracker:simulate`) drives the same services as
the HTTP API for end-to-end verification without a phone.

## Deferred (by plan, not oversights)

Native Android app (M2, against frozen API v1), signed web updater (M4), marketplace packages
(M5), SaaS provisioning/billing/public signup (M6 — the platform-admin role and `company_id`
tenancy already in place are its foundation), company data export/deletion.
