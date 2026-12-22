# Implementation plan

Stop for approval after each phase.

## Phase 0: Check the environment
- Confirm local and server PHP versions, extensions, Composer, MariaDB, Node and terminal access.
- Report blockers before writing code.

Done when: versions are recorded in PROGRESS.md and the server can run the stack.

## Phase 1: Project setup
- New Laravel app (no starter kit), Git, .env.example, MariaDB connection.
- Install Filament and simple-qrcode, and confirm both install together.

Done when: the app and /admin login load locally and tests run.

## Phase 2: Data
- Migrations, models, relationships, factories.
- config/restaurant.php.
- Seeder for MENU_DATA.md that is safe to run twice and never overwrites staff edits.
- Command or seeder for the first staff account, with no hardcoded password.

Done when: a fresh database holds 5 categories and 30 items.

## Phase 3: Admin panel
- Filament resources for categories and items: add, edit, delete, reorder, photo upload, price validation.
- Panel access limited to authorised staff.

Done when: tests show guests are blocked and staff can add, edit and delete.

## Phase 4: Public menu
- Before starting, check docs/mockups/. If there is no approved mockup, ask and wait.
- Build /menu in Blade and Tailwind to match the mockup.

Done when: it matches at 360px and 390px widths, works on desktop, and an admin edit appears after refresh.

## Phase 5: QR code
- Admin page showing the code and the download button(s).

Done when: a real phone scans the code and opens MENU_PUBLIC_URL.

## Phase 6: Quality check
- Full test run, upload limits, login rate limiting, error pages, mobile performance.
- Optional: crop item photos from the menu PDF, only if I approve their quality.

Done when: all tests pass and there are no known errors.

## Phase 7: Demo deployment
- Write docs/DEPLOYMENT.md, then deploy to the subdomain following ARCHITECTURE.md.
- Set MENU_PUBLIC_URL to the live /menu address and create a staff account.
- Ask before any command that deletes or resets server data.

Done when: over HTTPS, login, edit, public menu and QR scan all work on a phone.

## Phase 8: Handover
- One-page staff guide: log in, change a price, add an item, download the QR code.
