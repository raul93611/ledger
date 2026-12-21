# Install app (Android home screen)

An "Install app" icon in the top bar that adds MyFinance to an Android phone's home screen, so it opens full-screen like a regular app.

**Status:** planned

## Where it fits

- **Nothing PWA-related exists yet.** There's no manifest, service worker or app icon. The only existing piece is `<meta name="theme-color" content="#09090B">` in `header.php` and `login.php`.
- **Top bar.** The button lives in `.app-topbar` in `header.php`, just before `.topbar-avatar`. It renders on every signed-in page and never on `login.php`.
- **Reuse.** Use the existing `.btn-icon` component (32×32, muted icon, hover tint) with a Bootstrap Icon (e.g. `bi-download` or `bi-phone`). Don't add inline colours (`tests/test_dark_ui.php` enforces this).
- **JS.** The install logic goes in `assets/js/app.js`, which `footer.php` loads on every page, as a small self-contained block that wires itself up on load. It must not throw on pages or browsers where the event never fires.
- **Linking.** Link the manifest from `header.php` and `login.php` through `asset_url()`, consistent with the other local assets. Both pages should declare it so Chrome sees the app wherever the user lands.
- **Phone detection.** Reuse the app's existing 768px breakpoint, where the sidebar becomes the bottom tab bar.
- **Paths.** The app is served from a subfolder (`/ledger/` locally and on the hosting), so manifest URLs must be relative: `start_url: "index.php"`, `scope: "./"`. Relative URLs in a manifest resolve against the manifest's own URL, so keep the manifest in the app root.
- **Login redirects.** `index.php` is protected by `auth.php`, which redirects to `login.php`, and a successful login sends you back to `index.php`. An installed app with an expired session therefore goes through login and then lands on the dashboard, with no extra work needed.
- **Hosting.** InfinityFree (HTTPS, files uploaded by hand) puts a JS bot check in front of files. That check works through a cookie, and Chrome fetches the manifest **without credentials** by default, so it may receive the challenge HTML instead of JSON and silently decide the app isn't installable. Put `crossorigin="use-credentials"` on the manifest `<link>`, and verify on the live site.

## User flow

1. On an Android phone in Chrome, the user opens MyFinance and signs in.
2. Chrome decides the site is installable and fires `beforeinstallprompt`. The page stores the event (calling `preventDefault()` so Chrome's own mini-infobar doesn't appear) and shows the install icon in the top bar, but only if the device is a phone.
3. The user taps the icon, and Chrome's native install dialog opens.
4. The outcome:
   - **Accept:** Chrome adds "MyFinance" to the home screen and fires `appinstalled`, and the icon disappears.
   - **Cancel:** the dialog closes and the icon stays. The used event can't be replayed, so the icon is shown again only when Chrome fires a new `beforeinstallprompt`; until then it hides.
5. From then on, the user opens MyFinance from the home screen. It launches full-screen (`display: standalone`, no browser bar) with a dark splash screen, on the dashboard, or on the login page if the session has expired.

## UI changes

**Top bar (`header.php`, all signed-in pages)**
- A new `.btn-icon` button before the avatar, with `aria-label="Install app"` and `title="Install app"`.
- It's hidden by default (`hidden` attribute) and only revealed by JS when all of these hold:
  - a `beforeinstallprompt` event is stored,
  - the device is a phone: `matchMedia('(max-width: 767.98px) and (pointer: coarse)')`,
  - the page isn't running standalone: `!matchMedia('(display-mode: standalone)').matches`.
- It never appears disabled or half-working: it's either fully usable or absent.

**`login.php`**
- Gets the manifest `<link>` only. No button.

**New static files (app root / `assets/`)**
- `manifest.json`
- An `assets/icons/` folder with the icon PNGs.

## Data model changes

None.

## Manifest and icons

`manifest.json`:
- `name: "MyFinance"`, `short_name: "MyFinance"`
- `start_url: "index.php"`, `scope: "./"`, `display: "standalone"`
- `background_color: "#09090B"`, `theme_color: "#09090B"`
- `icons`:
  - 192×192 PNG (`purpose: "any"`)
  - 512×512 PNG (`purpose: "any"`)
  - 512×512 PNG (`purpose: "maskable"`)

Icon artwork: the existing three-bar brand mark (the SVG in `.sb-brand .brand-mark` in `header.php`) in the accent colour on a `#09090B` background. In the maskable version the mark sits inside the central safe zone (about 80% of the canvas), so circle or squircle launcher masks don't cut off the bars. Generate the PNGs once at build time and commit them. No runtime image processing.

## External dependencies

None. No new libraries, APIs or credentials. No service worker: Chrome no longer requires one for installability, and leaving it out avoids stale cached `app.js` on the hosting.

## Acceptance criteria

1. In Chrome on an Android phone, on the live InfinityFree site, a signed-in page shows the install icon in the top bar once Chrome considers the app installable.
2. Tapping the icon opens Chrome's native install dialog.
3. Accepting puts "MyFinance" on the home screen with the three-bar icon, correctly masked by the launcher, and the icon disappears from the top bar.
4. Launching from the home screen opens full-screen, with no browser address bar and a dark splash screen, on the dashboard (or login if the session expired, then the dashboard after signing in).
5. Inside the installed app the icon never shows.
6. Cancelling the install dialog leaves the app usable, with no errors or broken button state.
7. In other cases the icon never shows: desktop Chrome, other browsers, or when Chrome hasn't offered install. No console errors appear in any of these.
8. The login page has no install button.
9. Chrome DevTools → Application → Manifest shows the manifest parsed with all icons and no installability errors, both locally and on the hosting. On the hosting, confirm the manifest request returns JSON, not the bot-check page.
10. `tests/test_dark_ui.php` and `node --test "tests/*.test.js"` still pass. If the phone/standalone check is a pure helper, unit-test it in `tests/`.

## Out of scope

- iPhone/Safari support, including "Add to Home Screen" instruction hints
- Offline use, service workers and caching
- An install button on desktop Chrome
- Promo banners, toasts or any repeated install prompting
- Push notifications or other app-only features
- App store packaging (Play Store / TWA)
- Fixing the missing `/favicon.ico`

## Decisions

- **Platform: Android Chrome only.** The user doesn't use iPhone, and Safari has no install API anyway.
- **No offline mode, so no service worker.** The goal is just an app-like launcher, and a service worker would risk caching stale JS on the hosting.
- **Placement: top bar icon (option A)**, chosen over a dismissible banner or both, because the single user already knows it's there and a banner would be noise.
- **Phone only (option A)**, chosen over showing it wherever Chrome offers install, to match the request and keep the desktop top bar clean.
- **Home-screen identity:** "MyFinance" label, the existing three-bar brand mark on `#09090B`, plus a maskable variant and a dark splash screen. Proposed and accepted.
- **Edge-case behaviour** (icon stays after cancel; hidden once installed and in standalone mode; absent when Chrome doesn't offer install; no button on the login page). Proposed and accepted.
- **Manifest file name: `manifest.json` rather than `.webmanifest`** (you-decide call). Shared hosting Apache may not know the `.webmanifest` MIME type, and `.json` is served correctly everywhere.
- **`crossorigin="use-credentials"` on the manifest link** (you-decide call). It lets the manifest request carry InfinityFree's bot-check cookie instead of receiving the challenge page.
- **Phone detection: `(max-width: 767.98px) and (pointer: coarse)`** (you-decide call). It reuses the app's existing mobile breakpoint, and user-agent sniffing is unreliable.
