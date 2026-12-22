# Architecture

## Stack
- Laravel 13 (PHP 8.3 or newer)
- Filament 5 admin panel at /admin
- Blade and Tailwind CSS for the public menu
- MariaDB (Laravel `mariadb` connection)
- simplesoftwareio/simple-qrcode ^4.2
- Tests: Pest or PHPUnit (Laravel default)

No React and no separate API.

Note: simple-qrcode gets no further releases. If it cannot be installed, stop and ask before choosing a replacement.

## Data
- users: Laravel default. Accounts are created by seeder or artisan command; no public registration.
- categories: id, name, sort_order, timestamps
- menu_items: id, category_id, name, price (unsigned integer, RWF), image_path (nullable), sort_order, timestamps

A category that still has items cannot be deleted.

## Routes
- GET /menu : public menu
- GET / : redirects to /menu
- /admin : Filament, login required

## Rules
- Prices show as "3,500 RWF".
- Restaurant name, tagline, location, phone and hours live in config/restaurant.php. Leave phone empty until confirmed.
- Item photos: JPG, PNG or WebP, maximum 2 MB, stored on the public disk, lazy-loaded, with a placeholder when missing. Replaced or deleted photos are removed from disk.
- The public page must work well on small phones and slow mobile data.
- Saved changes appear on the next page load. If caching is added, clear it on every save.
- User.canAccessPanel() must allow only authorised staff, or production login will fail or be too open.

## QR code
- Encodes MENU_PUBLIC_URL from .env (read through config).
- Shown on an admin page with an SVG download. Offer PNG only if the server has the imagick extension.
- The demo code uses our company subdomain. When the final domain is known, the code must be regenerated and reprinted.

## Hosting (Verpex VPS with cPanel)
- A subdomain, for example amahoro.<company-domain>, with its document root set to the app's public/ folder.
- HTTPS enabled. APP_ENV=production, APP_DEBUG=false.
- Check before deploying: PHP version, extensions (intl, gd, pdo_mysql, mbstring, fileinfo, zip), Composer and terminal access.
- If the server has no Node, build assets locally and upload public/build.
- Run php artisan storage:link.
- Back up the database and uploaded photos.
