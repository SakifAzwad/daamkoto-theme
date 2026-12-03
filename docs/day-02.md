# Day 2: fixes from the Day 1 audit

**Result:** every code bug from Day 1 (B1–B5) and the settings bugs B7–B10 are fixed, the ৳999+ free-delivery
promise is gone, and the leftovers are deleted. Shipping (B6) moves to the Cart + Checkout Day. Plugin updates
are still to run (see the end).

## Code

| File | Change |
|---|---|
| `front-page.php` | Hardcoded footer → `get_footer()` (Bug 4, third time). Commented-out header/nav blocks removed. |
| `footer.php` | "Privacy policy" → `get_privacy_policy_url()` (WordPress's Privacy setting), not a slug that could hit a draft. |
| `functions.php` | `style.css` and `slider.js` versioned by `filemtime()`: cached normally, refreshed the moment they change (was a fixed `1.0.0` and `time()` on every request). Inline `dkSwitchTab` and an empty `wp_footer` hook removed. |
| `slider.js` | One `dkSwitchTab(target, scroll)`; only the "Size Guide" link scrolls to the tabs. |
| Cart, product page, shop, announcement bar | "Free delivery ৳999+" → "৳70 inside Chittagong city, ৳150 elsewhere"; product shipping tab ৳130 → ৳150. |
| `archive-product.php`, `single-product.php` | "FUSION &AMP; TUNICS": term names are stored HTML-encoded, so decode before `strtoupper()`. |
| `style.css` | Shop trust banner: one row on desktop (`nowrap`, items shrink and wrap their own text), 28px item padding; wraps from 1024px down as before. |

## Settings (WP-CLI, after a backup)

```
wp db export ..\..\backups\before-day2.sql --host=127.0.0.1 --port=10004
```

`wp db export` needs the host and port: LocalWP's MySQL is on **10004**, not 3306. Backups go in
`backups/` in the site folder (outside the web root, ignored by Git).

- Deleted: "Hello world!" post (1) and its comment, Sample Page (2), drafts 3 and 10.
- Privacy page 38 → slug `privacy-policy`, set as WordPress's Privacy page.
- WooCommerce terms page → 41 ("I agree to the terms" at checkout).
- Cart page (7) titled "Cart"; Astra's title hidden on it (`site-post-title = disabled`).
- Phone required at checkout; sell and ship to Bangladesh only.
- Free-shipping method deleted (zone 1, instance 1). The Delivery Policy page never mentioned free delivery.

## Still to do

```
wp db export ..\..\backups\before-updates.sql --host=127.0.0.1 --port=10004
wp plugin update --all
wp theme update astra
wp wc update
```

Then check home, shop, product, cart, checkout (WooCommerce 11.3 may rename `.wc-block-*` classes).
