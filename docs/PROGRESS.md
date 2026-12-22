# Progress Log

## Phase 0: Check the environment — Local Ready (Server Check Still Pending Before Deployment)

Date: 2026-12-22

### Local environment (Windows)

| Tool / Requirement | Status | Details |
|---|---|---|
| PHP (8.3+ required) | OK | PHP 8.5.12 (`C:\xampp\php\php.exe` on PATH; `C:\Users\SONY\php85\php.exe` used by Composer; both load `C:\Users\SONY\php85\php.ini`) |
| PHP extensions (`intl`, `gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip`) | OK | Enabled `extension=intl` in `C:\Users\SONY\php85\php.ini` and verified all required extensions are loaded |
| PHP extension: `imagick` (optional, for PNG QR) | Not installed | Optional; SVG QR download works without it |
| Composer | OK | 2.8.11 (`C:\ProgramData\ComposerSetup\bin\composer.bat`, running on PHP 8.5.12) |
| MariaDB (`mariadb` connection) | Note | `MySQL84` (MySQL Community Server 8.4.6) runs on port 3306 (password-protected); XAMPP has MariaDB 10.4.32 (not running). `.env.example` and `config/database.php` default to `mariadb`; local `.env` temporarily uses `sqlite` until local MariaDB/MySQL credentials are configured. |
| Node / npm | OK | Node `v24.14.0`, npm `11.9.0` |
| Git | OK | `2.50.1.windows.1` |
| Terminal / SSH client | OK | Windows PowerShell 5.1; OpenSSH `7.7p1` available |

### Server environment (Verpex VPS with cPanel — `s1478`, user `wwwdsmpr`)

| Tool / Requirement | Status | Details |
|---|---|---|
| Demo subdomain | Confirmed | `amahoro.dsmpride.com` (document root to be set to `/home/wwwdsmpr/amahoro-qr-menu/public`) |
| PHP (8.3+ required) | OK | PHP 8.4 active in CloudLinux PHP Selector (`alt-php84`: `/opt/alt/php84/usr/bin/php`; `8.3` and `8.5` also available) |
| PHP extensions (`intl`, `gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip`) | OK | Verified enabled in PHP Selector (`nd_pdo_mysql` provides PDO MySQL/MariaDB) |
| PHP extension: `imagick` (optional) | Off (optional) | SVG QR download works without it |
| MariaDB | OK | MariaDB `10.6.28-MariaDB` |
| Composer | Local install needed | Not on global PATH; install `composer.phar` to `~/bin/composer` |
| Node / npm | Not installed | Expected — upload locally built `public/build/` |
| Terminal access | OK | cPanel Terminal verified |

---

## Phase 1: Project setup — Done

Date: 2026-12-22

### What changed
- Scaffolded a fresh **Laravel 13.48.0** application (`laravel/laravel`, no starter kit, no Fortify/Jetstream) in `amahoro-qr-menu/`.
- Initialized Git repository (`.env`, `database/database.sqlite`, `vendor/`, and published Filament assets are ignored by `.gitignore`).
- Configured `.env.example` and `config/database.php` default connection to `mariadb`, and added `MENU_PUBLIC_URL="${APP_URL}/menu"` to `.env.example`.
- Installed **Filament `v5.12.7`** (`filament/filament:^5.0`) and **`simplesoftwareio/simple-qrcode` `4.2.0`** (`^4.2`, with `bacon/bacon-qr-code 2.0.8`) together with zero Composer conflicts.
- Installed the Filament admin panel at `/admin` (`app/Providers/Filament/AdminPanelProvider.php`, registered in `bootstrap/providers.php`).
- Added `tests/Feature/SetupTest.php` covering `/admin` guest redirect, `/admin/login` rendering, `simple-qrcode` SVG generation, and `mariadb` connection config.

### How it was tested
- `php artisan test`: **6 passed (9 assertions)**.
- Verified live HTTP responses via `php artisan serve`: `GET /` returned `200`, `GET /admin/login` returned `200` with Filament sign-in form.
- Verified `git status` does not expose `.env` or `database/database.sqlite`.

---

## Phase 2: Data — Done

Date: 2026-12-22

### What changed
- Added migrations:
  - `database/migrations/2026_12_22_000001_create_categories_table.php` (`id`, unique `name`, `sort_order`, timestamps)
  - `database/migrations/2026_12_22_000002_create_menu_items_table.php` (`id`, `category_id` with `restrictOnDelete`, `name`, unsigned integer `price`, nullable `image_path`, `sort_order`, timestamps)
  - `database/migrations/2026_12_22_000003_add_is_staff_to_users_table.php` (`is_staff` boolean default `false`)
- Added models and relationships:
  - `app/Models/Category.php` (`menuItems()` relation, `ordered()` scope, deletion guard preventing deletion while items exist)
  - `app/Models/MenuItem.php` (`category()` relation, `ordered()` scope, `formatted_price` accessor returning e.g. `"3,500 RWF"`)
  - Updated `app/Models/User.php` to implement `FilamentUser` with `canAccessPanel()` restricted to `is_staff === true`.
- Added factories: `CategoryFactory`, `MenuItemFactory`, and updated `UserFactory` (`is_staff` default `false` + `staff()` state).
- Added `config/restaurant.php` (name, tagline, location, empty phone until confirmed, hours, currency, and `menu_public_url` read from `MENU_PUBLIC_URL`).
- Added `database/seeders/MenuSeeder.php` (wired into `DatabaseSeeder.php`) seeding the exact 5 categories and 30 items from `docs/MENU_DATA.md`, guarded so re-running never duplicates rows or overwrites staff edits.
- Added `php artisan staff:create` (`app/Console/Commands/CreateStaffUser.php`) with interactive hidden password prompt + confirmation and validation (no hardcoded passwords).
- Added `tests/Feature/MenuDataTest.php` and `tests/Feature/CreateStaffUserCommandTest.php`.

### How it was tested
- `php artisan migrate:fresh --seed` followed by a second `php artisan db:seed`: confirmed 5 categories and 30 menu items, and confirmed the second run skipped without duplicating or overwriting data.
- `php artisan test`: **16 passed (59 assertions)**.

---

## Phase 3: Admin panel — Done

Date: 2026-12-22

### What changed
- Added Filament 5 `CategoryResource` (`app/Filament/Resources/Categories/`):
  - Form (`CategoryForm.php`): unique `name`, integer `sort_order` (auto-defaults to next order).
  - Table (`CategoriesTable.php`): sorted and drag-and-drop reorderable by `sort_order`, shows item counts, edit and delete actions.
  - Deletion guard in `CategoriesTable` (`DeleteAction` + `DeleteBulkAction`) and `EditCategory` (`DeleteAction`) shows a danger notification and cancels deletion if a category still has menu items (backed by model hook and DB FK).
- Added Filament 5 `MenuItemResource` (`app/Filament/Resources/MenuItems/`):
  - Form (`MenuItemForm.php`): ordered category selector, `name`, validated integer `price` (min 0, RWF suffix), integer `sort_order`, and `image_path` `FileUpload` on `public` disk (`menu-items/`, JPG/PNG/WebP, max 2 MB).
  - Table (`MenuItemsTable.php`): sorted and drag-and-drop reorderable by `sort_order`, photo thumbnail, category column & filter, formatted `"3,500 RWF"` price column, edit and delete actions.
- Added photo cleanup lifecycle hooks on `app/Models/MenuItem.php` so replaced or deleted photos are automatically removed from the `public` disk.
- Configured `app/Providers/Filament/AdminPanelProvider.php` with restaurant brand name and removed the default `FilamentInfoWidget`.
- Linked `public/storage` to `storage/app/public` (`php artisan storage:link`).
- Added `tests/Feature/AdminPanelTest.php`.

### How it was tested
- `php artisan test`: **23 passed (133 assertions)**, including guest blocking, non-staff 403 restriction, staff access, category CRUD/reorder/non-empty deletion guard, menu item CRUD/reorder/price validation/RWF formatting, and photo upload validation + disk cleanup on replace/delete.

---

## Phase 4: Public menu — Done

Date: 2026-12-22

### What changed
- Reviewed approved Stitch mockup in `docs/mockups/amahoro_restaurant_menu.html`.
- Added `app/Http/Controllers/MenuController.php` eager-loading ordered non-empty categories and ordered menu items (2 queries, no stale cache so admin edits appear immediately on next load).
- Updated `routes/web.php`: `GET /` redirects to `/menu`, `GET /menu` renders the public menu (`menu.index`).
- Configured Tailwind CSS v4 design tokens matching the mockup (`#FBF6EA` cream ground, `#1F3D2B` forest green, `#7A1F1F` deep maroon, `#A8492C` terracotta, `#B8945A` warm gold, Libre Baskerville + Lato) in `resources/css/app.css`.
- Built `resources/views/menu/index.blade.php` matching the mockup:
  - Geometric Imigongo-inspired top band, restaurant header, sticky scrollable category pill nav with active-state scroll-spy, section headings with terracotta diamond accent, circular gold-bordered item thumbnails (`loading="lazy"` + inline SVG cloche placeholder when no photo is uploaded), formatted `"3,500 RWF"` prices, and footer showing location, hours, and conditional phone (hidden while empty).
  - Ships CSS only (`10.41 kB` gzipped) with no heavy JS bundle for fast mobile loading.
- Installed npm dependencies (`npm install`) and built Vite production assets (`npm run build`).
- Added `tests/Feature/PublicMenuTest.php` and updated `tests/Feature/ExampleTest.php`.

### How it was tested
- `php artisan test`: **29 passed (166 assertions)**, including `/` redirect, ordered seeded rendering, lazy-loaded photos + placeholders, admin price edit appearing immediately on `/menu`, empty category filtering, and conditional phone rendering.
- Headless Chrome mobile viewport verification via CDP (`Emulation.setDeviceMetricsOverride`) at **360×800**, **390×844**, and **1280×900**: confirmed `overflow: false` (`scrollWidth <= innerWidth`), 5 categories / 30 items rendered, and visually inspected rendered screenshots against the mockup.

---

## Phase 5: QR code — Implemented (Pending Real-Phone Scan Check)

Date: 2026-12-22

### What changed
- Added `app/Services/MenuQrCodeService.php` reading `config('restaurant.menu_public_url')` (from `MENU_PUBLIC_URL`), generating high error-correction (`H`) QR codes with quiet-zone margin (`2`) in SVG, and conditionally in PNG only when `extension_loaded('imagick')` is true.
- Added Filament admin page `app/Filament/Pages/MenuQrCode.php` (`/admin/menu-qr-code`, nav item **QR Code**) with:
  - Header action **Download SVG** (`amahoro-restaurant-menu-qr.svg`, 1000px print-ready vector).
  - Conditional header action **Download PNG** (`amahoro-restaurant-menu-qr.png`, 1000px) visible only when the server has `imagick`.
- Added Blade view `resources/views/filament/pages/menu-qr-code.blade.php` rendering the QR code on a high-contrast white card alongside the encoded `MENU_PUBLIC_URL` link and printing guidance.
- Added `tests/Feature/MenuQrCodePageTest.php`.

### How it was tested
- `php artisan test`: **36 passed (192 assertions)**, verifying guest redirect, non-staff 403 block, staff page render with SVG + `MENU_PUBLIC_URL`, SVG file download, conditional PNG action visibility & download (with and without `imagick`), and dynamic URL encoding.
- Manual check remaining for user: scan the QR code on `/admin/menu-qr-code` with a real phone and confirm it opens `MENU_PUBLIC_URL`.

---

## Phase 6: Quality check — Done

Date: 2026-12-22

### What changed
- **Upload limits hardened**: Published `config/livewire.php` and restricted `temporary_file_upload.rules` to `['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048']` (and `preview_mimes` to `jpg`, `jpeg`, `png`, `webp`) so invalid/oversized uploads are rejected at the Livewire temporary upload gate before touching Filament forms. Verified local PHP limits (`upload_max_filesize=2M`, `post_max_size=8M`).
- **Custom error pages**: Added self-contained, mobile-friendly branded error views (`resources/views/errors/layout.blade.php`, `403`, `404`, `419`, `429`, `500`, `503`) matching the Amahoro palette with a "View Menu" link (omitted on `503`).
- **Login rate limiting verified**: Confirmed Filament 5's `Login` page enforces 5 attempts/minute via `WithRateLimiting` + `Timebox` and added an automated test proving the 6th attempt is blocked.
- **Mobile performance verified**: Confirmed `/menu` executes at most 2 SQL queries (zero N+1), loads CSS only (`10.41 kB` gzipped, no `app.js` bundle), lazy-loads photos with explicit dimensions, and sends no stale cache headers.
- **Code style & logs**: Ran Laravel Pint (`bootstrap/providers.php` formatted; `pint --test` passed). Verified `storage/logs/` has zero error logs.
- **Tests**: Added `tests/Feature/QualityCheckTest.php` and updated `tests/Feature/AdminPanelTest.php` to verify early Livewire upload rejection.
- **Optional PDF photo cropping**: Inspected `docs/reference/Amahoro_Restaurant_Menu.pdf` (2 pages, small circular thumbnails for all 30 items); held back pending user approval.

### How it was tested
- `php vendor/bin/pint --test`: **passed**.
- `php artisan test`: **42 passed (242 assertions)**.

---

## Phase 7: Demo deployment — Live on HTTPS (Pending Phone QR Scan & Edit Check)

Date: 2026-12-22

### What changed
- Confirmed Verpex cPanel server environment (`amahoro.dsmpride.com`, PHP 8.4 `/opt/alt/php84/usr/bin/php`, required extensions enabled, MariaDB 10.6.28, no Node).
- Added GitHub Actions CI/CD workflow (`.github/workflows/deploy.yml`): runs PHPUnit tests, builds Tailwind/Vite assets (`public/build/`) and production `vendor/` on GitHub's runner, syncs to `/home/wwwdsmpr/amahoro-qr-menu` over SSH (preserving `.env` and `storage/`), and runs `filament:assets`, `migrate --force`, `storage:link`, and `optimize`.
- Deployed live to `https://amahoro.dsmpride.com` (Document Root `amahoro-qr-menu/public`), seeded 5 categories / 30 items, and created live staff account.
- Cleaned up `/admin/menu-qr-code` page copy to show only plain-English staff instructions (removed `MENU_PUBLIC_URL` and `imagick` developer notes).
- Updated `docs/DEPLOYMENT.md` for GitHub Actions CI/CD deployment and cPanel relative document root.
