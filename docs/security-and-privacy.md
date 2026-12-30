# TrackRide — Security & Privacy

> Companion to [Architecture](architecture.md). This document describes what the system
> enforces today, and where the boundaries are. It is **not** a compliance certification:
> do not describe TrackRide as compliant with any specific privacy law until that has been
> assessed for the intended use (home nursing and other sensitive sectors may carry
> additional legal/operational obligations).

## Core promise

**Let customers know when you'll arrive, without giving them access to everyone else's information.**

A customer receives a link for *their own* stop only. The server enforces this by construction:
the customer API returns a fixed allowlist payload (see [API v1](api-v1.md)), and coordinates
are included only under the conditions below — unauthorized coordinates are never serialized
in the first place (hiding a marker in the frontend would not be sufficient).

## Customer visibility modes (server-enforced)

Effective mode = stop override → company default, capped by the company's master
`live_location_enabled` switch (if off, `live` degrades to `eta`):

| Mode | Customer can see |
|---|---|
| `private` | Appointment status only |
| `queue` | Status + number of stops ahead |
| `eta` | Queue position + estimated arrival **window** (a range, never a false-precision timestamp) |
| `live` | Exact driver position **only while** the driver is `en_route` to that customer, the fix is fresh (≤120 s), and the route is active |

Live access ends automatically on arrival, completion, skip, route cancellation, or when the
driver departs to the *next* customer. Other customers never receive the driver's coordinates,
other stops' names/addresses, the full route, or driver/device identity (unless the company
deliberately enables `show_driver_name`).

## Tokens & credentials

All bearer secrets in TrackRide are 32-byte random values, stored **only as SHA-256 hashes**;
raw values are shown/emailed exactly once and never logged.

| Secret | Lifetime | Rules |
|---|---|---|
| Tracking link (per stop) | Until end of service day or configured TTL | Rotatable (old link dies instantly), revocable, generic "expired" response for unknown/revoked/expired tokens (no oracle) |
| Device pairing token | 10 minutes | Single-use, exchanged in a transaction; expired rows pruned daily |
| Device credential | Until revoked/expired | Scoped to driver + company; revocation is immediate; a new pairing revokes the driver's previous device |
| Route-import token | ≤24 h and end of service day | Single-device binding: only a paired device **of that driver** can exchange it; same device may re-exchange until expiry (crash-safe), any other device is rejected 403. Auto-revoked on route cancel/reassign. The QR/e-mail contains **no customer data** — only `{type, server_url, token}` |

## Authentication & authorization

- **Users** (web UI): session auth, bcrypt password hashing. Roles: `platform_admin`
  (global, `company_id` NULL enforced by a DB `CHECK` constraint), company `admin`,
  `dispatcher`. Suspended users (`users.status`) cannot log in. E-mail is globally unique
  (one login identity). `platform_admin` can be assigned **only** via the
  `trackride:platform-admin` Artisan command (cloud edition only) — never via any web form.
- **Tenant isolation:** every company-owned query is scoped by `company_id` server-side
  (`TenantContext` + `CompanyScope` + policies). Client-supplied `company_id`/`role` values
  are ignored or rejected and covered by tests (including cross-tenant read/write attempts
  and device-token misuse). Suspended companies are blocked for web sessions, device tokens
  and tracking links alike (generic responses).
- **Devices:** bearer token → hash lookup → driver/company/device attached from the token
  record only. A device can only act on its own driver's route/stops (403 otherwise).
- **Rate limits** (database cache): device pairing 10/min, device API 300/min per IP,
  public tracking 60/min per IP, geocoding 30/min, installer 5/min.
- **Platform boundary:** a `platform_admin` sees company *metadata and counts only* — no
  stops, addresses, tracking tokens or locations for any tenant, and tenant policies deny
  platform accounts outright. Any future support/impersonation access requires its own
  audited, opt-in design (not built).

## Location data handling

- Collection happens **only during an active route** for that driver (ingest rejects pings
  otherwise, 409). `recorded_at` more than 5 minutes in the future is rejected.
- **Latest-only by default:** `locations` keeps one row per driver, overwritten per ping.
  Full history (`location_histories`) is written only if the company enables it, is
  deduplicated by client event ID (safe offline retries), and is pruned after the configured
  retention (default 7 days) by the daily cron job.
- `accuracy_meters` / `speed_kmh` / `heading_degrees` are read from the Android `Location`
  object (`hasAccuracy/getAccuracy`, `hasSpeed/getSpeed` ×3.6 by the app, `hasBearing/getBearing`
  course-over-ground) and are legitimately nullable — the server never fabricates them and no
  privacy decision depends on them.
- Coordinates are never written to audit events or logs.

## Third-party data exposure (explicit, configurable)

- **Geocoding** is off by default and per-company opt-in: enabling it sends stop addresses to
  the operator-configured endpoint (`GEOCODER_URL`). The public Nominatim instance's policy
  (1 req/s, identifying User-Agent, attribution, mandatory caching, no bulk/autocomplete, and
  “do not submit personal data”) is respected by design: single user-triggered lookups,
  per-company result caching, no background runs. Sensitive-use companies should point the
  endpoint at their own instance or use **map-pin placement** instead (no address leaves the
  server; only map tiles load in the dispatcher's browser).
- **Map tiles** (Leaflet) expose the viewer's IP and viewed viewport to the tile provider.
  The tile URL is company-configurable and can be disabled entirely (no maps anywhere).
- **E-mail** leaves only the QR *token* (route-import) or account mail (password reset) —
  never customer details. SMTP credentials are stored in the DB with Laravel's `encrypted`
  cast (AES-256 via `APP_KEY`), are admin-only/write-only in the UI, are never logged or
  audited, and hostile SMTP hosts (private/link-local/metadata ranges) are rejected.
  Losing `APP_KEY` makes stored mail passwords undecryptable (fallback: re-enter them) —
  back up `.env` **with** the database.

## Audit & accountability

`audit_events` records administrative and operational actions (device pairing/revocation,
route/stop transitions, tracking-link create/rotate/revoke, token mint/email/revoke,
settings changes, platform suspend/reactivate) with actor, subject, IP and user-agent.
Metadata never contains secrets or coordinates. The audit log is company-admin-only.

## Installer & deployment hygiene

- The browser installer is reachable only before installation completes (lock file + no
  company ⇒ 404 afterwards), tests DB credentials before writing anything, and creates the
  first administrator (never a `platform_admin`).
- The release ZIP ships a deny-all `.htaccess` at the project root as a safety net, but the
  supported layout keeps the document root at `public/` so `.env`, `storage/` and backups
  are never web-accessible.
- No seeded/default passwords anywhere; platform admins are provisioned interactively via
  Artisan. Release artifacts carry SHA-256 checksums (signature verification arrives with
  the M4 web updater).

## Data lifecycle

- Company deletion cascades all company-owned rows (including cached geocodes and tokens).
- Drivers and users are soft-deleted; historical routes remain attached to the original
  company (`drivers.company_id` is immutable).
- Company data export and self-service deletion UI are deferred post-MVP; the cascade-ready
  schema is already in place.

## Known limitations (honest list)

- E-mail is unencrypted transport at rest in the recipient's mailbox: route-QR e-mails carry
  only a short-lived, single-device token, but the token itself must be treated as sensitive
  until expiry.
- Device clocks are trusted within a 5-minute skew; freshness decisions use server
  `received_at`.
- Platform-admin accounts are high-value targets: login throttling + auditing are in place,
  but mandatory 2FA is required before any public SaaS launch (planned, additive).
- This document describes enforcement mechanisms, not legal compliance. Assess GDPR/ sector
  obligations before marketing to regulated industries.
