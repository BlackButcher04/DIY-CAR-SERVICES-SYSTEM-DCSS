# Database files

| File | What it is |
| --- | --- |
| `dcss.sql` | **Schema only** — every table, key and constraint the application needs. No rows, no credentials, no personal data. |
| `seed.sql` | One neutral `customize` row (workshop name, default colour, the six default time slots, daily limit `1`). No accounts, services, cars, bookings or feedback. |
| `upgrades/*.sql` | Changes released after the original schema. A fresh install from `dcss.sql` already includes all of them; they are only for databases created before the change they describe. |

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
INSERT INTO admin (email, pass, fname, lname, status)
VALUES ('you@example.com', '<bcrypt hash from above>', 'Your', 'Name', 'Admin');
```

Everything else — services, branding, the toyyibPay key and category code
(Admin → Payment gateway), SMTP (Admin → Email settings) — is created in the
admin console after signing in at `auth/admin/login.php`.

## Upgrading an older database

Run the files in `upgrades/` newer than the database, oldest first, for example:

```bash
mysql -u root -p dcss < database/upgrades/2026-12-14-hardening.sql
mysql -u root -p dcss < database/upgrades/2026-12-14-mail-settings.sql
mysql -u root -p dcss < database/upgrades/2026-12-14-otp-hardening.sql
```

Each file is written to be safe to read and states its rollback at the bottom.
