# Deployment Guide (Verpex VPS with cPanel)

This guide deploys **Amahoro QR Menu** (Laravel 13 + Filament 5 + MariaDB) to a subdomain on Verpex VPS with cPanel.

---

## 1. Pre-deployment server check

Open **cPanel -> Terminal** (or connect via SSH) and verify the server meets the stack requirements:

```bash
php -v
php -m | grep -iE '^(intl|gd|pdo_mysql|mbstring|fileinfo|zip|imagick|bcmath|ctype|curl|dom|openssl|pdo|tokenizer|xml)$'
which composer && composer --version
(mariadb --version || mysql --version) 2>&1
(node -v && npm -v) 2>&1 || echo "Node not installed"
```

Required before proceeding:
- **PHP 8.3 or newer** (check BOTH CLI `php -v` and **cPanel -> MultiPHP Manager** for the subdomain). If CLI defaults to an older PHP, use the cPanel binary path (for example `/opt/cpanel/ea-php83/root/usr/bin/php` or `/opt/cpanel/ea-php84/root/usr/bin/php`).
- **Required PHP extensions**: `intl`, `gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip` (plus standard Laravel extensions).
- **Optional extension**: `imagick` (only needed if you want PNG QR code downloads in addition to SVG).
- **Upload limits** (**cPanel -> MultiPHP INI Editor**): `upload_max_filesize >= 2M`, `post_max_size >= 8M`.

---

## 2. Create subdomain and HTTPS

1. In **cPanel -> Domains**, create the demo subdomain (for example `amahoro.<company-domain>`).
2. Set its **Document Root** to the application's `public` folder:
   - Example: `/home/<cpanel-user>/amahoro-qr-menu/public`
   - Do **not** place `.env`, `app/`, or `vendor/` inside `public_html`.
3. In **cPanel -> MultiPHP Manager**, assign **PHP 8.3+** to the subdomain.
4. In **cPanel -> SSL/TLS Status**, run **AutoSSL** so the subdomain is served over **HTTPS** (and enable **Force HTTPS Redirect** in **Domains**).

---

## 3. Create MariaDB database

In **cPanel -> Manage My Databases** (MySQL/MariaDB Databases):
1. Create a new database (e.g. `<cpanel-user>_amahoro_menu`).
2. Create a dedicated database user with a strong password.
3. Add the user to the database with **ALL PRIVILEGES**.

---

## 4. Clone the repository on the server

In **cPanel -> Terminal**:

```bash
cd ~
git clone https://github.com/CeaserTA/online-menu.git amahoro-qr-menu
cd ~/amahoro-qr-menu
```

---

## 5. Configure `.env`

Copy `.env.example` to `.env` and edit it on the server (never commit `.env` to Git):

```bash
cp .env.example .env
nano .env
```

Set the production values:

```env
APP_NAME="Amahoro Restaurant"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://amahoro.<company-domain>
MENU_PUBLIC_URL=https://amahoro.<company-domain>/menu

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<cpanel-user>_amahoro_menu
DB_USERNAME=<cpanel-user>_dbuser
DB_PASSWORD=<strong-password>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Optional overrides (only set once confirmed with the client):
- `RESTAURANT_PHONE=` (leave empty until confirmed)
- `RESTAURANT_HOURS="11:00 AM – 10:00 PM"`

---

## 6. Install dependencies and build assets

### PHP dependencies & Filament assets

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
php artisan filament:assets
```

### Frontend CSS (`public/build`)

- **If Node is installed on the server**:
  ```bash
  npm ci
  npm run build
  ```
- **If the server has no Node**:
  1. Run `npm run build` on your local machine.
  2. Upload the generated local `public/build/` directory into `~/amahoro-qr-menu/public/build/` via cPanel File Manager or SFTP.

---

## 7. Run migrations, seed initial menu, link storage, and create staff account

> **Safety rule:** Never run `migrate:fresh` or `migrate:reset` on a live database — it deletes all data.

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan staff:create
php artisan optimize
```

Notes:
- `MenuSeeder` is idempotent: on a fresh database it seeds all 5 categories and 30 items from `docs/MENU_DATA.md`, and skips cleanly if menu data already exists.
- `php artisan staff:create` prompts interactively for staff name, email, and hidden password (no hardcoded password).
- Verify writable permissions on `storage/` and `bootstrap/cache/` (`chmod -R 775 storage bootstrap/cache` if needed).

---

## 8. Post-deployment verification (over HTTPS on a real phone)

1. Open `https://amahoro.<company-domain>/` on a phone — confirm it redirects to `/menu` over HTTPS with valid SSL.
2. Confirm all 5 categories and 30 items appear with formatted RWF prices (`3,500 RWF`), no horizontal overflow, and fast load.
3. Open `https://amahoro.<company-domain>/admin` — confirm guests are redirected to `/admin/login`.
4. Sign in with the staff account created via `php artisan staff:create`.
5. Edit one item's price (and test uploading a photo <= 2 MB), save, then refresh `/menu` on the phone — confirm the updated price and photo appear immediately.
6. Revert the test edit if needed.
7. Open `/admin/menu-qr-code`, download the SVG, and scan the QR code with a real phone camera — confirm it opens `https://amahoro.<company-domain>/menu`.

---

## 9. Updating an existing deployment

```bash
cd ~/amahoro-qr-menu
git pull origin main
composer install --no-dev --optimize-autoloader --no-interaction
php artisan filament:assets
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

(If CSS/views changed and the server has no Node, rebuild `public/build/` locally and upload it.)

---

## 10. Switching from demo subdomain to final domain

When the final domain is ready:
1. Point the final domain's document root to `~/amahoro-qr-menu/public` with HTTPS enabled.
2. Update `APP_URL` and `MENU_PUBLIC_URL` in `.env` to the final HTTPS URLs.
3. Run:
   ```bash
   php artisan optimize:clear
   php artisan optimize
   ```
4. Sign in to `/admin/menu-qr-code`, download the newly generated SVG (and PNG if available), and reprint all printed QR codes.

---

## 11. Backups

Back up both regularly (via cPanel **Backup** / **JetBackup** or a scheduled cron job):
1. **MariaDB database** (`mysqldump`).
2. **Uploaded item photos** in `~/amahoro-qr-menu/storage/app/public/`.
