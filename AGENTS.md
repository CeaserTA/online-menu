# Amahoro QR Menu: instructions for the AI agent

A web app where authorised staff add and edit a restaurant menu, and customers view it by scanning a QR code.

## Read first, in this order
1. docs/PROJECT_BRIEF.md (what we are building and what we are not)
2. docs/ARCHITECTURE.md (stack, data, routes, hosting)
3. docs/MENU_DATA.md (content to seed)
4. docs/IMPLEMENTATION_PLAN.md (the phases to follow)

## Rules
- Work one phase at a time, in order. When a phase meets its "Done when" list, report what changed and how it was tested, then stop for approval.
- Build only what the brief lists. No ordering, cart, payments, reservations or customer accounts. Ask before adding any feature.
- Do not change the stack or add a package without asking.
- Do not install Laravel starter kits, Fortify or Jetstream. They require a version of bacon-qr-code that conflicts with simple-qrcode.
- If Composer reports a conflict, stop and report it. Never use --ignore-platform-reqs.
- Never commit .env, passwords or server credentials.
- Write tests for each feature and run them before reporting.
- Keep a short log in docs/PROGRESS.md.
- If a document is unclear or two documents disagree, ask.
