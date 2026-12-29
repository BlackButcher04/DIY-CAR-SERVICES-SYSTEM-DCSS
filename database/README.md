# Database files

| File | What it is |
| --- | --- |
| `dcss.sql` | **Schema only** — every table, key and constraint the application needs. No rows, no credentials, no personal data. |
| `seed.sql` | One neutral `customize` row (workshop name, default colour, the six default time slots, daily limit `1`). No accounts, services, vehicles, bookings or feedback. |
| `upgrades/*.sql` | Changes released after the original schema. A fresh install from `dcss.sql` already includes all of them; they are only for databases created before the change they describe. |

## Schema in brief

The core is one `user` table holding a person's name, email, password, phone, `userType`
and OTP state. `customer` and `admin` are membership tables keyed by `userID`; the role's
row must exist for that user to sign in. Vehicles live in the `Vehicle` table and belong
to a customer.

`booking` links a vehicle to a date/time slot. Its optional `created_at` supports the
30-minute checkout hold. Its services are line items in `booking_service` (one row per
selected service). `services.price_range` is only a catalogue label. A service used by a booking cannot be deleted (the foreign key is
`ON DELETE RESTRICT`). Every booking has exactly one `payment` row (`bookingID` is
unique) holding the gateway bill number, deposit amount, status and date. The
deposit amount is the exact sum of the selected services' deposits.
`payment.paymentStatus` is `Valid` or `Invalid`; only a valid payment moves a booking to
`Book Successful`. `feedback` optionally points at a customer; the public contact form
leaves that link null. An author's name and email are read from the linked account; an
unlinked message is shown as Guest. A service review also names the completed `bookingID`
and carries a 1–5 `rating` (both set together; one review per booking). `customize`,
`otp_throttle` and `mail_settings` stay as operational singleton/bucket support tables.

## Fresh install

Easiest: open the site in a browser. `install.php` creates the database when it
is missing, imports `dcss.sql` + `seed.sql`, and asks for the first admin
account. Once an admin exists the installer refuses to run again.

Manually:

```bash
mysql -u root -p -e "CREATE DATABASE dcss CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
mysql -u root -p dcss < database/dcss.sql
mysql -u root -p dcss < database/seed.sql
```

Then create the first admin — there is no default admin password. Generate a
bcrypt hash:

```bash
php -r "echo password_hash('YourPassword123', PASSWORD_DEFAULT), PHP_EOL;"
```

and insert it:

```sql
INSERT INTO user (firstName, lastName, email, password, userType)
VALUES ('Your', 'Name', 'you@example.com', '<bcrypt hash from above>', 'Admin');
INSERT INTO admin (userID) VALUES (LAST_INSERT_ID());
```

The `admin` row is what gives that user access to the admin console. The same applies
to a customer: insert the `user` row with `userType = 'Customer'` and its matching
`customer` row.

Everything else — services, branding, the toyyibPay key and category code
(Admin → Payment gateway), SMTP (Admin → Email settings) — is created in the
admin console after signing in at `auth/admin/login.php`.

## Upgrading an older database

Run the files in `upgrades/` newer than the database, oldest first. If the database
predates 2026-12-14, start with the hardening, mail-settings and OTP files:

```bash
mysql -u root -p dcss < database/upgrades/2026-12-14-hardening.sql
mysql -u root -p dcss < database/upgrades/2026-12-14-mail-settings.sql
mysql -u root -p dcss < database/upgrades/2026-12-14-otp-hardening.sql
```

Then upgrade the old admin/customer layout. **Back up first** — this migration is
one-way and its rollback is the backup:

```bash
mysqldump -u root -p dcss > dcss-before-user-centred.sql
mysql -u root -p dcss < database/upgrades/2026-12-27-user-centred.sql
mysql -u root -p dcss < database/upgrades/2026-12-27-rename-car-to-vehicle.sql
mysql -u root -p dcss < database/upgrades/2026-12-27-rename-carid-to-vehicleid.sql
mysql -u root -p dcss < database/upgrades/2026-12-28-booking-service.sql
mysql -u root -p dcss < database/upgrades/2026-12-28-drop-booking-service-price.sql
mysql -u root -p dcss < database/upgrades/2026-12-28-drop-booking-total-amount.sql
mysql -u root -p dcss < database/upgrades/2026-12-28-payment-status.sql
mysql -u root -p dcss < database/upgrades/2026-12-28-booking-feedback.sql
mysql -u root -p dcss < database/upgrades/2026-12-28-feedback-identity-cleanup.sql
```

The 2026-12-27 files must run exactly once, in the order above. The first file remaps
legacy admin IDs to `100000 + adminID`, copies customer IDs unchanged, turns every
legacy booking into a `payment` row, and drops the old columns it replaces. The second
changes the `car` table to `Vehicle`. The third renames `carID` to `vehicleID` in
`Vehicle` and `booking` (and the booking key index to match); the remaining vehicle
columns (`plate_number`, `brand`, etc.) stay unchanged.

The 2026-12-28 booking-service file replaces `booking.servicesID` with the
`booking_service` table and adds `booking.totalAmount`. The two drop files then remove
the unused `booking_service.servicePrice` display snapshot and the unused
`booking.totalAmount` copy; the selected services' deposits remain the source of truth
for `payment.depositAmount`. They must run only after the 2026-12-27 files, in that
order; back up first.

The payment-status file converts `payment.paymentStatus` from `Paid`/`Unpaid` to
`Valid`/`Invalid` and maps the old `Book Unsuccessful (Unpaid)` booking state to
`Pending Payment`. The booking-feedback file adds the optional `feedback.bookingID`
and `feedback.rating` columns, with a unique review per booking and a 1–5 rating check.
The feedback-identity file links legacy feedback rows to the matching Customer via the
old email, then drops the duplicated `feedback.name`, `feedback.email` and
`feedback.subject` columns. Author details are read from `user` through `customerID`.

Each file is written to be safe to read and states its rollback at the bottom.
# Staff access and audit upgrade

After the earlier dated upgrades, back up the database and apply upgrades/2026-12-28-staff-access-audit.sql once. It expands user.userType, adds admin.access_status with Approved as the default for existing Admin rows, and creates an initially empty audit_event table. Fresh installs already include these fields. This migration is preserving and does not create staff accounts or backfill audit history. Do not apply it twice. The audit table stores fixed event labels and record IDs, not form data or credentials. See the README for the current event coverage.

Per-subadmin permissions: apply upgrades/2026-12-28-staff-permissions.sql after the staff access audit migration. It creates the grant table with all permissions denied by default; Admin access remains role based. Back up first and do not apply this migration to a live database without an approved maintenance window.
