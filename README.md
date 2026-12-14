# DIY Car Services System (DCSS)

Workshop management for **Wei Car Repair and Service**: customers book a service, pay a
deposit online and track the job; the workshop moves each booking through check-in →
start → finish and emails the customer when the car is ready.

PHP 8 / MySQL, server-rendered, no build step.

---

## Contents

| Path | What it is |
| --- | --- |
| `index.php` | Marketing site — services, how it works, contact form, map |
| `feedback.php` | Contact form handler |
| `payment_callback.php` | toyyibPay server callback (session-free) |
| `auth/` | Customer auth — sign in, sign up, email OTP, reset, logout |
| `auth/admin/` | Admin auth — password + OTP sign-in and reset |
| `customer/` | Portal — pages; POST handlers in `customer/actions/` |
| `admin/` | Console — pages; POST handlers in `admin/actions/` |
| `app/` | PHP libraries (connection, security, OTP, mail, booking, payments, UI) |
| `assets/` | Static only — CSS, JS, hero art, icon SVGs |
| `images/` | Uploaded and seeded media (non-executable) |
| `tests/` | Regression checks |
| `database/` | Schema upgrades applied after the dump |
| `vendor/` | Composer dependencies (PHPMailer, Twilio) |
| `dcss (14).sql` | Schema + seed data |

---

## Features

**Customer**
- Register, verify by email OTP, sign in, reset password
- Manage vehicles (plate, brand, model, year, photo), limited per account
- Book: pick service → slot → review → pay deposit
- Current and previous bookings with live status
- Account settings and password change

**Admin**
- Dashboard with KPIs and the booking workflow
- Current/previous booking lists, printable job report (TCPDF)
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
| Authorization | Separate `customerID` / `adminID` guards; a customer session does not satisfy an admin page |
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
- The `app/connection.php` root/root default, and the sample data in `dcss (14).sql`, must be
  replaced before any real deployment. The gateway credentials committed in the old dump
  were rotated out on 2026-12-14 — enter fresh ones in Admin → Payment settings.
- `.htaccess` denials apply on Apache; on nginx deny the same folders in the server block.
  `composer install` may recreate `vendor/` without its `.htaccess` — re-add it after installing.

---

## Getting started

### Requirements

- Apache + PHP 8.0+ (XAMPP, Laragon, similar)
- MySQL 5.7+ / MariaDB 10.4+
- Composer

### 1. Database

```bash
mysql -u root -p -e "CREATE DATABASE dcss"
mysql -u root -p dcss < "dcss (14).sql"
```

There is no migration framework: the dump is the schema. If you change a table, change the
dump too, or a fresh clone will not match the code.

`database/upgrades/` holds later changes with their rollback. The current dump already
includes them; a database created before 2026-12-14 needs
`database/upgrades/2026-12-14-hardening.sql` once.

### 2. Dependencies

```bash
composer install
```

### 3. Configuration

Edit `app/connection.php` with your MySQL credentials, or set the environment:

| Variable | Purpose | Default |
| --- | --- | --- |
| `DCSS_DB_HOST` | MySQL host | `localhost` |
| `DCSS_DB_USER` | MySQL user | `root` |
| `DCSS_DB_PASS` | MySQL password | `root` |
| `DCSS_DB_NAME` | Database name | `dcss` |

Everything secret comes from the environment:

| Variable | Purpose | Default |
| --- | --- | --- |
| `DCSS_SMTP_HOST` | SMTP server | unset — **no mail is sent, codes go to the error log** |
| `DCSS_SMTP_USER` | SMTP username | unset |
| `DCSS_SMTP_PASS` | SMTP password | unset |
| `DCSS_SMTP_FROM` | From address | `DCSS_SMTP_USER` |
| `DCSS_SMTP_PORT` | SMTP port | `587` |
| `DCSS_BASE_URL` | Public base URL for payment return/callback | `http://127.0.0.1:8080` |
| `DCSS_TOYYIB_SANDBOX` | `0` for production toyyibPay | sandbox |
| `DCSS_MAIL_KEY` | Encrypts the SMTP password saved from the admin page | unset — stored unencrypted |

### Mail

Mail settings have two sources, and the page wins:

1. **Admin → Email settings** — host, port, security, username, password and From address,
   saved in the `mail_settings` table. The password is write-only: saved once, never
   rendered back.
2. **`DCSS_SMTP_*` above** — used only while that table is empty, or after **Clear**.

With neither set, one-time codes are written to the PHP error log rather than shown in
the browser — check `logs/php_error.log` or your server's log when testing resets. The
same page's **Send test email** reports the real SMTP error instead of guessing.

Set `DCSS_MAIL_KEY` to a long random string to encrypt the stored password
(AES-256-GCM); without it the password is stored in plain text and the page warns.
Both the OTP mailer and the "car is ready" email go through `app/mailer.php`, so
they share one configuration and one 10-second timeout.

toyyibPay keys and the category code live in the `customize` table and are edited from the
admin payment settings page.

### 4. Run

Drop the project in your web root and open `index.php`, or:

```bash
php -S 127.0.0.1:8080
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
php tests/mail_settings_test.php   # save/clear mail settings, write-only password, honest test send
php tests/links_test.php           # static: every .php reference resolves (no server needed)
php tests/security_hardening_test.php # CSRF on every POST, hashed + purpose-bound OTPs, safe uploads, bound report dates
```

They require the server to be running and point at `http://127.0.0.1:8080` unless
`DCSS_BASE_URL` says otherwise.

> `otp_smoke_test.php` and `otp_throttle_test.php` run in-process against the configured
> database and temporarily modify OTP columns for the seeded accounts, restoring them
> afterwards. Do not point them at shared or production data.

---

## Repository layout

```
.
├── index.php               landing page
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
│   ├── security.php        sessions, CSRF, uploads, throttles
│   ├── otp.php             code issue / consume / live checks
│   ├── ratelimit.php       server-side buckets
│   ├── mail.php            OTP delivery (calls mailer.php)
│   ├── mailer.php          SMTP settings (page + env), PHPMailer, timeouts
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
├── database/upgrades/      schema changes after the dump
├── images/                 media, with .htaccess denying execution
├── vendor/                 Composer packages
└── dcss (14).sql           schema + seed data
```

---

## Built with

The interface was rebuilt onto a single neutral design system, with the work carried out by
**Claude Code** and **Codex** and every change checked against a scripted 13-page browser
sweep (status codes, layout overflow, icon rendering, console errors).

<a href="https://claude.com/claude-code"><img src="https://img.shields.io/badge/Claude%20Code-contributor-d97757?logo=anthropic&logoColor=white" alt="Claude Code"></a>
<a href="https://openai.com/codex"><img src="https://img.shields.io/badge/Codex-contributor-412991?logo=openai&logoColor=white" alt="Codex"></a>

Claude Code ✦ Anthropic · Codex ✦ OpenAI
