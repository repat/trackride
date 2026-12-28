# Installing TrackRide (shared hosting)

TrackRide runs on ordinary PHP + MySQL/MariaDB hosting. The production server needs **no Composer, no Node.js, no Git and no shell** — everything was built into the release ZIP.

## Requirements

- PHP **≥ 8.3** with extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo` (the installer checks these for you; `gd` is optional — it enables PNG route-QR e-mails, with an SVG fallback)
- MySQL 8.x or MariaDB ≥ 10.6 (create a database + user in your hosting panel first)
- HTTPS
- Writable `storage/` and `bootstrap/cache/` directories
- A cron job (see step 6) — without it, expired pairing tokens and old location history are not pruned
- Outbound HTTPS from PHP (only needed if you enable the address geocoder)
- The web server document root must point at the project's **`public/`** directory

## 1. Upload and extract

Download `trackride-<version>.zip` from the GitHub release, verify its checksum if you like (`sha256sum -c trackride-<version>.zip.sha256`), and extract it into a directory **outside** the web root (or a subdomain pointing at its `public/`).

⚠️ Never point the document root at the project root — `.env`, backups and `storage/` must not be web-accessible. (The ZIP ships a deny-all `.htaccess` at the project root as a safety net, but the supported layout is `public/` as document root.)

Example layout:

```
/home/customer/trackride/          ← project files (not web-accessible)
/home/customer/trackride/public/   ← document root (your subdomain points here)
```

## 2. Make directories writable

Ensure `storage/` (including `app/public`, `framework/cache/data`, `framework/sessions`, `framework/views`, `logs`) and `bootstrap/cache/` are writable by the web server user.

## 3. Run the browser installer

Open `https://your-domain.example/install`:

1. Review the host check list (PHP version, extensions, writable directories).
2. Enter the **database credentials** you created in step 1's panel (host usually `localhost` or `127.0.0.1`). TrackRide tests the connection before writing anything — on failure nothing is changed.
3. Enter company name, timezone, language, and the first administrator's name/e-mail/password.

The installer writes the database settings into `.env` (generating `APP_KEY` if needed), runs all migrations, creates the company + administrator, and then **disables itself** (further visits to `/install` return 404).

> Keep a backup of `.env` together with your database: it holds `APP_KEY`, which also decrypts the SMTP password stored in the database (Settings → E-mail). Losing it means re-entering the mail password.

## 4. Sign in and configure

Sign in at `/login` with the administrator account, then review **Settings**:

- **Customer visibility** defaults (`queue` out of the box; `live` location is a per-company decision)
- **Map tiles URL** (leave empty to disable maps; pin placement then falls back to numeric coordinates)
- **Geocoding** (off by default; enabling sends stop addresses to the configured provider — see the privacy documentation)
- **E-mail (SMTP)** — enter your mailbox here (stored encrypted). Gmail/Workspace accounts need an **App Password** (2FA enabled); the host's own mailbox usually works with `mail.<yourdomain>` on port 587/TLS. Use **Send test e-mail** to verify immediately.

## 5. Add drivers and pair phones

Drivers → New driver → **Pair phone** generates a QR code. Scan it with the TrackRide Android app (mobile milestone; until then the simulator exercises the same API). Pairing keeps exactly one active device per driver — pairing a replacement phone revokes the old one.

## 6. Cron job

Add this cron job (hosting panels usually offer a cron editor; the PHP binary path varies — ask your host or try `php`):

```
* * * * * php /home/customer/trackride/artisan schedule:run >> /dev/null 2>&1
```

This runs the daily pruning jobs (expired pairing tokens, location-history retention). There are no queue workers to run — everything else is handled synchronously during web requests.

## Manual route creation (day to day)

Routes → New route → add stops (address search if geocoding is enabled, otherwise click the pin onto the map) → generate each customer's tracking link and share it via your usual channel → optionally e-mail the driver the route QR (`E-mail QR to driver` on the route page). The authenticated “run migrations” web action intentionally does not exist yet; schema updates follow [the manual update procedure](updating.md).
