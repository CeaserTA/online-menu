# Deployment Guide (Verpex VPS with cPanel + GitHub Actions CI/CD)

This guide deploys **Amahoro QR Menu** (Laravel 13 + Filament 5 + MariaDB) to `amahoro.dsmpride.com` on Verpex VPS with cPanel using **GitHub Actions CI/CD** (`.github/workflows/deploy.yml`).

Every push to `main` automatically:
1. Runs the full PHPUnit test suite (`php artisan test`).
2. Builds Tailwind/Vite assets (`npm ci && npm run build`) on GitHub's runner (no Node needed on cPanel).
3. Syncs application code + `public/build/` over SSH to `/home/<cpanel-user>/amahoro-qr-menu` while preserving `.env` and `storage/app/public/` (uploaded item photos).
4. Runs `composer install --no-dev`, `filament:assets`, `migrate --force`, `storage:link`, and `optimize` using `/opt/alt/php84/usr/bin/php`.

---

## 1. Confirmed server environment (`s1478`, user `wwwdsmpr`)

- **PHP**: 8.4 active via CloudLinux PHP Selector (`/opt/alt/php84/usr/bin/php`)
- **Required extensions**: `intl`, `gd`, `nd_pdo_mysql`, `mbstring`, `fileinfo`, `zip` (verified enabled)
- **Optional extension**: `imagick` (off by default — SVG QR download works without it; enable only if PNG QR download is also wanted)
- **Database**: MariaDB `10.6.28-MariaDB`
- **Node**: Not installed on server (handled automatically by GitHub Actions)
- **Composer**: Automatically installed to `~/bin/composer` by the deploy workflow if not already present

---

## 2. One-time cPanel setup

### A. Subdomain Document Root & HTTPS
1. In **cPanel -> Domains**, click **Manage** next to **`amahoro.dsmpride.com`**.
2. Set **New Document Root** (relative to `/home/wwwdsmpr/`) to:
   ```
   amahoro-qr-menu/public
   ```
   and click **Update**.
3. Enable **Force HTTPS Redirect** and confirm in **cPanel -> SSL/TLS Status** that AutoSSL covers `amahoro.dsmpride.com`.
4. Confirm in **cPanel -> PHP Selector -> Options** that `upload_max_filesize` is at least `2M` and `post_max_size` is at least `8M`.

### B. MariaDB database
In **cPanel -> Manage My Databases** (MySQL/MariaDB Databases):
1. Create a database (e.g. `wwwdsmpr_amahoro`).
2. Create a database user with a strong password.
3. Add the user to the database with **ALL PRIVILEGES**.

### C. Create `.env` on the server
In **cPanel -> Terminal**:

```bash
mkdir -p ~/amahoro-qr-menu
cd ~/amahoro-qr-menu
nano .env
```

Paste and fill in your real database credentials (never commit `.env` to Git):

```env
APP_NAME="Amahoro Restaurant"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://amahoro.dsmpride.com
MENU_PUBLIC_URL=https://amahoro.dsmpride.com/menu

APP_LOCALE=en
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wwwdsmpr_amahoro
DB_USERNAME=<your-db-user>
DB_PASSWORD=<your-db-password>

SESSION_DRIVER=database
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

RESTAURANT_PHONE=
```

Save in `nano` (`Ctrl+O`, `Enter`, `Ctrl+X`), then generate `APP_KEY` right away:

```bash
KEY=$(/opt/alt/php84/usr/bin/php -r "echo 'base64:'.base64_encode(random_bytes(32));")
sed -i "s|^APP_KEY=.*|APP_KEY=${KEY}|" ~/amahoro-qr-menu/.env
chmod 600 ~/amahoro-qr-menu/.env
```

### D. Create an SSH deploy key for GitHub Actions
In **cPanel -> Terminal**:

```bash
mkdir -p ~/.ssh && chmod 700 ~/.ssh
ssh-keygen -t ed25519 -C "github-actions-amahoro" -f ~/.ssh/github_deploy -N ""
cat ~/.ssh/github_deploy.pub >> ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys ~/.ssh/github_deploy
cat ~/.ssh/github_deploy
```

Copy the full private key output (including `-----BEGIN OPENSSH PRIVATE KEY-----` and `-----END OPENSSH PRIVATE KEY-----`) for Step 3 below. Do **not** paste it in chat or commit it to Git.

---

## 3. One-time GitHub Secrets setup

In `https://github.com/CeaserTA/online-menu` -> **Settings -> Secrets and variables -> Actions -> New repository secret**, add:

| Secret name | Value |
|---|---|
| `SSH_HOST` | Your Verpex server hostname or IP (e.g. `s1478.verpex.com` or your server IP from cPanel -> General Information) |
| `SSH_PORT` | Your server SSH port (check Verpex welcome email / cPanel; leave unset if standard `22`) |
| `SSH_USERNAME` | `wwwdsmpr` |
| `SSH_PRIVATE_KEY` | The full contents of `~/.ssh/github_deploy` from Step 2D |
| `APP_PATH` | *(Optional)* `/home/wwwdsmpr/amahoro-qr-menu` (this is already the default) |

---

## 4. Trigger first deployment & seed initial data

1. Open **GitHub -> Actions -> Test, Build & Deploy** and click **Run workflow** (on `main`).
2. Wait for both **Run tests and build assets** and **Deploy to cPanel VPS** to turn green.
3. Run the one-time initial seed and staff account creation in **cPanel -> Terminal**:

```bash
cd ~/amahoro-qr-menu
/opt/alt/php84/usr/bin/php artisan db:seed --force
/opt/alt/php84/usr/bin/php artisan staff:create
```

> **Safety rule:** Never run `migrate:fresh` or `migrate:reset` on a live database — it deletes all data. `MenuSeeder` is idempotent and skips automatically if menu data already exists.

From this point on, every `git push origin main` automatically tests, builds CSS, and deploys!

---

## 5. Post-deployment verification (over HTTPS on a real phone)

1. Open `https://amahoro.dsmpride.com/` on a phone — confirm it redirects to `/menu` over HTTPS with valid SSL.
2. Confirm all 5 categories and 30 items appear with formatted RWF prices (`3,500 RWF`), no horizontal overflow, and fast load.
3. Open `https://amahoro.dsmpride.com/admin` — confirm guests are redirected to `/admin/login`.
4. Sign in with the staff account created via `staff:create`, edit one item's price (and test a photo upload <= 2 MB), then refresh `/menu` on your phone to confirm the update appears immediately.
5. Open `/admin/menu-qr-code`, download the SVG, and scan the QR code with a real phone camera — confirm it opens `https://amahoro.dsmpride.com/menu`.

---

## 6. Switching from demo subdomain to final domain

When the final domain is ready:
1. Point the final domain's Document Root to `/home/wwwdsmpr/amahoro-qr-menu/public` with HTTPS enabled.
2. Update `APP_URL` and `MENU_PUBLIC_URL` in `/home/wwwdsmpr/amahoro-qr-menu/.env`.
3. Run in cPanel Terminal:
   ```bash
   cd ~/amahoro-qr-menu
   /opt/alt/php84/usr/bin/php artisan optimize:clear
   /opt/alt/php84/usr/bin/php artisan optimize
   ```
4. Sign in to `/admin/menu-qr-code`, download the newly generated QR code, and reprint all printed QR codes.

---

## 7. Backups

Back up both regularly (via cPanel **Backup** / **JetBackup** or a scheduled cron job):
1. **MariaDB database** (`mysqldump`).
2. **Uploaded item photos** in `/home/wwwdsmpr/amahoro-qr-menu/storage/app/public/`.
