# TrackRide --- Product & Engineering Brief

> Product name: **TrackRide**  
> Domain: **trackri.de** (domain hack: TrackRi + .de)  
> The product and repository use the name TrackRide; the website domain is trackri.de.\
> Purpose: Give customers a clear, privacy-preserving estimate of when a
> mobile employee will arrive, without exposing the employee's entire
> route or other customers' locations.

## 1. Mission

Build a lightweight, open-source appointment and delivery tracking
system for small businesses that send employees to multiple customer
locations during a day.

Examples include:

-   Home nursing and home-care services
-   Plumbers, electricians and appliance repair technicians
-   Mobile mechanics and tyre services
-   Cleaning companies
-   Furniture and other local deliveries
-   Mobile veterinarians and other home-visit professionals

Many small businesses cannot justify a full fleet-management platform.
Their customers are often left waiting at home without knowing whether
an employee is 10 minutes or two hours away.

The product should solve that problem with a simple driver app, a
dispatcher interface and a customer tracking page.

### Product promise

**Let customers know when you'll arrive, without giving them access to
everyone else's information.**

The product should prioritize:

1.  Privacy by design.
2.  Extremely simple driver onboarding and daily use.
3.  Low-cost hosting and low operational complexity.
4.  Reliable operation on inexpensive Android phones.
5.  Easy installation and updates for non-technical small businesses.
6.  Internationalization from the beginning.

This is not intended to become a full CRM, ERP, fleet-management or
field-service platform.

------------------------------------------------------------------------

## 2. Product principles

### 2.1 Track appointments, not people

A customer receives a link for their own appointment/stop, not a link to
the driver's identity or full route.

The customer API must return only information that customer is
authorized to see. Hiding a map marker in the frontend is insufficient:
unauthorized coordinates must never be sent to the browser.

### 2.2 Privacy defaults

Support configurable customer visibility modes:

  -----------------------------------------------------------------------
  Mode                                Customer can see
  ----------------------------------- -----------------------------------
  Private                             Appointment status only

  Queue                               Status and number of stops ahead

  ETA                                 Queue position and estimated
                                      arrival window

  Live                                Exact location only when the driver
                                      is actively travelling to that
                                      customer
  -----------------------------------------------------------------------

The company should be able to choose the default mode. More sensitive
businesses may disable live location entirely.

When a driver is travelling to a customer, the customer may be granted
temporary access to the current location. Revoke that access
automatically when the driver arrives, completes the stop, skips it or
the route is otherwise changed.

Other customers must not receive the driver's coordinates.

### 2.3 Low-infrastructure first

The core application should work on ordinary PHP + MySQL/MariaDB
hosting.

Avoid making the following mandatory:

-   Redis
-   WebSockets
-   Docker
-   Kubernetes
-   Node.js/npm on the production server
-   Persistent queue workers
-   Firebase
-   Paid maps or routing APIs

Use ordinary HTTP requests and adaptive polling for the first version.

Some hosting features vary. Define a minimum supported hosting
specification rather than claiming compatibility with every PHP host.

### 2.4 One backend, multiple deployment models

The same Laravel codebase should support:

-   Self-hosted, initially one company per installation.
-   Managed SaaS, potentially multiple companies per installation.
-   Future marketplace packages and one-click deployment images.

Do not build two separate products or two APIs.

Make the application SaaS-ready, but do not delay the first useful
self-hosted release to implement billing and SaaS operations.

------------------------------------------------------------------------

## 3. Main user roles

### 3.1 Company administrator / dispatcher

Uses a responsive web interface on a laptop, tablet or phone.

Responsibilities:

-   Manage company settings.
-   Add and manage drivers.
-   Pair driver phones.
-   Create routes and stops.
-   Add customer details and addresses.
-   Reorder stops.
-   Generate customer tracking links.
-   Monitor route progress.
-   Change or reassign routes.
-   Configure privacy and customer visibility.
-   View basic operational status.

The dispatcher interface does not need to be a native app.

### 3.2 Driver

Uses a lightweight native Android application.

The driver should not need to understand server URLs, API keys, company
IDs or technical configuration.

Main tasks:

-   Pair the phone once by scanning a QR code.
-   Start and stop a shift/route.
-   See the current and next stop.
-   Open an address in the phone's preferred navigation app.
-   Mark arrival, completion or skipped visit.
-   Allow background location reporting while a route is active.

### 3.3 Customer

Uses a mobile-friendly web page opened through a unique link.

No account or app installation should be required.

The customer can see only their own appointment information:

-   Current appointment status.
-   Number of stops/visits ahead.
-   Estimated arrival window, when available.
-   Exact driver location only when explicitly authorized.
-   Last update time.
-   Company contact information.

The page should refresh automatically, with refresh frequency adapted to
the appointment state.

------------------------------------------------------------------------

## 4. Core workflows

### 4.1 Company setup

1.  Administrator installs the application.
2.  Completes a browser-based installation wizard.
3.  Creates the company and administrator account.
4.  Adds one or more drivers.
5.  Generates a pairing QR code for each driver device.

### 4.2 Driver pairing

1.  Administrator creates a short-lived pairing token.
2.  QR code contains the server URL and temporary token.
3.  Driver opens the generic Android app and scans the QR code.
4.  App exchanges the token for a long-lived, revocable device
    credential.
5.  App stores the server URL and credential securely.
6.  Future use should not require repeated login.

Pairing tokens must be random, short-lived, single-use and stored hashed
where practical. Device credentials must be revocable by an
administrator.

### 4.3 Route creation

1.  Dispatcher creates a route for a driver and date.
2.  Adds stops in planned order.
3.  Adds customer name and address/contact details as needed.
4.  Configures expected service duration and customer visibility.
5.  Generates a unique tracking link for each customer stop.
6.  Shares links through existing channels such as WhatsApp, email or
    SMS.

Do not require direct WhatsApp Business API integration in the MVP.
Provide a copy-link and optionally a prefilled message workflow.

### 4.4 Driver route execution

1.  Driver starts the route/shift.
2.  App begins background location reporting.
3.  Driver sees current stop and next stop.
4.  Driver can open the destination in an external navigation app.
5.  Driver marks arrival and completion.
6.  Route advances to the next stop.
7.  The system recalculates queue positions and estimates.
8.  Location sharing permissions change according to the next active
    customer.

### 4.5 Customer tracking

A tracking URL contains a cryptographically random token. Store a hash
of the token rather than the raw token where practical.

The customer page must not expose:

-   Other customers' names.
-   Other customers' addresses.
-   The full route.
-   The driver's full location history.
-   Driver identity or device details unless the company deliberately
    chooses to show them.

Links should support expiration and revocation.

------------------------------------------------------------------------

## 5. Privacy and authorization requirements

These are core requirements, not optional polish.

-   Customer tracking tokens must be unguessable and sufficiently long.
-   Store token hashes where practical.
-   Support token expiry and revocation.
-   A tracking link grants access only to one stop/appointment.
-   Never return unauthorized coordinates in an API response.
-   Do not expose other stops' customer data.
-   Enforce company/tenant boundaries server-side.
-   Driver credentials must be scoped to the correct company and device.
-   Location collection must be active only during an authorized
    route/shift.
-   Stop location collection when the driver ends the shift, subject to
    a clear offline policy.
-   Revoke live-location access when the driver is no longer travelling
    to that customer.
-   Provide configurable location retention.
-   Prefer storing the latest location only; make location history
    optional and retention-limited.
-   Provide company data export and deletion capabilities.
-   Record administrative actions such as device pairing, revocation and
    route changes.
-   Consider additional verification options for sensitive appointment
    types.

Do not describe the product as compliant with a particular privacy law
until that has been assessed. Home nursing and other sensitive use cases
may involve additional legal and operational obligations.

------------------------------------------------------------------------

## 6. ETA and queue logic

Accurate ETA is a difficult part of the product. Do not promise precise
arrival times without adequate data.

### MVP

Start with queue position:

> There are 3 appointments before yours.

This requires no routing provider.

### Next iteration

Add approximate arrival windows based on:

-   Expected service duration for each remaining stop.
-   Travel-time estimates or manually configured buffers.
-   Actual completion times.
-   Current route progress.
-   Route changes and delays.

Display a range rather than false precision.

### Later

Support optional routing providers, for example OSRM, Valhalla,
GraphHopper or commercial APIs. Keep routing provider integration
optional and configurable.

Do not require a self-hosted routing engine.

------------------------------------------------------------------------

## 7. Technical architecture

### 7.1 Proposed stack

  -----------------------------------------------------------------------
  Area                                Preferred technology
  ----------------------------------- -----------------------------------
  Backend                             Laravel

  Database                            MySQL or compatible MariaDB

  Dispatcher UI                       Blade + Livewire or Vue

  Customer UI                         Blade + Alpine.js

  Android                             Native Kotlin

  Device API authentication           Laravel Sanctum or equivalent
                                      scoped device tokens

  Location transport                  HTTPS REST API

  Customer refresh                    Adaptive HTTP polling

  Maps                                Leaflet, optional

  Map tiles                           Configurable external provider

  Scheduled tasks                     Laravel scheduler + host cron

  Background work                     Database queue or synchronous
                                      operations where appropriate

  Tests                               PHPUnit or Pest

  Build/release                       GitHub Actions

  Release distribution                GitHub Releases
  -----------------------------------------------------------------------

Use the project's existing Laravel version and PHP requirements where
possible. Set and document a deliberate minimum PHP version after
checking the chosen Laravel release and dependencies.

### 7.2 Avoid unnecessary infrastructure

The core product should not require Redis, Reverb, Horizon, a WebSocket
server or a dedicated worker.

A driver can send a small location update every 10--15 seconds while
actively moving. Customer polling should be adaptive, for example:

  Customer state                           Suggested refresh
  -------------------------- -------------------------------
  Appointment not imminent     60--120 seconds or no polling
  Several stops away                          30--60 seconds
  Next customer                               15--30 seconds
  Driver approaching                           5--10 seconds
  Completed                                     Stop polling

Tune intervals based on load testing and host limits.

### 7.3 Suggested domain entities

Initial entities/tables:

-   `companies`
-   `users`
-   `drivers`
-   `driver_devices`
-   `routes`
-   `stops`
-   `tracking_links`
-   `driver_locations`
-   `company_settings`

Suggested relationships:

``` text
Company
├── Users
├── Drivers
│   └── Devices
└── Routes
    ├── Stops
    │   └── Tracking link
    └── Driver location / latest position
```

Every company-owned record must have a tenant/company association in
SaaS mode.

Use explicit policies and tenant-scoped query patterns. Do not trust a
company ID supplied by the client. Add automated tests attempting
cross-tenant access.

For the initial self-hosted installation, create one company. Do not
assume one-company-per-installation is a permanent architectural
constraint.

### 7.4 Location data

Store at minimum:

-   Driver/device reference.
-   Latitude.
-   Longitude.
-   Recorded timestamp.
-   Received timestamp.
-   Optional accuracy and speed if useful.

Store the latest location separately or make retrieval of the latest
record efficient.

Avoid retaining every coordinate indefinitely. Define retention and
deletion behavior before adding detailed history.

------------------------------------------------------------------------

## 8. Android application requirements

The Android app is a critical part of the product.

### UX

-   Very simple interface.
-   Large buttons.
-   Minimal text and configuration.
-   QR pairing.
-   Clear active/inactive tracking state.
-   Current stop and next stop.
-   Open navigation app.
-   Arrived / completed / skipped actions.
-   Visible offline or upload-pending state.

### Technical

-   Native Kotlin app.
-   Background location using an Android foreground service where
    required.
-   Request only necessary location permissions.
-   Handle Android battery restrictions and manufacturer-specific
    behavior.
-   Local queue for location updates when offline.
-   Retry uploads safely.
-   Avoid duplicate stop actions.
-   Securely store device credentials.
-   Support revocation.
-   Avoid requiring Google Play Services if practical.

Investigate the Traccar Client SDK as a possible location collection
component:

https://www.traccar.org/blog/traccar-client-sdk/

It may reduce work around background location and offline upload
handling. Review its current API, licence, maintenance status and
compatibility before adopting it. Do not assume it replaces the entire
driver app.

### Cheap-device target

Aim for usability on low-cost Android phones, potentially devices with 2
GB RAM. Validate this with actual devices. Avoid embedded maps and heavy
UI libraries in the driver app.

------------------------------------------------------------------------

## 9. API design

Use a versioned API from the beginning.

Illustrative endpoints:

``` text
POST /api/v1/device/pair
POST /api/v1/device/location
GET  /api/v1/driver/route/current
POST /api/v1/stops/{stop}/arrive
POST /api/v1/stops/{stop}/complete
POST /api/v1/stops/{stop}/skip

GET  /api/v1/public/tracking/{token}
```

The public tracking endpoint must resolve the token and construct a
privacy-filtered response. Do not return a general driver or route
resource.

Illustrative response while a customer is waiting:

``` json
{
  "status": "waiting",
  "stops_remaining": 3,
  "estimated_arrival": null,
  "location": null,
  "last_updated_at": "2026-12-26T10:00:00Z"
}
```

Illustrative response when the driver is travelling to that customer:

``` json
{
  "status": "en_route",
  "stops_remaining": 0,
  "estimated_arrival": "2026-12-26T15:30:00Z",
  "location": {
    "latitude": 4.711,
    "longitude": -74.072
  },
  "last_updated_at": "2026-12-26T15:18:00Z"
}
```

These are examples, not a finalized schema. Avoid returning a `location`
field with actual coordinates unless the customer is authorized to see
them.

Define backward-compatibility rules so a newer Android app can continue
to work with supported older self-hosted server releases.

------------------------------------------------------------------------

## 10. SaaS and self-hosting strategy

Use one codebase and one API.

Possible configuration:

``` dotenv
APP_EDITION=self-hosted
```

or:

``` dotenv
APP_EDITION=cloud
```

The edition controls cloud-specific functionality, not the core tracking
features.

  Feature              Self-hosted                            SaaS
  -------------------- -------------------------------------- -------------------------
  Routes and stops     Yes                                    Yes
  Driver app           Yes                                    Yes
  Customer links       Yes                                    Yes
  Privacy controls     Yes                                    Yes
  Multiple languages   Yes                                    Yes
  Registration         Installation wizard                    Public signup
  Billing              No                                     Yes
  Plan limits          No                                     Yes
  Updates              Admin-triggered or installer-managed   Operator-managed
  Backups              Customer responsibility                Operator responsibility
  Monitoring           Customer responsibility                Operator responsibility

### Tenancy

Recommended initial direction: shared schema with `company_id` on every
company-owned table.

For SaaS:

-   Tenant isolation must be enforced server-side.
-   Add automated cross-tenant security tests.
-   Do not trust tenant IDs from request payloads.
-   Scope device credentials to company and device.
-   Ensure public tracking tokens cannot cross tenant boundaries.

For self-hosting, create one company during installation.

Do not implement SaaS billing, public registration or automated
provisioning in the first milestone. Preserve the architecture needed to
add them later.

------------------------------------------------------------------------

## 11. Installation and hosting compatibility

### Target hosting

The intended deployment target is inexpensive shared hosting with:

-   PHP.
-   MySQL/MariaDB.
-   HTTPS.
-   Required PHP extensions.
-   Writable storage/cache directories.
-   Outbound HTTPS for update checks/downloads.
-   A supported way to run required Laravel commands.
-   Cron access for scheduled tasks where needed.

Do not require Composer, Node.js or Git on the production host. Build
production dependencies and assets in CI and package them in the release
ZIP.

Laravel's `public` directory must be the web document root. The `.env`,
application source, backups and update archives must not be publicly
accessible.

Some shared hosts do not allow custom document roots, symlinks, shell
execution or reliable cron jobs. Define supported deployment patterns
and test them rather than promising universal PHP-host compatibility.

### Browser installer

Build an installation wizard that can:

1.  Check PHP version and required extensions.
2.  Check filesystem permissions and available disk space.
3.  Accept/test database credentials.
4.  Generate the application key.
5.  Create the `.env` configuration.
6.  Run migrations.
7.  Create the company and administrator.
8.  Set timezone and default language.
9.  Disable/remove the installer.
10. Explain scheduler/cron configuration.

The installer must not remain accessible after setup.

------------------------------------------------------------------------

## 12. Release packaging and updates

### 12.1 Build releases in CI

Use GitHub Actions to:

1.  Run tests.
2.  Install production Composer dependencies (`--no-dev`).
3.  Build frontend assets.
4.  Package a production-ready ZIP.
5.  Include version and compatibility metadata.
6.  Generate a checksum.
7.  Sign the release artifact.
8.  Publish the ZIP and metadata as GitHub Release assets.

The customer's server should not need Composer, npm, Node.js or Git.

Example release assets:

``` text
trackride-1.5.0.zip
trackride-1.5.0.zip.sha256
trackride-1.5.0.zip.sig
release-manifest.json
```

Example manifest:

``` json
{
  "version": "1.5.0",
  "minimum_php": "8.3",
  "minimum_from": "1.3.0",
  "requires_migration": true,
  "security_release": false,
  "archive": "trackride-1.5.0.zip"
}
```

The manifest is illustrative. Define the actual compatibility and
migration policy.

### 12.2 Web-based updater

Provide an authenticated administrator update page:

-   Current version.
-   Latest available version.
-   Release notes.
-   Compatibility checks.
-   Backup status.
-   Install update button.
-   Update progress/result.
-   Recovery instructions.

Update process:

1.  Check trusted GitHub release metadata.
2.  Verify version and compatibility.
3.  Download the release artifact.
4.  Verify signature and checksum.
5.  Check disk space and permissions.
6.  Create database/files backup where supported.
7.  Prevent conflicting updates.
8.  Temporarily enable maintenance mode if needed.
9.  Install files while preserving `.env` and persistent storage.
10. Run migrations.
11. Clear caches.
12. Perform a health check.
13. Resume service.
14. Record the result.

Do not accept arbitrary archive URLs. Only accept releases from the
configured trusted repository and verify signatures using an embedded
public key.

### 12.3 Update safety

-   Prefer additive database migrations.
-   Avoid destructive schema changes in routine releases.
-   Keep old and new code compatible during transitions.
-   Do not assume code rollback also rolls back database changes.
-   Protect against archive path traversal and malicious symlinks.
-   Keep update archives outside the public web root.
-   Use an update lock.
-   Log update actions.
-   Consider an updater bootstrap outside the replaceable application
    directory.
-   Do not update while active routes are running by default; allow an
    explicit administrator override.
-   Offline Android location queues should survive short server
    downtime.

A versioned release directory and atomic symlink switch is desirable
where hosting supports it, but must not be a universal requirement.
Provide a safe in-place strategy for compatible hosts that do not
support symlinks.

### 12.4 Update modes

Support three levels over time:

-   Full web updater on compatible hosting.
-   Manual ZIP update with browser-triggered migrations on restricted
    hosting.
-   Hosting installer-managed updates for Softaculous/Installatron
    deployments.

Avoid competing update systems. If a hosting installer owns the update
process, the app should direct administrators to use that installer.

Do not make essential security updates paid.

------------------------------------------------------------------------

## 13. Distribution and marketplace opportunities

These are potential channels to investigate, not confirmed integrations
or guaranteed commission sources.

### Softaculous

https://www.softaculous.com/

Investigate its software vendor packaging and submission process. It
integrates with common hosting panels such as cPanel, DirectAdmin and
Plesk.

Questions to ask:

-   Does it accept independently developed Laravel applications?
-   Can its package configure a Laravel public document root?
-   Can it create databases and scheduled tasks?
-   How are vendor releases submitted?
-   Who maintains package metadata?
-   Is there a vendor commission or referral arrangement?

Do not assume a public listing produces commission.

### Installatron

https://installatron.com/

Investigate its third-party application approval and packaging process.
It offers application installation and update management.

Questions to ask:

-   Are Laravel apps accepted?
-   Can a vendor supply release metadata and update packages?
-   How are application updates maintained?
-   Is there any revenue-sharing or referral arrangement?

### Hosting affiliate/partner programmes

Potential providers to investigate:

-   Hostinger: https://www.hostinger.com/referral-program
-   InMotion Hosting: https://www.inmotionhosting.com/

Commission rates and eligibility can change. Verify current terms before
making financial assumptions. A hosting recommendation should be
genuinely suitable and not compromise the product's hosting
requirements.

### DigitalOcean Marketplace

https://marketplace.digitalocean.com/

Potential future options:

-   Free one-click Droplet image with the application preconfigured.
-   Managed SaaS add-on, subject to marketplace approval and integration
    requirements.

DigitalOcean has published a vendor revenue-share model for certain
marketplace SaaS add-ons. Confirm current terms, eligibility, billing
integration and economics before relying on it.

A one-click Droplet listing does not automatically mean the developer
receives a share of infrastructure revenue.

### Cloudron

https://www.cloudron.io/

Potential future community application package. Cloudron can manage
deployment, backups and updates, but it requires a more opinionated
server/container environment and is not the primary PHP shared-hosting
target.

### Plesk Marketplace

https://www.plesk.com/extensions/

Potential future Plesk extension for installation and management. This
is additional product work and should not be part of the MVP.

------------------------------------------------------------------------

## 14. Monetization possibilities

Do not make monetization a blocker for the first release.

Potential models:

1.  Free self-hosted open-source application.
2.  Hosting affiliate referrals.
3.  Managed SaaS subscription.
4.  Paid installation and setup assistance.
5.  Optional managed backups, monitoring and support.
6.  Custom integrations and branding.
7.  Marketplace SaaS distribution.

A possible SaaS pricing metric is active drivers rather than customer
tracking-page views. Customers should not be discouraged from checking
their appointment.

Illustrative future plans only:

  Plan         Example price   Active drivers
  ---------- --------------- ----------------
  Free                   \$0                1
  Small            \$9/month                3
  Business        \$19/month               10
  Larger          \$39/month               25

These prices have not been validated through market research.

### Licence

Consider MIT or Apache 2.0 for a permissive open-source project. AGPLv3
is another option if network-use source obligations are desired.

Make a deliberate licence decision before accepting external
contributions. Do not add licence enforcement or artificial feature
restrictions to the core self-hosted product without a clear reason.

------------------------------------------------------------------------

## 15. MVP scope

Build the smallest complete, usable workflow.

### Backend

-   [ ] Single-company self-hosted installation.
-   [ ] Administrator login.
-   [ ] Company settings.
-   [ ] Create/manage drivers.
-   [ ] QR device pairing.
-   [ ] Create routes.
-   [ ] Add/reorder stops.
-   [ ] Generate unique tracking link per stop.
-   [ ] Receive driver location updates.
-   [ ] Store latest location.
-   [ ] Driver arrival/completion/skip actions.
-   [ ] Queue position calculation.
-   [ ] Server-side customer visibility enforcement.
-   [ ] Token expiration/revocation.
-   [ ] Basic audit events.
-   [ ] Automated tests for privacy and authorization.

### Android

-   [ ] Generic server URL support.
-   [ ] QR pairing.
-   [ ] Secure device credential storage.
-   [ ] Start/stop route.
-   [ ] Background location reporting.
-   [ ] Current/next stop.
-   [ ] Open external navigation app.
-   [ ] Arrived/completed/skipped actions.
-   [ ] Offline location queue and retry.
-   [ ] Clear tracking and connectivity status.

### Customer

-   [ ] No login required.
-   [ ] Unique tracking URL.
-   [ ] Appointment status.
-   [ ] Number of stops remaining.
-   [ ] Last-updated timestamp.
-   [ ] Adaptive polling.
-   [ ] Optional live location only when authorized.
-   [ ] Expiration/revocation behavior.
-   [ ] Responsive/mobile-friendly UI.

### Deployment

-   [ ] Production ZIP packaging.
-   [ ] Browser installation wizard.
-   [ ] Hosting compatibility checker.
-   [ ] Installation documentation.
-   [ ] Manual update instructions.
-   [ ] GitHub Actions test and release pipeline.

### Explicitly out of scope for MVP

-   SaaS billing and subscriptions.
-   Public SaaS signup.
-   Route optimization.
-   Embedded turn-by-turn navigation.
-   Full CRM or invoicing.
-   Payments.
-   Warehouse management.
-   Direct WhatsApp Business API.
-   SMS provider integration.
-   Complex analytics.
-   Mandatory WebSockets.
-   Mandatory Redis.
-   Mandatory Docker.
-   Mandatory cloud infrastructure.
-   Automatic updates during active routes.

------------------------------------------------------------------------

## 16. Development milestones

### Milestone 0 --- Technical validation

Before extensive implementation:

1.  Choose Laravel and PHP minimum versions.
2.  Validate the intended shared-hosting deployment layout.
3.  Prototype a browser-based installer.
4.  Test Artisan command execution from a web-triggered, authenticated
    process on target hosting.
5.  Test background Android location on inexpensive devices.
6.  Evaluate Traccar SDK as a possible component.
7.  Define tenant and privacy boundaries.
8.  Create an API compatibility policy.

Deliverable: a short architecture decision record and a minimal proof of
deployment.

### Milestone 1 --- Core self-hosted tracker

Implement:

-   Database schema and models.
-   Single-company installation.
-   Administrator and driver management.
-   Routes and stops.
-   Device pairing.
-   Driver location API.
-   Driver status actions.
-   Customer tracking endpoint.
-   Privacy policies and tests.
-   Basic customer page.

Deliverable: a working end-to-end route with a simulated driver.

### Milestone 2 --- Android app

Implement:

-   QR pairing.
-   Secure credential storage.
-   Background location.
-   Offline queue.
-   Route/stop UI.
-   Arrival/completion actions.
-   External navigation handoff.

Deliverable: a real phone can execute a route and update the customer
page.

### Milestone 3 --- Deployment and releases

Implement:

-   CI tests.
-   Production release ZIP.
-   Release metadata and signing.
-   Installation wizard.
-   Compatibility checker.
-   Installation documentation.
-   Manual update process.

Deliverable: install on a clean shared hosting account without SSH,
Composer or Node.js on the server, provided the host meets the
documented requirements.

### Milestone 4 --- Web updater

Implement:

-   Update discovery.
-   Signature verification.
-   Compatibility checks.
-   Backup strategy.
-   Safe file deployment.
-   Migration handling.
-   Health check and recovery.
-   Active-route update protection.

Deliverable: a supported self-hosted installation can update from the
administrator interface.

### Milestone 5 --- Wider distribution

Investigate and, if accepted, package for:

-   Softaculous.
-   Installatron.
-   DigitalOcean Marketplace.
-   Cloudron.
-   Plesk.

Contact providers about vendor submission, update ownership and
referral/commission arrangements.

### Milestone 6 --- SaaS

Only after the self-hosted product is proven:

-   Public registration.
-   Multi-company management.
-   Tenant isolation.
-   Billing.
-   Plan limits.
-   SaaS operations dashboard.
-   Automated provisioning.
-   Monitoring and backups.
-   Customer support tools.

------------------------------------------------------------------------

## 17. Testing strategy

### Privacy tests

These are release blockers:

-   Customer A cannot retrieve Customer B's coordinates.
-   Customer A cannot retrieve another customer's address or identity.
-   A waiting customer receives no driver coordinates.
-   A customer receives coordinates only when the server authorizes live
    tracking.
-   Live access is revoked after arrival/completion/skip.
-   Expired and revoked tokens fail.
-   Random invalid tokens reveal no information.
-   Cross-company access is denied.
-   A revoked driver device cannot submit locations or change stops.

### Reliability tests

-   Driver goes offline and later reconnects.
-   Queued location updates are retried safely.
-   Duplicate arrival/completion requests do not corrupt route state.
-   Server is temporarily unavailable.
-   Route is reordered while a driver is active.
-   Driver device is revoked during a route.
-   Update is attempted while a route is active.
-   Update download is interrupted.
-   Invalid release signature is rejected.
-   Migration fails and recovery instructions are available.

### Performance tests

Simulate multiple drivers and polling customers. Measure actual PHP
request load and database query behavior on a representative low-cost
host.

Do not rely solely on theoretical request-rate estimates.

### Simulated driver

Build a development-only simulator, for example:

``` bash
php artisan tracker:simulate --route=42
```

It should be able to:

-   Generate location updates.
-   Simulate movement.
-   Simulate service durations.
-   Complete stops.
-   Simulate poor connectivity.
-   Exercise privacy transitions.
-   Recalculate queue positions.

Use fictional customer data. Never replay identifiable real customer
routes into development environments.

------------------------------------------------------------------------

## 18. Key risks and unresolved decisions

The agent should not silently make these decisions without documenting
them.

1.  **Laravel/PHP minimum:** choose based on current framework support
    and shared-host availability.
2.  **Android location engine:** implement natively or reuse Traccar SDK
    after review.
3.  **Driver tracking frequency:** balance freshness, battery and
    hosting load.
4.  **Location retention:** latest-only by default or limited history.
5.  **ETA:** queue-only MVP, then approximate time windows.
6.  **Map provider:** keep optional; review tile-provider terms and
    privacy.
7.  **Tenant isolation:** shared schema with rigorous tests initially.
8.  **Installer filesystem layout:** account for hosts with and without
    configurable document roots.
9.  **Updater execution:** determine which hosting environments permit
    safe Artisan execution and file replacement.
10. **Database backups:** shared hosts may restrict database export
    privileges.
11. **Release signing:** define key storage, rotation and recovery.
12. **API compatibility:** support self-hosted installations that may
    not update immediately.
13. **Licensing:** decide before public contribution.
14. **Marketplace acceptance:** not guaranteed; contact providers.
15. **Affiliate commissions:** verify current programme terms; do not
    assume marketplace listing means revenue share.
16. **Sensitive industries:** assess legal obligations before marketing
    to healthcare or other regulated use cases.

------------------------------------------------------------------------

## 19. Existing projects and products to investigate

These are research references, not dependencies or endorsements.

### Commercial competitors

-   Track-POD: https://track-pod.com/\
    Particularly relevant because it documents queue position and
    restricting live driver location to the next customer.

-   Onfleet: https://onfleet.com/\
    Broader last-mile delivery management.

-   Detrack: https://www.detrack.com/\
    Delivery management and customer tracking.

### Open-source projects

-   Fleetbase: https://github.com/fleetbase/fleetbase\
    Broad logistics platform with dispatch and tracking functionality.
    Larger infrastructure requirements.

-   Traccar: https://github.com/traccar/traccar\
    Open-source GPS tracking server. Java-based rather than PHP
    shared-hosting software.

-   Traccar Client SDK:
    https://www.traccar.org/blog/traccar-client-sdk/\
    Investigate for Android background location and offline upload
    capabilities.

-   OpenFieldPro: https://github.com/niko4244/openfieldpro

-   Fieldopt: https://github.com/sys-ae/fieldopt

-   BetterRoute: https://github.com/EijunnN/better-route

### Laravel updater references

-   Laravel-Updater: https://github.com/tomaszboloz/Laravel-Updater
-   Laravel Self Updater:
    https://github.com/anisAronno/laravel-self-updater

Review maintenance status, licences, security and compatibility before
adopting any package.

------------------------------------------------------------------------

## 20. Instructions to the coding agent

Start with **Milestone 0 and Milestone 1**, not the entire roadmap.

Before writing substantial code:

1.  Inspect the repository and existing project conventions.
2.  Identify the current Laravel/PHP versions and available tooling.
3.  Produce a concise architecture decision record.
4.  Identify security-sensitive boundaries: tenant isolation, device
    authentication and customer tracking tokens.
5.  Validate the proposed hosting layout and installer approach.
6.  Create a phased implementation plan with testable acceptance
    criteria.

Then implement the smallest end-to-end self-hosted workflow.

### Engineering expectations

-   Use Laravel conventions rather than inventing a framework.
-   Prefer simple, maintainable code over premature abstraction.
-   Keep external services optional.
-   Keep the customer API privacy-filtered at the server.
-   Add tests for every authorization boundary.
-   Use database transactions for route state transitions where
    appropriate.
-   Make location uploads idempotent or safely deduplicated.
-   Document migrations and compatibility.
-   Do not add mandatory dependencies that violate the shared-hosting
    goal.
-   Do not implement billing or marketplace integrations in the MVP.
-   Do not claim a hosting provider is supported until tested.
-   Do not store secrets in source control.
-   Do not expose the Laravel project root or backups through the web
    server.
-   Record significant decisions and trade-offs in `docs/`.

### First deliverables

1.  `docs/architecture.md`
2.  `docs/security-and-privacy.md`
3.  `docs/hosting-requirements.md`
4.  `docs/api-v1.md`
5.  Initial migrations and models.
6.  A working admin-created route and customer tracking link.
7.  A simulated driver that can update location and stop status.
8.  Automated tests proving customer privacy boundaries.

**Definition of first success:** A dispatcher creates a route with
multiple stops, a simulated or real driver progresses through it, and
two different customers see only their own appointment status and
permitted information. No customer can obtain another customer's
location or route details.
