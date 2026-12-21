# Dark UI Refresh

Give MyFinance a modern, dark-only Linear/Vercel-style look across every screen, and polish how existing information is laid out. No new data or features.

**Status:** planned

## Where it fits

- **Stack:** plain PHP pages, Bootstrap 5.3 + Bootstrap Icons via CDN, Chart.js 4.4, Manrope. No build step.
- **Shell:** `header.php` renders the sidebar (desktop), which becomes a bottom tab bar on mobile, plus a top bar with breadcrumb + avatar and the toast container. `footer.php` loads Bootstrap JS, Chart.js and `assets/js/app.js`.
- **Styles:** `assets/css/app.css` (~990 lines) already has a token layer in `:root` (colors, radius, shadows, transitions). Reuse and redefine it for dark, don't start over. `assets/css/login.css` styles `login.php` only.
- **Why it looks dated:** AdminLTE-style `info-box` (coloured square icon) and `small-box` (gradient link tile) components on the Dashboard, plus hardcoded inline colours (`style="background:#1cb35b"`, 15 on `index.php`, a few on other pages).
- **Screens:** `login.php`, `index.php` (Dashboard: expenses / loans / investments stat rows + `#monthly-chart`), `expenses.php` (table, filters, `#addExpenseModal`), `loans.php` (list, `#addLoanModal`), `loan-detail.php` (summary + payments), `investments.php` (per-investment cards, `chart-<key>` canvases, `#txModal`).
- **JS coupling:** pages render AJAX data into elements by ID and use helpers from `app.js` (`catBadge`, `currBadge`, `progressColor`, `CAT_COLORS`, `fmtMoney`, `showToast`). These helpers emit markup and colours, so they get restyled too, but their signatures and every element ID the JS targets stay the same.

## User flow

There is no new flow. The user uses the app exactly as today:
1. Signs in on the restyled dark login page.
2. Lands on the Dashboard. Stat values show skeleton shimmer while AJAX loads, then the numbers fill in.
3. Navigates via the slim dark sidebar (desktop) or the bottom tab bar (mobile) to Expenses, Loans, Loan detail or Investments.
4. Adds or edits records in the restyled modals. Feedback arrives as restyled toasts.

## UI changes

**Global / shell**
- Dark-only palette: near-black background, slightly raised surfaces, 1px low-contrast borders instead of drop shadows, one accent colour, and muted semantic colours (paid/pending/success/danger) tuned for dark.
- Set Bootstrap's `data-bs-theme="dark"` on `<html>` and override Bootstrap variables from the app tokens, so modals, forms, dropdowns and toasts inherit the theme.
- Sidebar: slim Linear style, with small icons, muted labels and a subtle active highlight. The bottom bar on mobile is restyled to match. Same items and order.
- Top bar: thinner, with the breadcrumb in muted text.
- Money values use Manrope with `font-variant-numeric: tabular-nums`.

**Components** (in `app.css`, used by every page)
- Stat card replaces `info-box` and `small-box`: label, large number, sub-line, and an optional small tinted icon.
- Section header: title, optional period text, and an optional right-aligned link action (replaces the "View All" gradient tiles).
- Tables: dark rows, subtle hover, compact padding, right-aligned money columns.
- Buttons, inputs, selects, modals, badges (category and currency), progress bars and toasts, all restyled.
- Skeleton shimmer for loading values. A consistent empty-state block (icon + one line + optional action).

**Per screen (layout polish)**
- **Login:** a centred minimal card on a dark background with a subtle gradient/glow.
- **Dashboard:** stat rows use the new stat card. The "View All" tiles become section-header links. Inline colours move to CSS classes or tokens. The monthly chart gets the dark styling.
- **Expenses / Loans / Loan detail / Investments:** tidier page headers (title + primary action), with tables, cards and modals in the new style. Content and order stay the same.

**Charts**
- One shared Chart.js defaults block in `app.js`: dark gridlines, muted axis text, the token palette for series, and a dark tooltip.

## Data model changes

None.

## External dependencies

None new. Bootstrap 5.3, Bootstrap Icons, Chart.js 4.4 and Google Fonts (Manrope) stay on the CDN.

## Acceptance criteria

- Every screen (Login, Dashboard, Expenses, Loans, Loan detail, Investments) renders in the dark theme with no light Bootstrap surfaces left (modals, dropdowns, form controls, toasts, table rows).
- No `info-box` / `small-box` markup remains, and no hardcoded inline colour styles remain in the page PHP files.
- All existing actions still work: login/logout, adding, updating and deleting expenses, adding loans and payments, deleting loans, and adding and deleting investment transactions. Totals, badges and progress bars update as before.
- Every element ID referenced by page JS or `app.js` still exists. There are no console errors on any page.
- Charts render with the dark defaults and stay readable (axis text and gridlines visible but subtle).
- Loading values show a skeleton, not "—". Empty lists show the empty-state block.
- Text and interactive elements meet WCAG AA contrast on the dark surfaces.
- Mobile (≤ 576px): the bottom bar works, tables scroll horizontally or stack, modals fit the screen, and nothing overflows horizontally.
- `api/`, the DB schema and `tests/` are unchanged, and `tests/test_investment_validation.php` still passes.

## Out of scope

- Light mode or a theme toggle
- New dashboard widgets, metrics or data
- Changing navigation structure or adding pages
- Removing Bootstrap or Chart.js, or introducing a build step
- Any API, database or validation changes

## Decisions

- Visual direction: dark and sleek (Linear/Vercel). Chosen over clean fintech and friendly consumer finance; the user felt the app looks like an "old age website" overall.
- Theme: dark only, no toggle. Keeps design and QA to one palette; a light mode can be specced later as its own feature.
- Layout depth: reskin + layout polish. Chosen over a pure reskin, so existing information can be rearranged, but nothing new is added.
- Navigation (you decide): keep the sidebar on desktop and the bottom bar on mobile, restyled slim. With only four sections, a rail or top nav gains nothing and moves things the user is used to.
- Login page (you decide): included. A dated login in front of a modern app would feel inconsistent.
- Bootstrap (you decide): keep 5.3 and use `data-bs-theme="dark"` with token overrides. Modals, toasts and the grid depend on it, so removing it is high risk for no visual gain.
- Charts (you decide): one shared dark Chart.js defaults block in `app.js`, so every chart is consistent without per-page config.
- Loading states (you decide): skeleton shimmer instead of "—". It reads as modern and removes the "broken" look while AJAX loads.
- Font (you decide): keep Manrope, with tabular figures for money, so the columns of numbers align.
