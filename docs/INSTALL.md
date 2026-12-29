# Installation guide

DCSS runs on **PHP 8.0+**, **MySQL 5.7+ / MariaDB 10.4+** and any web server that
executes PHP. No Composer, no Node build: `vendor/` and `admin/tcpdf/` are already
in the repository. These guides walk through a fresh install on:

- [Debian 12](#option-a--debian-12-apache--php-82--mariadb) (Apache + PHP 8.2 + MariaDB 10.11)
- [Windows](#option-b--windows-laragon--xampp) (Laragon or XAMPP)

## Compatibility

| Item | Notes |
| --- | --- |
| PHP | Code uses PHP 8.0+ features only; verified on 8.4, Debian 12 ships 8.2. Needs `mysqli`, `curl`, `openssl`, `mbstring` (+ `gd` used by TCPDF for images) |
| Database | InnoDB; MariaDB 10.11 (Debian 12) and MySQL 8 work |
| Case sensitivity | All script and asset references match the real filenames' case, so Linux is fine |
| Apache | `.htaccess` files do the security work: they need `AllowOverride All`; `images/.htaccess` uses `Header` → enable `mod_headers`; `mod_alias` is built in |
| nginx | `.htaccess` is ignored — add the deny rules from the [nginx variant](#nginx-variant) |
| Outbound HTTPS | Needed for toyyibPay and SMTP (`ca-certificates`); failed sends surface in the admin "Send test email" |
| Scheduler | None. Mail is sent in the request; no cron/queue |

---

# Option A — Debian 12 (Apache + PHP 8.2 + MariaDB)

## 1. Install packages

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server mariadb-client git unzip ca-certificates \
  php8.2-cli php8.2-mysql php8.2-curl php8.2-mbstring php8.2-xml php8.2-gd libapache2-mod-php8.2
sudo a2enmod headers
sudo systemctl enable --now apache2 mariadb
```

`mod_alias` (used by the root `.htaccess`) is enabled by default. If you use
PHP-FPM instead of `mod_php`, see the [nginx variant](#nginx-variant) — the same
PHP packages apply with `php8.2-fpm`.

## 2. Get the code

```bash
sudo git clone https://github.com/BlackButcher04/DIY-CAR-SERVICES-SYSTEM-DCSS.git /var/www/dcss
```

The default branch `master` is the clean release (no demo data dump). If you will
not be pulling updates through git, you can remove the clone metadata:
`sudo rm -rf /var/www/dcss/.git` (the root `.htaccess` blocks it either way).

## 3. Create the database and a dedicated user

Debian's MariaDB `root` uses unix_socket authentication, so the web application
needs its own account:

```bash
sudo mariadb
```

```sql
CREATE DATABASE dcss CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dcss'@'localhost' IDENTIFIED BY 'REPLACE-WITH-A-STRONG-PASSWORD';
GRANT ALL PRIVILEGES ON dcss.* TO 'dcss'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

`ALL` on `dcss.*` is enough for the installer to create the tables and seed the
first row. (Only if you want `install.php` to create the database itself do you
need a server-level `CREATE` privilege — not necessary if you ran the SQL above.)

## 4. Configure `.env`

```bash
cd /var/www/dcss
sudo cp .env.example .env
sudo nano .env
```

```dotenv
DCSS_DB_HOST=localhost
DCSS_DB_USER=dcss
DCSS_DB_PASS=REPLACE-WITH-A-STRONG-PASSWORD
DCSS_DB_NAME=dcss
DCSS_BASE_URL=https://dcss.example.com      # or http://SERVER_IP for now; no trailing slash
DCSS_TOYYIB_SANDBOX=1                       # 1 = sandbox, 0 = production
DCSS_MAIL_KEY=                              # optional: openssl rand -hex 32
```

`DCSS_DB_PASS` empty means "empty password"; if the key is absent the code's local
default (`root`) applies. `DCSS_MAIL_KEY` is optional: with it, the SMTP password
saved in Admin → Email settings is encrypted in the database.

## 5. Permissions

```bash
sudo chown -R root:www-data /var/www/dcss
sudo find /var/www/dcss -type d -exec chmod 0755 {} \;
sudo find /var/www/dcss -type f -exec chmod 0644 {} \;
sudo chown root:www-data /var/www/dcss/.env
sudo chmod 0640 /var/www/dcss/.env
sudo chown -R www-data:www-data /var/www/dcss/images
```

`images/` must be writable by Apache for logo/banner/service/vehicle uploads.
Everything else stays read-only to the web-server user; `.env` must be readable by
it but not by others.

## 6. Apache virtual host

```bash
sudo nano /etc/apache2/sites-available/dcss.conf
```

```apache
<VirtualHost *:80>
    ServerName dcss.example.com
    DocumentRoot /var/www/dcss

    <Directory /var/www/dcss>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
        DirectoryIndex index.php
    </Directory>

    ErrorLog  ${APACHE_LOG_DIR}/dcss-error.log
    CustomLog ${APACHE_LOG_DIR}/dcss-access.log combined
</VirtualHost>
```

```bash
sudo a2dissite 000-default.conf
sudo a2ensite dcss.conf
sudo apache2ctl configtest
sudo systemctl reload apache2
```

> **`AllowOverride All` is mandatory.** The `.htaccess` files are what block
> `.env`, `.git` and the code folders (`app/`, `tests/`, `database/`, `vendor/`,
> `admin/tcpdf/`). Without it these are readable over HTTP.
> With only `http://SERVER_IP` there is no DNS name yet; use the same config with
> `ServerName` omitted or set to the IP.

## 7. PHP settings — `/etc/php/8.2/apache2/php.ini`

```ini
upload_max_filesize = 8M
post_max_size = 12M
memory_limit = 256M
date.timezone = Asia/Kuala_Lumpur
display_errors = Off
log_errors = On
```

```bash
sudo systemctl restart apache2
```

(Debian's default upload limit is 2 MB; the app accepts images up to 5 MB.)

## 8. HTTPS and firewall (recommended for production)

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d dcss.example.com
sudo ufw allow OpenSSH && sudo ufw allow 'Apache Full' && sudo ufw enable
```

Then set `DCSS_BASE_URL=https://dcss.example.com` in `.env`. Session cookies get
the `Secure` flag automatically when the request is HTTPS. toyyibPay's callback
needs a **public** URL; `localhost` can never receive it.

## 9. Run the installer

Open **`http://dcss.example.com/install.php`** directly.

> On a fresh clone the landing page has no tables to read yet — `install.php` is
> the entry point. Opening another page first only shows a database error.

1. The installer connects with `.env`, imports `database/dcss.sql` (empty schema)
   and `database/seed.sql` (one neutral workshop row), and asks for the first admin
   email / name / password.
2. It creates the admin (hashed) and **signs you in**, because a sign-in code can
   only be emailed after SMTP is configured.
3. From then on it refuses to run again (it closes itself as soon as an admin exists).

## 10. Configure the workshop (admin console)

Everything below is configured in the console — no file edits:

- **Website preferences** — name, logo, banner, colour, social/map details.
- **Operations** — opening days, time slots, daily booking limit, garage location.
- **Service catalogue** — services, prices/deposits, photos (uploads land in `images/`).
- **Payment gateway** — your toyyibPay **Secret Key** and **Category Code**.
- **Email settings** — SMTP host, port, security, username, password, From address.
  Save, then press **Send test email**. This is the only place SMTP is configured:
  clearing the settings turns mail off; there is no environment fallback.

If mail is not configured yet, one-time codes are written to the PHP error log
instead of being shown to the browser (`/var/log/apache2/dcss-error.log` with
`mod_php`).

## 11. Verify

```bash
curl -sI http://dcss.example.com/index.php            # 200
curl -sI http://dcss.example.com/.env                 # 403
curl -sI http://dcss.example.com/.git/config          # 403
curl -sI http://dcss.example.com/app/security.php     # 403
curl -sI http://dcss.example.com/vendor/autoload.php  # 403
curl -sI http://dcss.example.com/admin/tcpdf/tcpdf.php # 403
```

If any of those return `200`, Apache is not applying `.htaccess` — check
`AllowOverride All` and `mod_alias`.

### nginx variant

With nginx + PHP-FPM (`.htaccess` is ignored, so add the same rules to the server
block):

```nginx
server {
    listen 80;
    server_name dcss.example.com;
    root /var/www/dcss;
    index index.php;

    location ~ /\.(git|env) { deny all; }
    location ~ ^/(app|tests|database|vendor|admin/tcpdf)/ { deny all; }
    location ~ ^/images/.*\.php$ { deny all; }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
}
```

---

# Option B — Windows (Laragon / XAMPP)

## 1. Install a PHP/MySQL stack

- **Laragon Full** (recommended): Apache 2.4, PHP 8.2/8.4, MySQL/MariaDB — laragon.org
- or **XAMPP** with PHP 8.2+

Enable the PHP extensions `mysqli`, `curl`, `openssl`, `mbstring` (Laragon: on by
default; XAMPP: check `C:\xampp\php\php.ini` and uncomment them). No Composer.

## 2. Put the project in the web root

Download the ZIP from GitHub, or:

```powershell
git clone https://github.com/BlackButcher04/DIY-CAR-SERVICES-SYSTEM-DCSS.git C:\laragon\www\dcss
```

Start **Apache** and **MySQL** from Laragon.

## 3. Make sure `.htaccess` is allowed

- Laragon's automatic virtual hosts use `AllowOverride All` and load `mod_headers`
  and `mod_alias` — the bundled `.htaccess` files work as-is.
- XAMPP: in `C:\xampp\apache\conf\httpd.conf`, the
  `<Directory "C:/xampp/htdocs">` block needs `AllowOverride All`, and
  `LoadModule headers_module modules/mod_headers.so` must be uncommented.

Without this, `http://localhost/dcss/.env` would be served as text and
`images/.htaccess` (which sets a security header) can cause a 500 error.

## 4. Create `.env`

In `C:\laragon\www\dcss`:

```powershell
Copy-Item .env.example .env
notepad .env
```

```dotenv
DCSS_DB_HOST=localhost
DCSS_DB_USER=root
DCSS_DB_PASS=your-mysql-root-password     # Laragon default is often empty
DCSS_DB_NAME=dcss
DCSS_BASE_URL=http://localhost/dcss
DCSS_TOYYIB_SANDBOX=1
DCSS_MAIL_KEY=
```

Simplest: let the installer create the database with the MySQL root credentials
above. To use a dedicated database user instead, run the same SQL as in the Debian
section, step 3 (HeidiSQL / phpMyAdmin in Laragon).

> In Explorer turn on "File name extensions" so the file is really `.env`, not
> `.env.txt`.

## 5. PHP limits

Laragon menu → PHP → `php.ini` (XAMPP: `C:\xampp\php\php.ini`):

```ini
upload_max_filesize = 8M
post_max_size = 12M
date.timezone = Asia/Kuala_Lumpur
```

Restart Apache. (XAMPP defaults to 2 MB, which breaks 5 MB image uploads.)

## 6. Run the installer

Open **`http://localhost/dcss/install.php`** → create the first admin → you are
signed in to the console. Then configure Website preferences, Operations, Services,
Payment gateway and Email settings as in the Debian section, step 10.

## 7. Verify

`http://localhost/dcss/` shows the site; and these must be **403 Forbidden**:

- `http://localhost/dcss/.env`
- `http://localhost/dcss/.git/config`
- `http://localhost/dcss/app/security.php`
- `http://localhost/dcss/vendor/autoload.php`
- `http://localhost/dcss/admin/tcpdf/tcpdf.php`

If `.env` opens as text, Apache is not honouring `.htaccess` (step 3).

> `DCSS_BASE_URL` must be the address users actually open, including the subfolder
> and without a trailing slash. toyyibPay's server callback cannot reach
> `localhost`; sandbox payments still settle when the customer returns (the app
> verifies the bill with toyyibPay's API), but production needs a public HTTPS URL.
> Do not serve the app with `php -S` in production — the built-in server ignores
> `.htaccess`.

---

## Day-2 operations

| Task | How |
| --- | --- |
| Update code | `git pull` (or replace files). `vendor/` is committed — no Composer step |
| Backups | Dump the database (`mysqldump -u dcss -p dcss > backup.sql`) **and** copy `images/` and `.env` securely |
| Schema changes | Fresh install: `database/dcss.sql` already has everything. Older databases: run files in `database/upgrades/` in date order |
| Moving servers | Copy files, `.env`, `images/`, and import the database dump; keep `DCSS_MAIL_KEY` the same or re-save the SMTP password |
| Reset a forgotten admin password | `php -r "echo password_hash('NewPassword1', PASSWORD_DEFAULT);"` then update `user.password` for that admin (`userType = 'Admin'`) in SQL |

## Troubleshooting

| Symptom | Cause / fix |
| --- | --- |
| "Service temporarily unavailable" on any page | Database not created or wrong `DCSS_DB_*`. Create it and open `install.php` |
| Installer says it cannot prepare the database | DB user lacks privileges, wrong password, or MariaDB not running. Check `.env` |
| `.env` is readable in the browser | `AllowOverride All` missing (Apache), or you are on nginx / `php -S` — add the deny rules |
| Images return 500 under Apache | `mod_headers` not enabled (`sudo a2enmod headers`) |
| Image upload fails | Raise `upload_max_filesize` / `post_max_size`, restart PHP |
| No OTP email arrives | Configure and test SMTP in Admin → Email settings; until then codes go to the PHP error log |
| "Send test email" fails | The page prints the real SMTP error (host, port, TLS, app password) |
| toyyibPay does not settle a payment | `DCSS_BASE_URL` must be the public URL the customer uses; sandbox flag in `.env` must match the key |
| 403 on a page you need | The root `.htaccess` denies only `app|tests|database|vendor|admin/tcpdf` and dotfiles — user pages are `/auth`, `/admin`, `/customer`, root |

## Security checklist for production

- [ ] `DCSS_BASE_URL` is HTTPS and the domain has a valid certificate
- [ ] `.env` is `0640 root:www-data` (or equivalent), never committed
- [ ] `https://your-site/.env`, `/.git/config`, `/app/…`, `/vendor/…` return 403
- [ ] The database user has rights only on `dcss.*` (not root)
- [ ] Gateway keys entered in Admin → Payment gateway are your own (never reuse a leaked key)
- [ ] Admin → Email settings saved; "Send test email" received; `DCSS_MAIL_KEY` set if you want encrypted storage
- [ ] the one-time installer already shows "already installed" (an admin exists)
- [ ] `display_errors=Off`, `log_errors=On`; check the error log periodically

Staff permissions are configured by the original Admin in User Access Control after the staff access and staff permissions upgrades. New subadmins have no console grants until explicitly approved and assigned.
