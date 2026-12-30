# TrackRide

Lightweight appointment/delivery tracking for small businesses: a dispatcher creates a route of stops, a driver phone reports progress and location during the route, and each customer gets a private tracking link showing only their own status (queue position, optional ETA window, and live driver location only while the driver is travelling to them).

- **Backend:** Laravel 13 / PHP ≥ 8.3, MySQL 8 or MariaDB ≥ 10.6 — only PHP + MySQL/MariaDB required (no Redis, queues, WebSockets, Node or Composer on the production host; assets and dependencies ship in the release build).
- **Interfaces:** Blade + Alpine dispatcher UI, no-login customer tracking page, versioned device API (`/api/v1`) for the future native Android app, CLI driver simulator for development.
- **Documentation:** [Architecture](docs/architecture.md) · [Security & privacy](docs/security-and-privacy.md) · [Hosting requirements](docs/hosting-requirements.md) · [API v1](docs/api-v1.md) · [Full implementation plan](docs/architecture-and-implementation-plan.md)

## Local development

Prerequisites: PHP ≥ 8.3 (developed on 8.5), Composer, MySQL/MariaDB, Node.js (only for building frontend assets).

```bash
composer install
npm install
cp .env.example .env        # point DB_* at your MySQL/MariaDB database
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Demo data (fictional company, driver, route of stops, tracking links):

```bash
php artisan db:seed --class=DemoSeeder
php artisan tracker:simulate --interval=1   # latest route; or --route=ID
```

Run the tests (uses the `trackride_test` database configured in `phpunit.xml` — create it first):

```bash
php artisan test
```

## Releases

GitHub Actions runs the full test matrix (PHP 8.3/8.4/8.5 × MySQL 8/MariaDB 10.6) on every push/PR. Tagging `vX.Y.Z` (or manually dispatching the Release workflow) builds a production ZIP — `vendor/` (no-dev), prebuilt frontend assets, migrations, manifest + checksum — via:

```bash
./scripts/build-release.sh 1.2.0   # → dist/trackride-1.2.0.zip (+ .sha256, release-manifest.json)
```

Install/update procedures for shared hosting: [`docs/installation.md`](docs/installation.md) · [`docs/updating.md`](docs/updating.md)

## Configuration notes

- Everything runs synchronously: `QUEUE_CONNECTION=sync`, cache/session stored in MySQL. Scheduled pruning runs via the host cron: `* * * * * php artisan schedule:run`.
- SMTP is configured by a company admin in **Settings** (stored encrypted in the database; env `MAIL_*` remains an operator fallback).
- Geocoding is optional/off by default (`GEOCODER_URL`, Nominatim-format endpoint); dispatchers can always place a pin on the stop-editor map instead.
- First production install goes through the browser installer at `/install` (creates the company + administrator, then disables itself).
