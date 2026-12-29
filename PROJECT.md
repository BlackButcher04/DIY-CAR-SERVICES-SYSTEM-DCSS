# DIY Car Services System (DCSS) — Project Reference

_Last updated: 2026-12-28 (Asia/Kuala Lumpur)_

## Overview

DCSS is a car-service workshop system: customers register vehicles and book a
service with an online deposit; the workshop moves each booking through check-in,
start and finish, then emails the customer. It is a server-rendered PHP 8 / MySQL
application with no build step.

## Source documents

- `README.md` — overview, features, setup, security model, test list.
- `docs/INSTALL.md` — Debian 12 and Windows installation guide.
- `database/README.md` — schema overview, fresh install, upgrades.
- `database/dcss.sql` — canonical empty schema; `database/seed.sql` — one neutral row.
- This file — living progress log, decisions and known issues.

## Stack, environment and rules

| Layer | Choice |
| --- | --- |
| Language | PHP 8.0+ (production guide uses 8.2; local CLI 8.4.27) |
| Database | MySQL 5.7+ / MariaDB 10.4+ (local MariaDB 11.4.13) |
| Web | Apache with `.htaccess` denials; Laragon at `http://localhost/dcss/` locally |
| Front end | Server-rendered templates + shared `assets/css/dcss.css`; CDN libraries pinned with SRI |
| Payments | toyyibPay hosted bill, sandbox by default; callback at `payment_callback.php` |
| Email | PHPMailer over SMTP from the admin Email settings page |
| PDF | bundled TCPDF |
| Tests | plain PHP scripts in `tests/` |

Rules and environment:

- Local project root: `C:\laragon\www\dcss`; branch `junhwa`; remote
  `https://github.com/BlackButcher04/DIY-CAR-SERVICES-SYSTEM-DCSS`.
- Configuration precedence: real environment → `.env` → code defaults
  (`app/env.php`). Never commit `.env`, keys, dumps or personal data.
- `.htaccess` protects `app/`, `tests/`, `database/`, `vendor/`, dotfiles and
  `admin/tcpdf/` on Apache. PHP's built-in server ignores these; use Apache for
  production-like checks.
- Every state-changing POST is CSRF-protected and ownership checks are scoped to
  the signed-in account. Uploads go through `dcss_save_upload()`.
- Follow the project's plan-approval gate: inspect, present a plan, wait for
  explicit approval before mutating.
- Fresh installs run `install.php` (schema + seed + first admin, then locks).
  `database/dcss.sql` ships no data.

## Architecture and data

Key entry points: `index.php` (public), `install.php`, `auth/` (customer sign-in
and OTP), `auth/admin/` (admin sign-in), `customer/` (portal), `admin/` (console),
`app/` (libraries), `payment_callback.php`, `feedback.php`.

Customer flow: sign up → email OTP → sign in → dashboard → add vehicle →
choose service → pick slot → review → pay deposit via toyyibPay → see current /
previous bookings → rate a completed service and send account feedback. Admin flow:
sign in → dashboard KPIs → booking list → check-in → start service → finish → ready
for pickup → past bookings/report; payment records, reviews, services, website
preferences, payment gateway and email settings are managed from the console.

The schema has 12 tables (the 2026-12-27 user-centred base plus the 2026-12-28
booking-service change):

- `user` — shared identity: name, email, password, phone, `userType` (`Customer`
  or `Admin`), shared OTP state. Unique email per role (`email,userType`).
- `customer`, `admin` — thin membership tables keyed by `userID` (FK to `user`).
- `Vehicle` — belongs to a customer; doubles as the booking's owner through
  `Vehicle.customerID`. No booking-to-customer duplicate column.
- `services` — catalogue: name, image, description, price range, decimal deposit.
- `booking` — vehicle, date, time slot, workflow status, `created_at`.
  `UNIQUE(booking_date, booking_time)` enforces one booking per slot.
- `booking_service` — a booking's service line items: `bookingID` + `servicesID`
  primary key. `payment.depositAmount` is the sum of the selected deposits.
- `payment` — exactly one per booking (`UNIQUE bookingID`), gateway `billNum`
  (unique), deposit amount, method, `paymentStatus` (`Valid`/`Invalid`), date.
- `feedback` — optional `customerID`, `comment`, optional `bookingID` + 1–5 `rating`
  (set together; one review per booking), `createdAt`. Author name and email come
  from the linked `user`; public contact-form messages are anonymous (Guest).
- `customize`, `otp_throttle`, `mail_settings` — operational support tables.

## Milestones

- Implemented in working tree (2026-12-28): Admin-only subadmin creation and approval, database-backed per-request access checks, and separate Admin-only audit views. The staff access and audit migration was applied to the live database earlier; the separate per-subadmin permissions migration remains unapplied. Audit coverage limitations are listed in README.md.

- Done — payment/slot/workflow hardening; CSRF, OTP hashing/purpose, safe uploads.
- Done — admin Email settings page + mailer module; safe mail-settings test.
- Done — directory reorganisation (`app/`, `auth/`, `actions/`, etc.).
- Done — public-release configuration, one-time installer, data-free schema.
- Done — Debian/Windows installation guide and merged EERD.
- Done — user-centred schema cleanup and flow verification (2026-12-27).
- Done — renamed the `car` table to `Vehicle`, including queries, schema and tests (2026-12-27).
- Done — renamed the `Vehicle` and `booking` key column `carID` to `vehicleID` (2026-12-27).
- Done — booking-service table and `booking.totalAmount` (2026-12-28).
- Done — removed the unused `booking_service.servicePrice` snapshot column (2026-12-28).
- Done — removed the unused `booking.totalAmount` copy (2026-12-28).
- Done — payment-state wording (`Valid`/`Invalid`), admin and customer payment-records pages, completed-booking
  ratings and landing-page reviews (2026-12-28).
- Done — removed the duplicated `feedback.name`, `feedback.email` and
  `feedback.subject` columns; author details now come from the linked account (2026-12-28).
- Deferred — optional schema/site improvements recorded under Known issues.

## Progress log

| Date | Change | Files | Verification | Notes |
| --- | --- | --- | --- | --- |
| 2026-12-14 | Payment/slot/workflow hardening; admin mail page; tree reorg; security pass | `app/`, `auth/`, `admin/`, `customer/`, `database/upgrades/2026-12-14-*.sql`, tests | 10 PHP suites passed before this change set | See git log through 4b56b94 |
| 2026-12-15 | Public-release config + installer; data-free dump; safe mail test; installation guide | `install.php`, `database/`, `docs/INSTALL.md`, `README.md`, tests | Installer + suite checks passed | See git log through 2304356 |
| 2026-12-27 | User-centred schema cleanup: new `user` identity, thin `customer`/`admin`, `payment` table, feedback/customer link, banner cleanup, dropped redundant columns; one-way migration | `database/dcss.sql`, `database/upgrades/2026-12-27-user-centred.sql`, `app/otp.php`, `app/booking.php`, `app/payments.php`, auth/admin/customer pages and actions, `install.php`, `feedback.php`, tests | In progress — final suite and live migration pending | Backup before applying live migration |
| 2026-12-27 | Signed-in customer feedback page, all three home banners, schema regression, docs, this reference | `customer/feedback.php`, `customer/actions/feedback_submit.php`, `customer/header.php`, `customer/home.php`, `tests/schema_v2_test.php`, `README.md`, `database/README.md`, `PROJECT.md` | PHP lint + full verification pending | Planned remaining work in the approved cleanup |
| 2026-12-27 | Applied the user-centred migration to the live `dcss` database; final verification | `database/upgrades/2026-12-27-user-centred.sql`, tests, docs | PHP lint 43 files clean; 11/11 suites pass (schema, links, env + 8 HTTP); disposable HTTP walk-through confirmed all 3 banners and signed-in feedback (`customerID`, `createdAt`); 5 users, 11 payments, 4 feedback rows preserved | Backup: `C:\laragon\backups\dcss-pre-user-centred-20261227-2002.sql`; scratch databases dropped |
| 2026-12-27 | Renamed the `car` table to `Vehicle` across the schema, migration, app queries and docs | `database/dcss.sql`, `database/upgrades/2026-12-27-rename-car-to-vehicle.sql`, 20 PHP files, `README.md`, `database/README.md`, tests | Live migration applied (10 vehicles preserved, FK→Vehicle); PHP lint 90 files clean; schema/links/env + 8 HTTP suites pass; 10/10 session-scoped customer page renders pass | Backup: `C:\laragon\backups\dcss-pre-vehicle-rename-20261227-2107.sql`; column names unchanged |
| 2026-12-27 | Renamed `Vehicle.carID` and `booking.carID` to `vehicleID`, plus the booking key index, up queries and docs | `database/dcss.sql`, `database/upgrades/2026-12-27-rename-carid-to-vehicleid.sql`, 20 PHP files, `README.md`, `database/README.md`, tests | Live migration applied; 10 vehicles/11 bookings and FK preserved; PHP lint 90 files clean; schema/links/env + 8 HTTP suites pass; 10/10 session-scoped customer page renders pass; scratch upgrade and fresh schema imports pass | Backup: `C:\laragon\backups\dcss-pre-vehicleid-20261227-2133.sql` |
| 2026-12-28 | Split booking services into `booking_service` and added `booking.totalAmount`; adapted booking selection, admin booking actions, queries, docs, tests and the current-schema ERD | `database/dcss.sql`, `database/upgrades/2026-12-28-booking-service.sql`, `app/booking.php`, `app/payments.php`, customer/admin booking actions and pages, tests, `README.md`, `database/README.md`, `docs/DATABASE-ERD.png`, `PROJECT.md` | Live migration applied: 11 bookings, 11 booking_service rows and 11 payments preserved; totals verified; PHP lint 321 files clean; schema/links/env + 8 HTTP suites pass; disposable 10-check multi-service booking flow pass | Backup: `C:\laragon\backups\dcss-pre-booking-service-20261228-0044.sql` |
| 2026-12-28 | Removed `booking_service.servicePrice`; kept multi-service bookings and the `booking_service` table | `database/dcss.sql`, `database/upgrades/2026-12-28-drop-booking-service-price.sql`, `app/booking.php`, tests, `README.md`, `database/README.md`, `docs/DATABASE-ERD.png`, `PROJECT.md` | Live migration applied: 11 booking_service rows and 11 payments preserved; total mismatch 0; 0 booking_service rows without service; PHP lint 51 files clean; schema/links/env + 8 HTTP suites pass; fresh `dcss.sql` scratch import schema test pass; ERD visually reviewed | Backup: `C:\laragon\backups\dcss-pre-drop-serviceprice-20261228-0139.sql`; remaining `servicePrice` mentions are migration history or the regression assertion |
| 2026-12-28 | Removed the unused `booking.totalAmount` copy; the payment deposit and sum of selected service deposits remain the source of truth | `database/dcss.sql`, `database/upgrades/2026-12-28-drop-booking-total-amount.sql`, `app/booking.php`, tests, `README.md`, `database/README.md`, `docs/DATABASE-ERD.png`, `PROJECT.md` | Live migration applied: 11 bookings, 11 booking_service rows and 11 payments preserved; payment-vs-service-sum mismatch 0; column and check constraint gone; PHP lint 51 files clean; schema/links/env + 8 HTTP suites pass; fresh dcss.sql scratch import passes schema test; 10-check multi-service flow passes; ERD visually reviewed | Backup: `C:\laragon\backups\dcss-pre-drop-booking-total-20261228.sql` |
| 2026-12-28 | Screenshot evidence audit of the information types presented in the customer and admin UI | `_shots/info-audit-2026-12-28/` (20 screenshots + `README.md`, gitignored), `PROJECT.md` | 20 screens captured from the throwaway `dcss_shot` clone; all three requested views confirmed for both roles; live `dcss` still has 5 users / 11 bookings and booking 21 remains `Available for Pickup`; no code changed | Screens contain PII and were kept in ignored `_shots/`; payment status, method, date and bill number are stored but not rendered in the UI |
| 2026-12-28 | Payment-state clarity, admin and customer payment records, completed-booking reviews (1–5 + comment, one per booking), customer review form/links and public top-3 rated services | `database/dcss.sql`, `database/upgrades/2026-12-28-payment-status.sql`, `database/upgrades/2026-12-28-booking-feedback.sql`, `app/booking.php`, `app/payments.php`, `app/ui.php`, admin/customer booking pages, `admin/payment_records.php`, `customer/payment_records.php`, `customer/header.php`, `customer/booking_feedback.php`, `customer/actions/booking_feedback_submit.php`, `index.php`, tests, `docs/DATABASE-ERD.png`, docs, `PROJECT.md` | Live migration applied: payment Valid 9 / Invalid 2, booking Available 9 / Pending Payment 2; PHP lint 95 files clean; 12/12 suites pass (85 schema checks; 9 HTTP suites incl. 14-check feedback and customer-payment flow; links + env); fresh `dcss.sql` scratch import passes; ERD regenerated and visually reviewed | Backup: `C:\laragon\backups\dcss-pre-payment-feedback-20261228-1000.sql`; old `Paid`/`Unpaid` values converted |
| 2026-12-28 | Removed duplicated feedback author fields `name`, `email`, `subject`; author display now comes from the linked `customerID` account (Guest when unlinked); public contact form is message-only | `database/dcss.sql`, `database/upgrades/2026-12-28-feedback-identity-cleanup.sql`, `admin/dashboard.php`, `index.php`, `feedback.php`, `customer/feedback.php`, `customer/actions/feedback_submit.php`, `customer/actions/booking_feedback_submit.php`, tests, `README.md`, `database/README.md`, `docs/DATABASE-ERD.png`, `PROJECT.md` | Pending final verification | Backup: `C:\laragon\backups\dcss-pre-feedback-columns-20261228-1330.sql` |
| 2026-12-28 | Final verification of feedback identity cleanup: legacy rows 7–9 link to account 8, row 10 is Guest; both forms are message-only; dashboard author details come from the account | Same files as the feedback cleanup row | Live migration applied (4 feedback rows preserved; name/email/subject gone); PHP lint 58 files clean; schema, links, env and all HTTP suites pass (12/12 suites, including 14 feedback-flow checks); fresh `dcss.sql` import passes; dashboard query and landing review query render | Backup: `C:\laragon\backups\dcss-pre-feedback-columns-20261228-1330.sql` |

## Decisions and open questions

- `user` is the single identity; `customer` and `admin` remain thin subtype tables
  (their only identifying column used to be removed as redundant). Role guards
  stay separate per portal.
- `booking.customerID` was removed: the customer is reached via
  `booking.vehicleID → Vehicle.customerID`. Assumption: vehicle ownership does not
  change during a booking. Revisit if ownership transfer becomes a feature.
- A booking has one or more services through `booking_service`; `payment.depositAmount`
  is the exact sum of the selected services' deposits. A service used by a
  booking cannot be deleted (`ON DELETE RESTRICT`).
- `booking_service` stores only the `bookingID` + `servicesID` link. The former
  `servicePrice` display snapshot was removed; `services.price_range` remains the
  catalogue label only.
- Every booking has one payment; `payment` replaces booking-level
  `bill_num` / `pay_amount` duplication. `paymentStatus` is `Valid` or `Invalid`;
  a new payment starts `Invalid` and the booking starts `Pending Payment`. A
  gateway-confirmed `Valid` payment sets the booking to `Book Successful`. The
  previous Paid/Unpaid wording was migrated on 2026-12-28.
- Feedback `customerID` is nullable to preserve anonymous guest contact-form messages.
  Author name and email come from the linked `user` account through `customerID`;
  the duplicated feedback name/email/subject columns were removed. Email is unique per
  role, not globally, because the same address existed as both admin and customer.
- A customer can review a completed booking once. A review needs both
  `feedback.bookingID` and a 1–5 `rating`; general contact-form messages keep
  both null. Reviews must be checked against the customer's own vehicle.
- All three `ads_banner1..3` remain fixed columns and are all shown on the customer
  home page. No extra banner table.
- Open question: whether to add staff ownership/audit later; `services.adminID`
  and admin `status` were dropped as unused for the current flow.

## Known issues

- Several HTTP suites rely on legacy demo accounts in the local development
  database; a fresh empty install cannot run all of them without fixtures.
- The 2026-12-27 schema migration has been applied to local `dcss` after a fresh
  dump backup. It is one-way; rollback is restoring
  `C:\laragon\backups\dcss-pre-user-centred-20261227-2002.sql`.
- The `car` → `Vehicle` rename was applied on 2026-12-27 after an additional
  dump backup (`C:\laragon\backups\dcss-pre-vehicle-rename-20261227-2107.sql`).
  The follow-up migration renamed `carID` to `vehicleID` in `Vehicle` and
  `booking` after the `dcss-pre-vehicleid-20261227-2133.sql` backup.
- The 2026-12-28 booking-service migration was applied to local `dcss` after
  the `C:\laragon\backups\dcss-pre-booking-service-20261228-0044.sql` dump.
- The 2026-12-28 drop-`servicePrice` migration was applied after the
  `C:\laragon\backups\dcss-pre-drop-serviceprice-20261228-0139.sql` dump.
- The 2026-12-28 payment-status and booking-feedback migrations were applied after
  the `C:\laragon\backups\dcss-pre-payment-feedback-20261228-1000.sql` dump.
- `UserManual.pdf` still describes older URLs/fields; smoke tests and docs are the
  current reference.
- Resolved 2026-12-28: payment state is now displayed on the customer current and
  previous booking tables and on both admin booking lists. The new admin and
  customer Payment records pages show payment status, method, bill number and
  payment date for every payment in their scope.
- Optional deferred items: encrypt toyyibPay keys at rest, remove unused Twilio
  SDK, remove dead PHPMailer comment block, and later ADR/schema/report cleanup.

- 2026-12-28 � Implemented per-subadmin permissions in the working tree. Fresh schema and preserving upgrade add staff_permission; all grants default to denied, Admin remains full access, and every console page/direct action is checked on the next request. User Access Control edits are Admin-only and permission changes are audited. No live database was accessed or migrated for this feature. Release blockers remain: the known email ambiguity and incomplete audit coverage documented in README.md.

