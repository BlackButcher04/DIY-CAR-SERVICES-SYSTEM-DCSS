# DIY Car Services System (DCSS)

Workshop management for a car service garage: customers book a service, pay a
deposit online and track the job; the workshop moves each booking through check-in →
start → finish and emails the customer when the car is ready.

PHP 8 / MySQL, server-rendered. No Composer install and no build step — clone, edit
`.env`, open the site.

---

## Contents

| Path | What it is |
| --- | --- |
| `index.php` | Marketing site — services, how it works, contact form, map |
| `feedback.php` | Contact form handler |
| `payment_callback.php` | toyyibPay server callback (session-free) |
| `install.php` | One-time web installer (creates the database, schema, seed and first admin) |
| `.env.example` | Server settings template — copy to `.env` and fill in your own values |
| `docs/INSTALL.md` | Full installation guide for **Debian 12** (Apache/PHP 8.2/MariaDB) and **Windows** (Laragon/XAMPP) |
| `docs/DATABASE-ERD.png` | Current-schema UML entity-relationship diagram (generated from `database/dcss.sql`) |
| `auth/` | Customer auth — sign in, sign up, email OTP, reset, logout |
| `auth/admin/` | Admin auth — password + OTP sign-in and reset |
| `customer/` | Portal — pages; POST handlers in `customer/actions/` |
| `admin/` | Console — pages; POST handlers in `admin/actions/` |
| `app/` | PHP libraries (connection, security, OTP, mail, booking, payments, UI) |
| `assets/` | Static only — CSS, JS, hero art, icon SVGs |
| `images/` | Uploaded and seeded media (non-executable) |
| `tests/` | Regression checks |
| `database/` | `dcss.sql` (empty schema), `seed.sql` (one neutral workshop row), `upgrades/` — see `database/README.md` |
| `vendor/` | Bundled dependencies (PHPMailer, Twilio) — committed, no install needed |

---

## Features

**Customer**
- Register, sign in, reset password by email OTP
- Manage vehicles (plate, brand, model, year, photo), limited per account
- Book: pick one or more services → slot → review → pay combined deposit
- Current and previous bookings with live status, payment state and review links
- Payment records page with each deposit's gateway state (Valid/Invalid), method, bill number and payment date
- Rate a completed service once (1–5 stars + comment); review links are tied to the signed-in account and shown to staff
- Send feedback from the portal, linked to the signed-in account; the public contact form is message-only and anonymous
- Account settings and password change

**Admin**
- Dashboard with KPIs and the booking workflow
- Current/previous booking lists, printable job report (TCPDF)
- Payment records with gateway state (Valid/Invalid), method, bill number and payment date
- Service catalogue CRUD with pricing, deposit and image
- Storefront: branding, banners, accent colour, availability, map location
- Payment gateway and staff account settings

---

## Stack

| Layer | Choice |
| --- | --- |
| Language | PHP 8.2 |
| Database | MySQL / MariaDB (`dcss`) |
| Auth | Sessions; bcrypt via `password_hash` |
| Payments | [toyyibPay](https://toyyibpay.com) hosted bill, sandbox by default |
| Email | PHPMailer over SMTP |
| SMS | Twilio SDK (installed, unused — OTP delivery is email) |
| PDF | TCPDF |
| Tests | Plain PHP scripts, no framework |

Front-end libraries load from CDN with Subresource Integrity: jQuery 3.6.0,
DataTables 1.13.7, SweetAlert2 11.10.5, flatpickr 4.6.13, Leaflet 1.9.4, Figtree.
Change a pinned version and you must recompute its hash or the browser refuses it.

Icons are not a CDN dependency. [Keyline Icons](https://keylineicons.com) (MIT) are
vendored as plain SVG in `assets/icons/` and inlined by `app/icons.php` during the
response, so they inherit `currentColor` and need no JavaScript. Write
`<i data-lucide="save"></i>` as before; names that Keyline spells differently are
translated in `dcss_icon_alias()`. Adding an icon means dropping its SVG into
`assets/icons/` — the file name is the name you write.

---

## Design system

One token set in `assets/css/dcss.css`: a neutral ramp (`--n0`…`--n95`),
`--ink` / `--ink-2` / `--ink-3` text tones, hairline borders, small radii, Figtree. The
tenant accent comes from `customize.colour` and is applied as `--brand` on `<body>`, so a
workshop can recolour the product without touching CSS.

Primitives: `.card`, `.kpi-grid` / `.kpi`, `.table`, `.btn` (`-primary`, `-brand`, `-soft`,
`-danger`, `-sm`), `.badge-*`, `.pill`, `.field` / `.form-grid`, `.auth`, `.tile`,
`.skip-link`.

`app/ui.php` holds the presentation helpers (`dcss_brand()`, `dcss_status_class()`,
`dcss_initials()`, `dcss_money()`, `dcss_active()`). `assets/js/dcss.js` turns
`<i data-lucide>` into SVG and initialises DataTables, flatpickr and SweetAlert2 — it must
load on every page or icons silently vanish.

> `dcss_status_class()` maps the known statuses by exact string and falls back to keyword
> matching. Statuses are still free text in the schema; a real enum would need a migration.

---

## Security

`app/security.php`, `app/otp.php`, `app/ratelimit.php`, `app/mail.php`.

| Concern | How it is handled |
| --- | --- |
| Sessions | Hardened cookie params (HttpOnly, SameSite=Lax, Secure over HTTPS), `use_strict_mode`, ID rotated on login |
| Authorization | One `user` identity with a `Customer` / `Admin` role; separate portal/admin guards — a customer session never satisfies an admin page |
| CSRF | Token on every POST form, `dcss_require_post()` / `dcss_csrf_verify()` on every state-changing script — sign-in, sign-up, contact form and booking steps included |
| Ownership | Vehicle and booking lookups are scoped to the signed-in customer, never a request parameter |
| Deletes | POST + CSRF + session-scoped, in that order |
| Uploads | Every upload goes through `dcss_save_upload()`: `getimagesize()` validation, jpg/png/webp only, 5 MB cap, random filename, PHP execution denied in `images/` |
| SQL | Prepared statements; ids cast to `int`; report date filters validated (`Y-m-d`) and bound |
| OTP | `random_int`, 10-minute expiry, 5-attempt cap, single use, stored as a `password_hash` (never clear text), bound to one purpose (`signin` / `reset`), no resend while a live code exists |
| Reset | The verified address is bound to the session — the form cannot name another account |
| Brute force | Session throttle plus server-side buckets per IP, per address and per (address, IP) |
| Email disclosure | Codes are mailed, never returned in a response; failures log server-side |
| Enumeration | Login and reset replies are identical whether or not an account exists |
| Errors | Database errors go to `error_log`, never to the visitor |
| Supply chain | SRI on every CDN tag |
| Payments | The return URL and the gateway callback both verify the bill with toyyibPay; a booking settles at most once and is never deleted |
| Slots | Re-checked server-side inside a transaction; `UNIQUE(booking_date, booking_time)` plus a 30-minute active-checkout window |
| Workflow | Every status change carries its precondition (`WHERE status = …`), so a booking cannot skip or rewind, and the completion email sends once |
| Mail credentials | Kept in their own `mail_settings` row, never echoed back to the browser; encrypted at rest when `DCSS_MAIL_KEY` is set |
| HTTP exposure | `app/`, `tests/`, `database/`, `vendor/` and `admin/tcpdf/` deny direct requests via `.htaccess` |

Known limits, deliberate:

- OTP email is sent in the request path. Timeouts bound it, but a slow SMTP host still
  costs the worker; a queue is the fix if this grows.
- An attacker rotating both IP and address can still trigger sends up to the per-IP cap.
  A global send ceiling belongs with the queue.
- The `app/connection.php` defaults (`root` / `root` / `dcss`) are for local development
  only; set real `DCSS_DB_*` values in `.env` (or the server environment) before any
  real deployment, and use a database user that is not root.
- The repository ships **no data**: `database/dcss.sql` is schema only and
  `database/seed.sql` is one neutral workshop row. Your own `.env` and any gateway
  keys or SMTP passwords you enter in the admin console never belong in git.
- `.htaccess` denials apply on Apache; on nginx add the equivalent deny rules (below).
  PHP's built-in server ignores `.htaccess`, so use Apache for the intended protection.

---

## Getting started

Clone → edit one file → open the site. Nothing else to install.

### Requirements

- PHP 8.0+ with `mysqli`, `curl`, `openssl`, `mbstring`
- MySQL 5.7+ / MariaDB 10.4+
- A web server — **Apache** is recommended because the bundled `.htaccess` files rely on it
  (Laragon, XAMPP, …). On nginx add the deny rules from the Security section.
- No Composer, no Node: PHP libraries are already bundled in `vendor/` and `admin/tcpdf/`.

### 1. Clone into your web root

e.g. `C:\laragon\www\dcss` (Laragon) or `htdocs\dcss` (XAMPP), then start Apache + MySQL.

### 2. Configure your server — copy `.env.example` to `.env`

```bash
cp .env.example .env
```

Open `.env` and fill in your machine's values:

| Variable | Purpose | Default |
| --- | --- | --- |
| `DCSS_DB_HOST` | MySQL host | `localhost` |
| `DCSS_DB_USER` | MySQL user | `root` |
| `DCSS_DB_PASS` | MySQL password | empty (falls back to `root` if unset) |
| `DCSS_DB_NAME` | Database name | `dcss` |
| `DCSS_BASE_URL` | Public base URL of this install, no trailing slash (payment return + callback) | `http://127.0.0.1:8080` |
| `DCSS_TOYYIB_SANDBOX` | `1` = toyyibPay sandbox, `0` = production | `1` |
| `DCSS_MAIL_KEY` | Optional; encrypts the SMTP password saved from the admin page | unset — stored unencrypted (the page warns) |

Rules, highest precedence first: **a real environment variable** (Apache `SetEnv`,
nginx `fastcgi_param`, system env) → **`.env`** → the default in code. `.env` is listed
in `.gitignore` and blocked from the web by the root `.htaccess`; never commit it.
You can skip `.env` entirely and set the same names in your web-server config.

toyyibPay keys and SMTP credentials are **not** in `.env` — they are configured by the
admin in the console (below) and stored in the database.

### 3. Open the site — the one-time installer

Open **`install.php`** directly in a browser (e.g. `http://localhost/dcss/install.php`).
On a fresh clone the landing page has no tables to read yet, so the installer is the
entry point. It runs once: it creates the database when missing, imports
`database/dcss.sql` (empty schema) + `database/seed.sql` (one neutral workshop row),
asks for the first admin email/name/password, signs you in, then closes itself for good
(once an admin exists it refuses to run).

Prefer the command line? See `database/README.md` for the two `mysql` imports and the
one-liner that creates an admin without a preset password.
Full server walkthroughs (packages, permissions, Apache vhost, nginx, HTTPS,
troubleshooting) are in **`docs/INSTALL.md`**.

### 4. Configure the workshop in the admin console

Sign in at `auth/admin/login.php` (the installer leaves you signed in). Everything below
is done from the console — no file edits:

- **Website preferences / Operations** — workshop name, branding, map location, time slots,
  closed days and the daily booking limit.
- **Service catalogue** — add the services, prices/deposits and photos.
- **Payment gateway** — your toyyibPay Secret Key and Category Code (sandbox flag: `.env`).
- **Email settings** — SMTP host, port, security, username, password, From. Save, then
  **Send test email**. This is the only place SMTP is configured: clearing it turns mail
  off, there is no environment fallback.

**Mail notes.** While SMTP is not configured, one-time codes are written to the PHP
error log instead of being shown in the browser (Laragon: `logs/php_error.log`) — that
is why the installer signs you in, so you can configure SMTP before the next sign-in.
Set `DCSS_MAIL_KEY` (a long random string) to encrypt the stored SMTP password
(AES-256-GCM); without it the password is stored in plain text and the page warns.

Optional run without Apache:

```bash
php -S 127.0.0.1:8080
```

### Optional: Composer

Not needed to run the app — `vendor/` is committed. Run it only if `vendor/` is
missing or you want to change dependencies:

```bash
composer install     # restores exact versions from composer.lock
composer update      # updates bundled packages (commit vendor/ + composer.lock afterwards)
```

### Upgrading an existing database

`database/upgrades/` holds changes released after the original schema, each with its
rollback. A database imported from `database/dcss.sql` already includes them; only
databases created before a change need that file.

The **2026-12-27 user-centred cleanup** is a one-way migration: back up first, then run
`database/upgrades/2026-12-27-user-centred.sql` exactly once. It merges `admin` and
`customer` into `user`, adds role subtypes, moves payment data into `payment`, and drops
the redundant columns listed in `database/README.md`. Then run
`database/upgrades/2026-12-27-rename-car-to-vehicle.sql` to rename the `car` table to
`Vehicle`, and `database/upgrades/2026-12-27-rename-carid-to-vehicleid.sql` to rename
the `Vehicle` primary key and booking foreign key from `carID` to `vehicleID`.
Restoring the backup is the rollback.

The **2026-12-28 booking-service cleanup** must run after the three migrations
above. It replaces `booking.servicesID` with the `booking_service` line-item table
and temporarily adds `booking.totalAmount`, the sum of the selected services' deposits.
Back up first, then run `database/upgrades/2026-12-28-booking-service.sql` once. Then run
`database/upgrades/2026-12-28-drop-booking-service-price.sql` to remove the unused
`booking_service.servicePrice` snapshot column, and finally run
`database/upgrades/2026-12-28-drop-booking-total-amount.sql` to remove the
`booking.totalAmount` copy. `payment.depositAmount` and the sum of the selected
services' deposits remain the source of truth for the amount.

Then run `database/upgrades/2026-12-28-payment-status.sql` to convert payment
states to `Valid`/`Invalid` and `Book Unsuccessful (Unpaid)` to `Pending Payment`.
Then run `database/upgrades/2026-12-28-booking-feedback.sql` to add
`feedback.bookingID` and `feedback.rating`, with one review per completed booking.
Finally run `database/upgrades/2026-12-28-feedback-identity-cleanup.sql` to remove
the duplicated `feedback.name`, `feedback.email` and `feedback.subject` fields;
the migration first links legacy feedback to the matching Customer account.

### nginx

Apache reads the bundled `.htaccess` files. On nginx add the equivalent to the server block:

```nginx
location ~ ^/(app|tests|database|vendor|admin/tcpdf)/ { deny all; }
location ~ /\.(git|env) { deny all; }
```

---

## Tests

Plain PHP scripts that hit the running app over HTTP. Each prints `PASS` / `FAIL` lines and
exits non-zero on failure, so they gate a push or a CI step.

```bash
php tests/security_test.php        # authz, POST-only deletes, reset endpoints, throttle
php tests/otp_smoke_test.php       # OTP endpoints boot; full OTP lifecycle
php tests/otp_disclosure_test.php  # no code ever appears in a response
php tests/otp_throttle_test.php    # limiter arithmetic, cooldown recovery, live-code rule
php tests/hardening_test.php       # slot uniqueness, daily capacity, payment verification, forged links
php tests/admin_workflow_test.php  # admin sign-in, service edit, status preconditions
php tests/feedback_flow_test.php   # completed-booking review, ownership, validation, one review per booking
php tests/schema_v2_test.php       # user-centred tables, constraints and data relationships (no server needed)
php tests/mail_settings_test.php   # save/clear mail settings, write-only password, honest test send (skips if real SMTP settings are saved)
php tests/links_test.php           # static: every .php reference resolves (no server needed)
php tests/security_hardening_test.php # CSRF on every POST, hashed + purpose-bound OTPs, safe uploads, bound report dates
php tests/env_test.php             # .env loader: parsing, precedence, missing file (no server needed)
```

They require the server to be running and point at `http://127.0.0.1:8080` unless
`DCSS_BASE_URL` says otherwise.

> `otp_smoke_test.php` and `otp_throttle_test.php` run in-process against the configured
> database and temporarily modify OTP columns for their test accounts, restoring them
> afterwards. Do not point them at shared or production data.
>
> The HTTP suites were written against a development database that still had the demo
> accounts (`user123@gmail.com`, `admin1234@gmail.com`, …) that used to come with the dump.
> A fresh install is empty by design, so most HTTP suites need that demo data (or their
> own fixtures) before they can run; `links_test.php` and `env_test.php` always run.

---

## Repository layout

```
.
├── index.php               landing page
├── install.php             one-time web installer (closes itself after the first admin)
├── .env.example            server settings template — copy to .env
├── .htaccess               root deny rules (dotfiles + code folders)
├── feedback.php            contact form endpoint
├── payment_callback.php    toyyibPay server callback (session-free)
├── auth/                   customer auth pages + handlers
│   └── admin/              admin sign-in (password + OTP) and reset
├── admin/                  console pages
│   ├── actions/            POST handlers (same stem as the page they serve)
│   └── tcpdf/              PDF library
├── customer/               portal pages
│   └── actions/            POST handlers (same stem as the page they serve)
├── app/                    PHP libraries — deny HTTP access (.htaccess)
│   ├── connection.php      database connection
│   ├── env.php             optional .env loader (real environment wins)
│   ├── security.php        sessions, CSRF, uploads, throttles
│   ├── otp.php             code issue / consume / live checks
│   ├── ratelimit.php       server-side buckets
│   ├── mail.php            OTP delivery (calls mailer.php)
│   ├── mailer.php          SMTP settings (admin page), PHPMailer, timeouts
│   ├── booking.php         slots, capacity, atomic reservation
│   ├── payments.php        toyyibPay bill creation + verification
│   ├── ui.php              presentation helpers
│   ├── icons.php           SVG inliner
│   └── theme.php           light/dark theme
├── assets/
│   ├── css/dcss.css        design system
│   ├── js/dcss.js          icons, tables, pickers, toasts
│   ├── img/                hero illustration
│   └── icons/              vendored Keyline SVGs
├── tests/                  regression checks
├── docs/INSTALL.md         Debian 12 + Windows installation guide
├── database/               dcss.sql (schema), seed.sql (neutral row), upgrades/, README
├── PROJECT.md              living project reference and progress log
├── images/                 media, with .htaccess denying execution
└── vendor/                 bundled PHP packages (committed, no install needed)
```

---

## Built with

The interface was rebuilt onto a single neutral design system, with the work carried out by
**Claude Code** and **Codex** and every change checked against a scripted 13-page browser
sweep (status codes, layout overflow, icon rendering, console errors).

<a href="https://claude.com/claude-code"><img src="https://img.shields.io/badge/Claude%20Code-contributor-d97757?logo=anthropic&logoColor=white" alt="Claude Code"></a>
<a href="https://openai.com/codex"><img src="https://img.shields.io/badge/Codex-contributor-412991?logo=openai&logoColor=white" alt="Codex"></a>

Claude Code ✦ Anthropic · Codex ✦ OpenAI
# Staff access and audit (2026-12-28)

The installed Admin is the sole account that can open User access control, Customer actions audit, and Admin/Subadmin actions audit. Admin creates a subadmin with a temporary password. The account starts Pending and cannot sign in or reset its password until Admin approves it. Admin can reject a pending account or revoke an approved one. Each backend request rechecks the approval state, including requests from existing sessions. Approved subadmins can use only the console functions explicitly granted by Admin. Customers have no route to request or convert to staff.

Audit events begin when the upgrade is installed; older activity is not reconstructed. The two Admin-only views show the latest 200 events per stream. Events record actor ID and role, fixed action and resource labels, resource ID, timestamp, and outcome. Passwords, OTPs, SMTP settings, payment credentials, submitted text, and other secrets are never written to the event table. Application audit inserts cover staff account creation and approval decisions, staff and customer sign-in, customer signup and account/vehicle/review/feedback writes, booking reservation and workflow transitions, service catalogue writes, and mail settings changes. Other settings writes, payment callbacks, logouts, anonymous requests, and historical changes are not yet comprehensively instrumented. Audit insertion failures are logged server-side and do not block the primary operation. The table is application append-only, without database-level immutability or retention enforcement.

Per-subadmin permissions: approved subadmins start with every grant unchecked. Admin assigns dashboard, bookings and workflow actions, payment records, service PDF report, services CRUD, website preferences, operations settings, payment gateway, and email settings independently in User Access Control. Missing grants are denied server-side on pages, direct actions and PDF requests, and changes take effect on the next request. Dashboard and individual booking actions are independently guarded. Approved staff retain account settings, logout, and a minimal landing page. The original Admin retains full access; User Access Control and both audit views remain Admin-only. Permission changes are audited.


Release blockers: the earlier email identity ambiguity (the same address may exist in more than one role) still needs a product decision, and audit coverage remains incomplete for settings writes, payment callbacks, logouts, anonymous requests, and historical changes.
