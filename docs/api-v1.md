# TrackRide — API v1

Base path: `/api/v1`. JSON throughout. This contract is what the future Android app is built
against (see Architecture: M2), so it follows strict additive-only versioning:
**new fields may be added; existing fields never change type or meaning; clients must
tolerate unknown fields and nulls.**

Common rules:

- **Device auth:** `Authorization: Bearer <device-token>` (raw token returned once at pairing;
  stored server-side as SHA-256). Revoked/expired/suspended-company devices get `401`.
- **Errors:** `{ "error": { "code": "...", "message": "..." } }` with matching HTTP status
  (`401` bad/revoked device, `403` another driver's resource, `404` not found / cross-tenant /
  invalid public token, `409` illegal state transition, `422` validation). Tenant/company IDs
  are never taken from the request — they come from the authenticated device.
- **Units:** distances in metres, `speed_kmh` in km/h (Android `Location.getSpeed()` is m/s —
  the client converts ×3.6), `heading_degrees` 0–360 course-over-ground. Optional location
  fields are omitted-or-null when the provider didn't supply them — never fabricated.
- **Rate limits** (per IP, DB-backed): pairing 10/min, device API 300/min, public tracking 60/min.

## Endpoints

### `GET /health` (unauthenticated)

```json
{ "version": "0.1.0", "api": "v1", "edition": "self-hosted" }
```

### `POST /device/pair` (unauthenticated, throttled)

Exchange a single-use pairing token (from the admin's QR code, valid 10 minutes) for a
long-lived device credential. Pairing a new device revokes the driver's previous device.

Request: `{ "token": "...", "device_label": "Pixel 8" }` (`device_label` optional)

Response `201`:

```json
{
  "device_token": "<64 hex chars — shown once>",
  "driver": { "id": 7, "name": "Demo Driver" },
  "server_time": "2026-12-30T15:00:00+00:00"
}
```

Invalid/expired/used token → `401 invalid_pairing_token`.

### `POST /device/location` (device auth)

Accepted **only while the driver has an active route** (and, if `route_id` is sent, only for
that route) — otherwise `409`. `recorded_at` more than 5 minutes in the future → `422`.

Request:

```json
{
  "latitude": 52.52, "longitude": 13.405,
  "accuracy_meters": 12.5,
  "speed_kmh": 28.0,
  "heading_degrees": 90,
  "recorded_at": "2026-12-30T15:00:00+00:00",
  "client_event_id": "123e4567-e89b-12d3-a456-426614174000",
  "route_id": 42
}
```

`accuracy_meters`, `speed_kmh`, `heading_degrees`, `client_event_id`, `route_id` are optional.
`client_event_id` deduplicates offline retries when location history is enabled.

Response `200`: `{ "accepted": true, "server_time": "..." }` — the server upserts the driver's
latest location (and optionally appends history).

### `GET /driver/route/current` (device auth)

Returns the driver's **active** route today; if none is active, today's next `scheduled`
route (ordered by `scheduled_start_at`, then id) so the app can offer “start”; otherwise
`"route": null`.

```json
{
  "route": {
    "id": 42, "title": "Morning", "service_date": "2026-12-30", "status": "active",
    "scheduled_start_at": null, "started_at": "2026-12-30T08:03:00+00:00",
    "current_stop": { "id": 9, "position": 2, "status": "en_route", "customer_name": "...",
      "customer_phone": null, "address_line": "...", "postal_code": "10115", "city": "Berlin",
      "country_code": "DE", "latitude": 52.53, "longitude": 13.415,
      "instructions": null, "service_duration_minutes": 30 },
    "next_stop": { "...": "..." },
    "stops": [ "… same stop shape, ordered by position …" ]
  },
  "server_time": "..."
}
```

### `POST /driver/route/{id}/start` · `POST /driver/route/{id}/end` (device auth)

Idempotent on repeat. Start fails `409` if the driver already has another active route
(multiple routes per day are fine sequentially) or the route is in a final state.
Both return the route payload (same shape as above).

### `POST /stops/{id}/{action}` (device auth)

`action` ∈ `depart | arrive | complete | skip`. Legal transitions:
`pending →(depart) en_route →(arrive) arrived →(complete) completed`;
`skip` from `pending|en_route`. Repeating the current target action is idempotent (`200`);
anything else → `409`. Another driver's stop → `403`.

Response: `{ "stop": { "id": 9, "status": "en_route" }, "next_stop": { "id": 10, "position": 3 } | null, "stops_remaining": 1 }`

### `POST /device/route-import` (device auth, M1.5)

Exchange a route-QR token (e-mailed/downloaded by the dispatcher) for that route's payload
(same shape as `driver/route/current`). Rules: the device must belong to the token's driver
(otherwise `403`); the same device may re-exchange until expiry (crash-safe retry), any other
device gets `403`; unknown/expired/revoked tokens get a generic `404`. Expiry is the earlier
of 24 h and end of the route's service day. Cancelling/reassigning the route revokes tokens.

Request: `{ "token": "..." }` → Response `200`: `{ "route": { … }, "server_time": "..." }`

### `GET /public/tracking/{token}` (unauthenticated, throttled)

Resolves a customer tracking token server-side and returns the **privacy-filtered** payload.
The key set is an exact allowlist — coordinates appear only when authorized (see
[Security & privacy](security-and-privacy.md)):

```json
{
  "status": "en_route",
  "stops_remaining": 0,
  "estimated_arrival": { "earliest": "…", "latest": "…" },
  "location": { "latitude": 52.52, "longitude": 13.405, "recorded_at": "…" },
  "company": { "name": "Example GmbH", "contact_phone": null, "contact_url": null },
  "driver_display_name": null,
  "last_updated_at": "…",
  "expires_at": "…",
  "poll_after_seconds": 10
}
```

- `status`: `scheduled | waiting | en_route | arrived | completed | skipped | cancelled | expired`
- `location`: coordinates **or `null`** — non-null only in `live` mode while this stop is
  `en_route`, the route is active, and the latest fix is ≤120 s old.
- `stops_remaining`: count of non-final stops ahead; `null` in `private` mode.
- `estimated_arrival`: dispatcher window if set, else computed window; `null` unless
  visibility is `eta`/`live`.
- `poll_after_seconds`: server-driven adaptive polling (120 → 60 → 30 → 15 → 10 s as the
  appointment approaches; `0` when final — clients must stop polling).
- Unknown/revoked/expired token or suspended company → `404` with the same shape and
  `status: "expired"`, `location: null` (no distinguishing oracle).

## Compatibility policy

- v1 is **additive-only**: fields may be added, never removed/retyped/repurposed.
- Clients must ignore unknown fields and treat every optional field as nullable.
- Self-hosted installations may lag behind: the newest Android app must keep working against
  older supported server releases within v1 semantics.
