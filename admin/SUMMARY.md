# DCSS UI v2 — state

**Goal:** Replace the inherited UI with one design system (Astryx neutral tokens) across the marketing site, both auth surfaces and both dashboards, without changing PHP behaviour.

## Done this pass
- `assets/css/dcss.css` — foundation from the earlier pass + a **completion block** appended at the end for markup that already shipped but had no styles:
  - `.site-nav .inner` (the nav's flex row was on the wrong element, so links stacked)
  - `.auth-visual .bg` / `.shade` / `.foot` (auth left panel had copy over a bare black field)
  - `.alt`, `.hero .cta`, `.page-head .lead`, `.tile` `/ .tile-grid` `/ .tick` / `.price`, `.step.is-active`, `.promo`
  - `.field .field-icon input` padding fix (lost the specificity fight against `.field input`'s `padding:9px 12px`)
- `admin/header_admin.php`, `customer/header.php` — load `../assets/js/dcss.js` with `defer`. It was never loaded, which is why every Lucide `<i data-lucide>` rendered as nothing and DataTables kept its stock chrome.
- `customer/home.php` — promo banner: `class="card promo"`, intrinsic `1200×280` instead of `height:170px;object-fit:cover` (was cropping the headline and phone number).
- `index.php` — hero `<em>` → `<span class="accent">` so the highlight rule styles it.
- `login.php` — dropped a hardcoded `→` from the admin link.

## Verification
- `php -l` clean on every touched PHP file.
- Screenshots: `_audit2/` before, `_audit3/` after (`login`, `home`, `tiles`).
- No mojibake in any PHP/CSS/JS file (UTF-8 scan for `Ã`, `Â`, `â€`).

## Done — second pass
- `customer/booking_type.php` — service thumbnails all 404'd. The stored path is `../images/x.jpg`; `substr($image, 3)` stripped it to `images/x.jpg`, which resolves to `/customer/images/`. Now uses the raw value, matching every other customer page.
- `customer/header.php` — same `substr` bug on the favicon.
- `admin/dashboard_admin.php` — recent-bookings row had three buttons, two always `disabled`. Replaced with a single primary for the next workflow step.
- `assets/css/dcss.css`:
  - `.tile .tick` — was a white circle with a hairline border, invisible over photos. Now white fill + dark ring + shadow.
  - `.quote-band .btn-brand` — the purple brand button had no contrast on the dark band; inverted to white.
  - DataTables pagination — DataTables sets `color:inherit !important`, so my rules never applied. Matched with `!important`.
- Both headers + `index.php` — SRI (`integrity` + `crossorigin`) on all CDN tags; SweetAlert2 and flatpickr pinned to exact versions; DataTables CSS moved *before* `dcss.css` so the design system wins.
- `assets/img/hero-dashboard.png` — cropped the baked-in white margin (`2560×1472` → `2220×1455`); `index.php` dims updated.

## Verification
- `php -l` clean on every touched PHP file.
- `_audit3/film.mjs` full sweep, 13 pages: all 200, horizontal overflow 0, unrendered icons 0, DataTables themed, console errors 0.
- CDN load check with SRI active: jQuery/lucide/DataTables/SweetAlert2/flatpickr/leaflet all load, zero digest failures.

## Next
- `dcss_brand()` maps `customize.colour = 'deep-purple'` to `#5b21b6`, so every `.btn-brand` primary is purple. Decide: keep it as the tenant accent, or add a `deep-purple` → charcoal case for a fully neutral system.
- Housekeeping: append `AI-Brain/Sessions/2026-11-17.md`, update `index.md`/`Home.md`; remove `_audit2/`, `_audit3/`.
