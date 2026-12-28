# Updating TrackRide (manual ZIP update)

Releases update by replacing files and running migrations. There is no automatic web updater in this release line (planned later) — the steps below are safe on ordinary shared hosting.

## Before you start

1. **Back up both the files and the database** — especially `.env`. The database backup alone is not enough: `.env` contains `APP_KEY`, which decrypts the stored SMTP password. Losing it means re-entering mail credentials in Settings.
2. **Don't update during an active route.** Wait until drivers have completed their routes (or accept that phones will reconnect after a brief interruption; offline location queues on the phones survive a short outage).
3. Note whether the new release's `release-manifest.json` says `requires_migration: true` (it almost always will).

## Procedure

1. Download the new `trackride-<version>.zip` and verify it:
   ```
   sha256sum -c trackride-<version>.zip.sha256
   ```
2. Extract it into a temporary directory (not over the live install yet).
3. Copy the extracted files **over** the existing installation, with these exceptions — never overwrite:
   - `.env` (your configuration; the new ZIP only ships `.env.example`)
   - `storage/` contents (keeps logs, sessions, uploaded files)
4. Run the migrations. Pick whichever your host supports:
   - Terminal/SSH:
     ```
     php artisan migrate --force
     ```
   - Hosting-panel terminal: same command.
   - No shell at all: see “Hosts without shell access” below.
5. Refresh caches (same shell access):
   ```
   php artisan optimize:clear
   ```
6. Smoke-check: open the site, sign in, confirm `/up` responds and the dashboard loads. Drivers reconnect automatically with the same paired device token (API v1 is additive-only).

## Hosts without shell access

If your host offers no terminal and no way to run Artisan commands, migrations cannot currently be triggered from the browser. Options, in order of preference:

1. Enable the host panel's built-in terminal / “run command” feature if available.
2. Ask the host to run `php artisan migrate --force` in the project directory for you.
3. Choose a plan/host that allows it — TrackRide's documented minimum hosting spec includes a supported way to run required Laravel commands.

A browser-triggered, authenticated migration action is on the roadmap; until it exists, don't promise updates on fully locked-down hosting.

## Rollback

- **Code only:** restore the previous file backup (keep `.env`/`storage/` from the current install). Migrations are additive-only by policy, so an older codebase running against a newer schema is normally safe.
- **Schema changed incompatibly:** restore both the previous files *and* the database backup from before the update.

## Notes

- Never accept release archives from anywhere except the project's GitHub releases, and verify the `.sha256` file (in later releases also the signature) before uploading.
- Keep the old ZIP until the update is verified.
