# DIY Car Services System (DCSS)

Booking, payment and workshop-management system for **Wei Car Repair and Service** — a
real-world-style PHP/MySQL application built as a university software-engineering project.

A customer picks a service, chooses a slot, pays a deposit online and tracks the job; the
workshop moves each booking through a check-in → start → finish workflow and emails the
customer when the car is ready.

---

## Contents

| Path | What it is |
| --- | --- |
| `index.php` | Marketing site — services, how it works, contact form, map |
| `login.php`, `signup.php`, `forgotpassword.php` | Customer auth, email OTP flow |
| `login-admin.php`, `forgotpassword-admin.php` | Admin auth |
| `customer/` | Customer portal — vehicles, booking flow, history, account |
| `admin/` | Admin console — dashboard, bookings, service catalogue, settings |
| `assets/` | Design system (`css/dcss.css`), behaviour (`js/dcss.js`), PHP helpers (`ui.php`), hero art |
| `images/` | Vehicle and service photography referenced from the database |
| `vendor/` | Composer dependencies (PHPMailer, Twilio) |
| `connection.php` | MySQL connection settings |
| `dcss (14).sql` | Schema + seed data |

---

## Features

**Customer**
- Register, verify by email OTP, sign in, reset password
- Add and manage vehicles (plate, brand, model, year, photo), subject to a per-account limit
- Book a service: pick service → slot → review → pay deposit
- Current and previous booking records, live status tracking
- Account settings and password change

**Admin**
- Dashboard with KPIs and the recent-bookings workflow
- Current (pending / in-progress) and previous booking lists, printable job report (TCPDF)
- Service catalogue CRUD with pricing, deposit and image
- Storefront settings: branding, banners, accent colour, availability, map location
- Payment gateway account configuration, staff account settings

---

## Stack

| Layer | Choice |
| --- | --- |
| Language | PHP 8.2 |
| Database | MySQL / MariaDB (`dcss`) |
| Auth | Server sessions; bcrypt (`password_hash`) for admin and newer customer rows |
| Payments | [toyyibPay](https://toyyibpay.com) — hosted bill, sandbox URL by default |
| Email | PHPMailer over SMTP |
| SMS | Twilio SDK (installed; OTP delivery currently by email) |
| PDF | TCPDF |
| Front end | Server-rendered PHP, no build step |

### Front-end libraries (CDN, SRI-pinned)

Lucide icons · jQuery 3.6.0 · DataTables 1.13.7 · SweetAlert2 11.10.5 · flatpickr 4.6.13 ·
Leaflet 1.9.4 · Figtree (Google Fonts)

All of them carry `integrity` + `crossorigin` attributes. If you change a pinned version,
recompute its SRI hash or the browser will refuse to run the file.

---

## Design system

The whole UI is one token set in `assets/css/dcss.css`: a neutral ramp (`--n0`…`--n95`),
`--ink` / `--ink-2` / `--ink-3` text tones, hairline borders and small radii, Figtree
throughout. The tenant accent comes from the `customize.colour` column and is applied as
`--brand` on `<body>`, so a workshop can recolour the product without touching CSS.

Shared primitives: `.card`, `.kpi-grid` / `.kpi`, `.table`, `.btn` (+ `-primary`, `-brand`,
`-soft`, `-danger`, `-sm`), `.badge-*`, `.pill`, `.field` / `.form-grid`, `.auth`, `.tile`.

`assets/ui.php` holds the small helpers every page uses — `dcss_brand()`,
`dcss_status_class()`, `dcss_initials()`, `dcss_money()`, `dcss_active()`.

`assets/js/dcss.js` converts `<i data-lucide="…">` into SVG, initialises DataTables,
flatpickr and SweetAlert2 toasts. It must load on every page or icons silently vanish.

---

## Getting started

### 1. Requirements

- Apache + PHP 8.0 or newer (XAMPP, Laragon, or similar)
- MySQL 5.7+ / MariaDB 10.4+
- Composer

### 2. Database

Create the database and import the dump:

```bash
mysql -u root -p -e "CREATE DATABASE dcss"
mysql -u root -p dcss < "dcss (14).sql"
```

Or import `dcss (14).sql` through phpMyAdmin.

### 3. Dependencies

```bash
composer install
```

### 4. Configuration

Edit `connection.php` with your MySQL credentials:

```php
$servername = "localhost";
$userdb     = "root";
$passdb     = "";
$namedb     = "dcss";
```

Then set your own values before running real traffic:

| Where | What |
| --- | --- |
| `admin/done_service.php` | SMTP `Username` / `Password` / `setFrom` — currently `your_email@gmail.com` placeholders |
| `otp-adm.php`, `otp-cus.php` | Same SMTP fields for OTP mail |
| `customer/booking_payment.php` | toyyibPay secret key and category code |
| `customize` table | Workshop name, banners, colour, phone, location, availability |

### 5. Run

Drop the project in your web root and open `index.php`, or serve it directly:

```bash
php -S 127.0.0.1:8080
```

---

## Security notes

This is a coursework project. Read the following before exposing it anywhere.

- `connection.php` ships with root and an empty password. Change it.
- The payment flow runs against the **toyyibPay sandbox** (`dev.toyyibpay.com`). Switch the
  URL to production and load the keys from the admin settings page before taking money.
- SMTP credentials are placeholders in the repo; the app will not send mail until you set
  them. Prefer environment variables over committing real credentials.
- `dcss (14).sql` seeds the database with sample customers and one admin account. Their
  details and password hashes exist in the dump and in git history — replace the data, or
  re-export a sanitised dump, before sharing the project.
- Several flow endpoints rely on session state rather than re-validating that the resource
  belongs to the signed-in account. Add ownership checks before production use.
- `admin/_snap.php` and `customer/_snap.php` exist only for local screenshotting, seed a
  session and bypass the login gate. They are `.gitignore`d — keep it that way.

---

## Repository layout

```
.
├── admin/                  workspace console
│   └── tcpdf/              PDF library
├── customer/               customer portal
├── assets/
│   ├── css/dcss.css        the design system
│   ├── js/dcss.js          icons, tables, pickers, toasts
│   ├── img/                hero illustration
│   └── ui.php              shared PHP helpers
├── images/                 uploaded and seeded media
├── vendor/                 Composer packages
├── connection.php          database connection
└── dcss (14).sql           schema + seed data
```

---

## Built with

The UI was rebuilt from scratch onto a single neutral design system, with the interface
work carried out by **Claude Code** and **Codex**, and every change verified against a
scripted 13-page browser sweep (status codes, layout overflow, icon rendering, console
errors).

<a href="https://claude.com/claude-code"><img src="https://img.shields.io/badge/Claude%20Code-contributor-d97757?logo=anthropic&logoColor=white" alt="Claude Code"></a>
<a href="https://openai.com/codex"><img src="https://img.shields.io/badge/Codex-contributor-412991?logo=openai&logoColor=white" alt="Codex"></a>

Claude Code ✦ Anthropic · Codex ✦ OpenAI
