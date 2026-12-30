# TrackRide — Hosting Requirements

> Companion to [Architecture](architecture.md). Step-by-step setup lives in
> [installation.md](installation.md) (fresh install) and [updating.md](updating.md) (updates).

## Minimum supported hosting spec

| Requirement | Minimum | Notes |
|---|---|---|
| PHP | **≥ 8.3** | Composer platform is pinned to 8.3.38, so the lockfile (Laravel 13.5x + Symfony 7.4) installs identically on 8.3/8.4/8.5+ |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo` | `gd` optional (PNG route-QR e-mails; SVG fallback otherwise). The installer checks all of these |
| Database | MySQL 8.x or MariaDB ≥ 10.6 | `utf8mb4`, InnoDB. Create database + user in the panel; the installer tests credentials before writing config |
| Web server | Apache or Nginx serving **`public/` as document root** | The project root must not be web-accessible (`.env`, `storage/`, backups). A deny-all root `.htaccess` ships in the ZIP as a safety net |
| HTTPS | Required | Device API and tracking links carry bearer tokens |
| Writable dirs | `storage/` (incl. `app/public`, `framework/*`, `logs`) and `bootstrap/cache/` | Checked by the installer |
| Cron | `* * * * * php artisan schedule:run` | Runs daily pruning only; without it, expired tokens/history accumulate (degraded, not broken) |
| Shell/Artisan | A supported way to run `php artisan migrate` | Required for updates (see *Known limitations*) |
| Outbound HTTPS from PHP | Optional | Only if the geocoder is enabled (or future update checks) |
| Disk | Enough for the app (~50 MB installed) + backups | Production ZIP is ~9 MB including vendor/ |

## What the production server does *not* need

- No Composer, Node.js/npm, or Git — dependencies and built frontend assets ship in the release ZIP
- No Redis, no queue workers, no WebSocket/Reverb/Horizon servers, no Docker/Kubernetes
- Runtime configuration is fixed for this profile: `QUEUE_CONNECTION=sync`,
  `CACHE_STORE=database`, `SESSION_DRIVER=database`, `MAIL_MAILER=log` by default with
  per-company SMTP configured in the UI (see Security doc). Everything is synchronous
  in-request work plus the cron pruning jobs.

## Deployment shape

```
/path/to/trackride/                ← project (document root is NOT here)
├── .env                           ← written by the installer, never shipped
├── app/ bootstrap/ config/ database/ public/ resources/views/ routes/ vendor/
├── storage/                       ← must stay writable + private
└── public/                        ← document root (index.php, .htaccess, build/)
```

Deploy the release ZIP, create the database in your panel, open `/install`, done —
the wizard tests host requirements and DB credentials, writes `.env` (generating
`APP_KEY` if empty), runs migrations, creates company + administrator, then disables itself.

## Operational notes

- **Back up `.env` together with the database.** `APP_KEY` in `.env` decrypts the SMTP
  password stored in the DB; losing it means re-entering mail credentials (data itself is safe).
- **Expected request load:** driver pings every 10–15 s per active driver; customer pages poll
  adaptively between 10 s (driver en route) and 120 s (not imminent) — intervals are
  server-driven (`poll_after_seconds`). This is designed for cheap shared hosting, but a
  load test on a representative host is still pending before publishing tighter numbers.
- **Updates** are manual ZIP replacements + `php artisan migrate --force`
  (see [updating.md](updating.md)). Don't update during active routes. Later releases add a
  signed, authenticated web updater (M4); until then, verify the `.sha256` before uploading.

## Known limitations

- **Document root must be `public/`** (or an equivalent rewrite into it). Hosts that force
  the project root as docroot without rewrites are unsupported — the shipped deny-all
  `.htaccess` prevents accidental exposure but the app won't serve correctly from the root.
- **No shell at all ⇒ no migrations.** Pure file-manager/no-terminal plans cannot apply
  updates until the planned browser-triggered migration action exists. The installer itself
  needs no shell (it runs migrations in-process), only updates do.
- **No cron ⇒ no pruning.** Expired pairing tokens and (if enabled) location history are
  then only cleaned manually (`locations:prune`, `pairings:prune`).
- Symlinks are not required anywhere (a versioned-release symlink layout is *not* assumed);
  the ZIP deploys in-place.
- PHP < 8.3, MySQL < 8.0/MariaDB < 10.6, or missing required extensions ⇒ installer fails
  loudly with the specific check that failed, rather than half-installing.
