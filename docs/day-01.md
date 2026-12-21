# Day 1: the move to the new PC, the repo layout, and an audit

**Result:**

- **The site runs on the new PC** (LocalWP, Apache, PHP 8.2.29, MySQL 8.0.35, WordPress 7.1.5), imported from
  the old laptop's LocalWP export. Homepage, shop, product, cart, checkout and wp-admin all work.
- **The repo is now the whole site folder,** not just the theme. The theme's history is kept (commits from 1 May
  2026 onward). Git still ignores WordPress core, plugins, uploads, `wp-config.php` and LocalWP's Live Link helper.
- **`scripts/snapshot.php`** writes what lives in the database (plugins, pages, WooCommerce settings, gateways,
  shipping zones, products, menus) to `docs/site-state.md`, so it can be read from the repo.
- **An audit of the code and the database,** below. Several things the master doc listed as pending are done, and
  a few new bugs turned up.

---

## 1. Decisions

### The repo root is the LocalWP site folder

```
daamkoto/                      ← repo root (C:\Users\user\Local Sites\daamkoto)
├── .gitignore                 ← ignores everything except the lines it whitelists
├── README.md
├── docs/                      ← day docs, backlog, handoff, site-state.md
├── scripts/                   ← move-to-site-root.sh, snapshot.php
├── app/public/                ← the WordPress install (web root; only the theme is tracked)
│   └── wp-content/themes/astra-child/
├── conf/ logs/                ← LocalWP's, ignored
```

The alternatives were keeping the theme as the repo root (then `docs/` would sit inside the theme and be served
from the live site at `/wp-content/themes/astra-child/docs/…`) or a separate docs repo (two repos to keep in step).
With the site folder as the root, `docs/` and `scripts/` sit **outside the web root**: they never reach the server,
whatever the migration method. Site-specific code that must outlive a theme change can go in
`wp-content/mu-plugins/`, already whitelisted.

### Git is the source of truth for code

The master doc's habit of re-uploading PHP files to project knowledge is dropped: it had already drifted (the
project held only the master doc). Code lives in Git; the master doc and `docs/` hold decisions and state.

### The database is read through a snapshot, not committed

The repo is public. A database dump would publish the admin password hash and, after launch, customers' details.
`snapshot.php` writes only structure and settings: no passwords, emails, names or order details (orders are
counted, not listed). Re-run it after any change in wp-admin that matters:

```
wp eval-file ../../scripts/snapshot.php      # from LocalWP Site Shell (opens in app/public)
```

### Apache, not nginx, locally

The live host (ExonHost) runs LiteSpeed, which reads `.htaccess` like Apache. LiteSpeed Cache and Wordfence write
rules there; nginx would ignore them, so local and live would behave differently.

---

## 2. Move checklist (what was done)

1. Old laptop: committed and pushed the theme (`eb9dd81 OLD Content`); LocalWP → Export.
2. New PC: LocalWP → Import (Apache, PHP 8.2.29, MySQL 8.0.35).
3. A first `/wp-admin/` request returned an Apache 500 with nothing in either log; the next requests worked.
   Checked: `.htaccess` normal, no `.user.ini`, no `C:\Users\Lenovo\…` paths left in PHP or config files.
4. `scripts/move-to-site-root.sh`: clones the repo, `git mv`s the theme to its place, moves `.git` into the site
   folder. Result: the imported theme was identical to GitHub.
5. `.gitignore`: added LocalWP's `mu-plugins/local-by-flywheel-live-link-helper.php` (local only; must never
   reach the live server).
6. `scripts/snapshot.php` → `docs/site-state.md`. Committed and pushed.

Harmless log noise on the new PC: `php_imagick.dll` not found (LocalWP's PHP build; WordPress falls back to GD),
and old Rank Math `wp_rank_math_analytics_objects doesn't exist` errors (fix in Rank Math → Status & Tools →
Database Tools, later).

---

## 3. Audit: the master doc vs. what's actually there

### Already done (the master doc said pending)

| Item | Found |
|---|---|
| Global `pa_size` attribute (doc 7.6) | All 4 products use global `pa_size`, "used for variations", 5–6 variations each |
| WPForms ID on Contact (doc 5.7) | `page-contact-us.php` uses `[wpforms id="67"]` (Simple Contact Form) |
| Coming-soon mode | Off (`woocommerce_coming_soon: no`) |
| Policy pages | 4 published: Delivery (34), Return & Exchange (36), Privacy (38), Terms (41) |

### Bugs found

| # | Where | Problem | Effect |
|---|---|---|---|
| B1 | `front-page.php` | **Hardcoded footer again** (Bug 4 regression), no `get_footer()` | Homepage footer differs from every other page; all its Help/About links are `#` |
| B2 | `footer.php` | "Privacy policy" links to slug `privacy-policy`, which is the **draft** page 3; the real one is `privacy-policy-2` (38) | Visitors get a 404 |
| B3 | `functions.php` | `slider.js` version is `'4.0.' . time()` | A new URL on every page view: browsers and LiteSpeed never cache the JS on the live site |
| B4 | `functions.php` | `style.css` version is a fixed `'1.0.0'` | The opposite problem: after a CSS change, returning visitors keep the old file |
| B5 | `functions.php` + `slider.js` | `dkSwitchTab` defined twice | Works (one overwrites the other), but it's the Bug 1 pattern |
| B6 | Shipping | One zone "Bangladesh" with **two flat rates the customer picks from** (Inside Chittagong ৳70 / Outside ৳150) | A Dhaka customer can choose ৳70. **Decided:** ৳70 inside Chattogram **city**, ৳150 elsewhere, set from the address (Day 3) |
| B7 | Shipping | Free shipping method is **off** and has min ৳0 | The site promises free delivery on ৳999+ in 4 places; checkout never gives it. **Decided:** there is no such offer; remove the promise and the method (Day 2) |
| B8 | Checkout | Phone field is **optional** | COD orders without a phone number can't be delivered |
| B9 | Settings | Sells to **all countries** | Should be Bangladesh only |
| B10 | Settings | WooCommerce terms page not set | No "I agree to the terms" at checkout |

### Handover traps (the client would hit these)

- **About and Contact pages have content in wp-admin that the templates ignore.** If she edits "About Us" in the
  editor, nothing changes on the site. Same for all homepage text, the contact details, the trust bullets and the
  announcement bar: all hardcoded in PHP.
- **The mobile menu is hardcoded** in `functions.php` (Shop, Sale → `#`, Contact, About), and `footer.php`'s
  links are hardcoded too, though "Primary Menu" (also assigned to `mobile_menu`) and "Footer Menu" exist in
  Appearance → Menus. Editing the menus changes the desktop nav only.
- **"Sale" goes nowhere** (`#`) in the desktop menu, the mobile menu and the footer.

### Must change before launch

- **The homepage reviews are invented** (Riya Akter, Nusrat Jahan, Sumaiya Islam, each marked "✓ Verified").
  Fabricated reviews can't go on a live shop. Replace with real ones the client supplies (with permission) or
  real WooCommerce reviews, or remove the section.
- **Payment claims don't match reality.** "bKash, Nagad & Cash on Delivery" appears on the cart, product page and
  shipping tab; only COD is enabled and Nagad isn't planned. Each claim must match what's switched on at launch.
- **About page stats are invented** ("5,000+ customers", "64 districts"), and its photo is hotlinked from Unsplash.
- **Brand spelling:** `দাম কতো?` everywhere except the logo-bar fallback in `functions.php` (`দাম কত?`). Ask the
  client which is right.
- **Leftovers:** "Sample Page" (2) published, "Hello world!" post and its comment, drafts 3 and 10, the Cart page
  (7) has no title, commented-out header/nav blocks at the top of `front-page.php`.

<!-- ### Pending updates (not applied yet)

WooCommerce 11.1.2 → 11.3.1, LiteSpeed Cache → 7.9.4, Rank Math → 1.0.283, ShortPixel → 6.6.2, UpdraftPlus →
1.26.16, Wordfence → 9.2.0, WPForms Lite → 2.0.5.2, Astra → 4.14.3. Applied together on Day 2, after a LocalWP
backup, then the checkout is checked (block class names can change with WooCommerce). -->

---

## 4. Numbers

- Theme: 9 files, 11,150 lines; `style.css` 9,030 lines with 3,698 `!important`.
- Database: 4 products (all variable, 21 variations), 7 categories (4 empty), 14 pages, 1 admin user,
  4 abandoned checkout drafts, 0 real orders.
