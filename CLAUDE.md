# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Running the Application

This app runs inside a Docker LAMP stack. Start it from the parent directory:

```bash
cd /home/raul-thinkpad/Documents/docker-compose-lamp
docker compose up -d
```

- App: `http://localhost/ledger`
- phpMyAdmin: `http://localhost:8080`
- Login credentials: `admin` / `admin123` (set in `.env`)

To check PHP syntax on a file:
```bash
docker exec <webserver_container> php -l /var/www/html/ledger/file.php
```

Unit tests are plain PHP scripts in `tests/` (no framework, consistent with the no-Composer rule) — each asserts and exits non-zero on failure. Run one with:
```bash
docker exec <webserver_container> php /var/www/html/ledger/tests/test_investment_validation.php
docker exec <webserver_container> php /var/www/html/ledger/tests/test_dark_ui.php   # static UI checks: theme, IDs, contrast
docker exec <webserver_container> php /var/www/html/ledger/tests/test_install_app.php # manifest, icon PNGs, install button markup
node --test "tests/*.test.js"                                                        # app.js helpers, on the host
```

## Architecture Overview

**Plain PHP, no framework.** Each page is a standalone PHP file that handles its own logic.

### Request Flow

1. Protected pages include `auth.php` (session guard → redirects to `login.php` if not authenticated)
2. Pages include `header.php` (renders sidebar + opens main content div) and close with `footer.php`
3. The UI is SPA-like: pages load data via AJAX from `api/` endpoints and render it with vanilla JS
4. `footer.php` is not just a footer — it provides shared JS utilities used by all pages

### Authentication

- Single admin user defined in `.env` via `ADMIN_USER`/`ADMIN_PASS` constants (loaded in `config.php`)
- The `users` DB table exists but is not used for authentication — credentials come from config
- Session management: `$_SESSION['loggedin'] = true` set on login, checked by `auth.php`

### Database Access

- `config.php` provides a `getDB()` PDO singleton — always use this, never create new PDO instances
- All queries must use prepared statements
- Output must be escaped with `htmlspecialchars()` before rendering in HTML

### API Endpoints (`api/`)

Each API file handles multiple actions via `$_GET['action']` (GET) or `$_POST['action']` (POST). All return JSON. Authentication is checked at the top of each file (returns 401 JSON if unauthenticated).

- `api/expenses.php` — actions: `list`, `summary`, `dashboard`, `add`, `update`, `delete`
- `api/loans.php` — actions: `list`, `detail`, `dashboard`, `add`, `payment/add`, `delete`
- `api/investments.php` — actions: `list`, `transactions`, `chart_data`, `add`, `delete`

### Investment Data Model

Investments use two record types per investment name (`stocks`, `delfi_stellar`):
- `entry` — capital invested. May be **negative**, which records a withdrawal of capital (no separate "withdrawal" type). The "Add Capital" modal accepts negatives; `valuation` must stay > 0.
- `valuation` — total portfolio value at a point in time (capital + gains)

Revenue is computed as: latest valuation − sum of all entries. This is derived at query time, not stored. A negative entry lowers total capital; record the post-withdrawal valuation to keep gains correct.

Amount validation lives in `api/validation.php` (`validateInvestmentAmount`), a pure, side-effect-free helper used by `api/investments.php` and unit-tested directly.

### Static Assets

- `assets/css/app.css` — all app-wide styles (design tokens, layout, components). Linked in `header.php` and `login.php`.
- `assets/css/login.css` — login card layout only (loaded after app.css, uses its tokens and classes).
- `assets/js/app.js` — all shared JS utilities. Loaded in `footer.php` after Bootstrap JS.

Link local CSS/JS through `asset_url()` (`helpers.php`), which appends `?v=<mtime>`: the hosting caches static files, and a stale `app.js` against fresh PHP pages breaks every page.

### Install app (Android home screen)

- `manifest.css` (app root, so its relative `start_url`/`scope`/icon paths resolve under `/ledger/`) + `assets/icons/` PNGs. It is JSON; the `.css` name is deliberate: InfinityFree's bot check challenges `.json`/`.js`/`.webmanifest` but skips `.css`/`.png`/`.svg`, and Google's WebAPK server fetches without the cookie, so a `.json` manifest made Android installs fail silently. `.htaccess` sets its type to `application/manifest+json`. Don't rename it back. The PNGs are rendered from the committed `icon.svg` / `icon-maskable.svg` (`rsvg-convert -w N -h N`); regenerate them if the mark changes.
- Linked from `header.php` and `login.php` with `crossorigin="use-credentials"`, so the manifest request carries InfinityFree's bot-check cookie instead of getting the challenge page.
- `#install-btn` in the top bar starts `hidden`; the block at the end of `app.js` reveals it only on phones, outside standalone, after `beforeinstallprompt`. Elsewhere it leaves the event alone (no `preventDefault`), so desktop Chrome keeps its own install UI. No service worker on purpose: it would cache stale JS on the hosting.

`footer.php` closes the layout divs and loads Bootstrap JS, Chart.js, and `assets/js/app.js` in that order. Page-specific `<script>` blocks stay inline in each page file, after `include 'footer.php'`.

### Shared JS Utilities (assets/js/app.js)

Defines global JS helpers used across all pages:
- `apiGet(url)` / `apiPost(url, data)` — fetch wrappers with error handling
- `showToast(message, type)` — Bootstrap toast notifications (auto-dismiss 4s)
- `fmtMoney(v, decimals)` / `fmtDate(d)` — formatting
- `catBadge(cat)` / `currBadge(cur)` / `progressColor(pct)` — UI helpers
- `CAT_LABELS`, `CAT_COLORS` — expense category display maps (`CAT_COLORS` values are `cat-*` CSS classes)
- `skeletonRows(cols, n)` / `emptyState(icon, text, action)` / `emptyRow(cols, …)` — loading + empty states (PHP twin: `skeleton_rows()` in `header.php`)
- `CHART_COLORS` + shared dark `Chart.defaults` — colours read from the CSS tokens; pages only set series colours

### Dark UI (design system)

- Dark only: `<html data-bs-theme="dark">`; the `:root` tokens in `app.css` feed Bootstrap's `--bs-*` vars, so Bootstrap components and utilities (`text-success`, `bg-*`, `text-muted`) follow the palette. Don't redeclare utilities; change the token/`--bs-*-rgb` instead. `.text-primary` is the one override (accent is too dark for text).
- Text tokens must stay hex — `tests/test_dark_ui.php` checks WCAG AA contrast for each text token on each surface.
- Components: `.page-hdr`, `.section` / `.section-hdr`, `.stat-card` / `.stat-grid`, `.stat-strip`, `.table-wrap`, `.cat-badge` / `.curr-badge` / `.status-badge`, `.btn-icon`, `.seg-group`, `.sk`, `.empty-state`.
- Below 768px the sidebar becomes a bottom tab bar, modals become bottom sheets, and tables with `.table-stack` turn rows into grid cards (per-table `grid-template` + `td[data-col]` areas).
- `.table-wrap` must stay `position: relative`: the `visually-hidden` header labels are absolutely positioned and otherwise escape the scroll clip, widening the page on mobile.
- The `.app-content` fade-in uses `animation-fill-mode: backwards`. `both` keeps a stacking context after the animation, which traps the page's modals under Bootstrap's backdrop.
- No inline colour styles in page files (enforced by the test) — use token classes.

## Key Constraints

- **No Composer/autoloading** — all PHP is procedural, no classes, no namespaces
- **No CSRF protection** — forms POST directly without tokens
- **Expense categories are an ENUM** in the DB (`rent`, `electricity`, `water`, `internet`, `gas`, `food`, `medical_insurance`, `extra`) — adding a new category requires a schema migration
- **Investment names are an ENUM** in the DB (`stocks`, `delfi_stellar`) — same applies

## Feature Inventory

Specs live in `features/`.

- Dark UI refresh — built
- Install app (Android home screen) — built
