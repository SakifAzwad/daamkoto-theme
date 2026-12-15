# Handoff: starting a new chat (after Day 13, updated 15 Dec 2026)

Read this first in a new chat, then `docs/backlog.md` and the latest `docs/day-NN.md`. The Claude Project's
`DAAM-KOTO-MASTER-DOC.md` holds the design system, brand motifs, past bugs and settled decisions.

## Where things stand

- **Client site** for Daam Koto? (দাম কতো?, women's clothing, Chittagong), ৳40,000 fixed. WordPress +
  WooCommerce, Astra parent + `astra-child`. Settled: the stack, black + amber `#D4891A`, Playfair + DM Sans
  (+ Tiro Bangla for Bengali), **no italics in headings**.
- **Local only.** LocalWP on Windows, site `daamkoto`, `http://daamkoto.local`, Apache, PHP 8.2.29,
  MySQL 8.0.35 on port **10004**, WordPress 7.1.5. No domain or hosting yet. Sakif shows the site through LocalWP's
  **Live Link** (`*.localsite.io`, https): works, but slow (see "Open" below).
- **Done:** Day 1 (move to the new PC, repo layout, audit), Day 2 (audit fixes, settings), Day 3 (homepage:
  hero "A" with the paper price tag, brand logo in header/footer/hero, business-card story band, stitched
  seam, customer-message bubbles, portrait category tiles, header with the bag in the logo row).
- **Day 4** (shop): new category tree, `archive-product.php` + `assets/shop.css` (`.dk-sp-*`), the দাম কতো? price
  tags, tailor's-sketch placeholders and **14 demo products tagged `dk-demo`** (remove before launch:
  `wp eval-file ../../scripts/remove-demo.php`).
- **Still to run from Day 2:** plugin + Astra updates (see `docs/day-02.md`, end).
- **Day 5** (product page): `single-product.php` + `assets/product.css` (`.dk-pp-*`), price as the paper tag, JS in
  slider.js "PRODUCT PAGE". `docs/day-05.md`.
- **Day 6** (cart + checkout): `[dk_cart]` rewritten (`assets/cart.css`, `.dk-ca-*`, printed by `page-cart.php`); **classic** checkout in
  `page-checkout.php` (`assets/checkout.css`, `.dk-co`), fields in `dk_checkout_fields()`; delivery by
  district (two shipping zones). bKash on Day 14: bKash's own API or a Bangladesh Bank–licensed aggregator,
  with classic-checkout support. `docs/day-06.md`.
- **Loaders (Day 6):** the logo machine running in WooCommerce's overlay (`assets/brand/machine-loader.svg`, built by
  `scripts/tools/machine-loader.py`), a stitch across the top between pages (slider.js "PAGE LOADER").
- **Day 7** (About + Contact): `page-about-us.php` + `assets/about.css` (`.dk-ab-*`); `page-contact-us.php` +
  `assets/contact.css` (`.dk-ct-*`), no form (WPForms deactivated). Shop details in `dk_contact()` (functions.php):
  **phone, email, studio, hours are placeholders, replace before handover.** `docs/day-07.md`.
- **Day 8** (policies): `page-policy.php` + `assets/policy.css` (`.dk-pol-*`) for the four policy pages, text from
  `scripts/day08-policies.php`, placeholders as `<span class="dk-ph">`. `docs/day-08.md`.
- **Day 9** (real products): the client's first 8 products from `scripts/day09-products.php` (photos in `content/day09/`,
  outside Git). Price options are variations (`pa_set`, `pa_length`, `pa_sleeve-inner`); **Body size** (`pa_body`, 32–54)
  and **Pant size** (`pa_pant`, S–XL) are plain attributes picked on the product page and saved on the order line. A
  variation's "Comes with a pant" box shows the pant row; Product data → **Size guide** tab holds the numbers. `docs/day-09.md`.
- **Day 9 part 2** (15 Dec): five more products from `scripts/day09b-products.php` (photos in `content/day09b/`): Navy, White,
  Kaftan (Fusion), Midnight, Olive (Ethnic); 13 real ones now. Also fixed in slider.js: One price products couldn't be added
  to the bag.
- **Day 10** (accounts): log in / sign up, My account (theme overrides in `woocommerce/myaccount/`, wrapper
  `page-my-account.php`, `assets/account.css`), Create an account at checkout, order status **On the way**
  (`wc-shipped`) with its email, Track your order page (`page-track-order.php`). `docs/day-10.md`.
- **Day 11** (wishlist + search): hearts (cookie `dk_wl`, user meta `_dk_wishlist` when logged in), `/wishlist/`
  (`page-wishlist.php`, never cached), header search panel `#dkSearch` + REST `dk/v1/search`. JS: slider.js
  WISHLIST, SEARCH. `docs/day-11.md`.
- **Day 12** (her admin + stock): a **Shop manager** login sees only Dashboard · Add a product · My products · Orders
  (`inc/shop-admin.php`, `assets/admin.css`, `assets/admin.js`); admins get a "Daam Koto" menu with the same screens.
  Stock is counted per size on the product (`inc/stock.php`: `_dk_stock_on`, `_dk_stock_top`, `_dk_stock_pant`), taken
  when an order is confirmed and put back on cancel; WooCommerce's manage_stock stays off. v2: she lands on her
  Dashboard from the shop's Log in form too. `docs/day-12.md`.
- **Day 13 part 1** (her Orders): `admin.php?page=dk-orders` (`inc/shop-orders.php`): tabs New / On the way / Delivered /
  Cancelled / All, search (number, phone, name, email), WhatsApp / Call, one-tap next step, bulk, one order page (road,
  what to pack, cash to collect, customer, notes), invoice + packing slip (`assets/print.css`). Her account is sent here
  from WooCommerce's order screens. `docs/day-13.md`.
- **Day 13 part 2** (her Customers): `admin.php?page=dk-customers` (`inc/shop-customers.php`): everyone who ordered, one
  person per phone (account joins), tabs, search, sort, CSV, one customer page (orders, spent, sizes she orders, note).
- **Day 13 part 3** (her Promo codes): `admin.php?page=dk-promos` (`inc/shop-promos.php`): WooCommerce coupons as paper tags,
  % / ৳ off / Free delivery (rates set to ৳0, `_dk_was` keeps the charge), rules, one customer by phone or email, live preview.
- **Day 13 part 4** (her Shop settings): `admin.php?page=dk-settings` (`inc/shop-settings.php`, option `dk_shop`): taking
  orders (closed mode), announcement bar, contact details (→ `dk_contact()`), delivery charges (saved into the zones) + days,
  exchange, business name, order email recipient, running low. Every page reads them; nothing is typed into templates now.
- **Day 13 part 5** (her Categories, v9): `admin.php?page=dk-cats` (`inc/shop-cats.php`): add, rename, move (main / inside
  a main one), ↑ ↓ order (home tiles, shop tabs, sub-category buttons), picture, a line about it, web address, delete that
  moves pieces, sub-categories and promo codes. `dk_cat_picture()` feeds the home tiles.
- **Day 13 v10 + v10b** (password eye): WooCommerce's show/hide-password button is fully ours in `site.css` for every
  password field. On the real site Astra/WooCommerce placed it with `top: 50%` + the newer **`translate`** property (not
  `transform`), so the eye sat on the field's top border. All pushed (last commit `67401cc`, 10 Dec).

## Open (start here)

1. **Bug, not yet debugged: Dashboard "Best sellers" pictures don't load over the Live Link** (broken image boxes
   showing the product names, so each product has a photo; seen 10 Dec on `many-scene.localsite.io`, her Shop manager
   account, products Rust Cotton Co-ord / Hand Block Print Kurta / Teal Peplum Top). The code is
   `$p->get_image(array(40, 52))` in `dk_admin_home()` (`inc/shop-admin.php`). Waiting for Sakif's answers:
   (a) do they show on `http://daamkoto.local/wp-admin/admin.php?page=dk-home`? (b) the output of
   `copy([...document.querySelectorAll('.dk-adm-mini img')].map(i=>(i.currentSrc||i.src)+'  '+i.naturalWidth).join('\n'))`
   on the Live Link Dashboard; (c) do the same products show photos in the shop over the Live Link? Guess: the image
   address still points at `daamkoto.local` or `http:`. Debug first, then fix.
2. **Show the client** (her admin too). Live Link is slow. Options given 10 Dec: Cloudflare Quick Tunnel (free, no
   account, `--allowed-mail` limits it to her email; needs a local-only mu-plugin that swaps `daamkoto.local` for the
   tunnel address, not built) **or, recommended, buy the hosting now** and put a test copy there behind WooCommerce's
   "Coming soon" (fast, always on, real LiteSpeed cache; the bKash application needs a website too).
3. **Hosting + domain** (her decision and her money, in her name): ExonHost, **Standard for 1 year** recommended (Starter
   is enough at first), server **BDIX (Dhaka) or Singapore, never the default Los Angeles**, domain `daamkotobd.com`.
   Prices as of 8 Dec 2026 in `docs/backlog.md` (Day 18). Once bought: Claude writes the move-to-hosting steps.
4. **bKash (Day 14):** she applies for bKash's online payment gateway (her ordinary merchant account isn't enough):
   bkash.com/en/business → Online Business → Sign Up, then the Merchant Integration Portal
   (`pgw-integration.bkash.com/sign-up`) for sandbox keys. Needs NID, trade licence, bank account, the website address.
   Build choice still open: **our own small gateway** (suggested; bKash's own WordPress plugin is closed on wordpress.org
   since 2022, third-party ones lag) **or SSLCOMMERZ** (bKash + Nagad + cards, money to the bank, but asks TIN / VAT /
   DBID). Keys go only in `wp-config.php` (the repo is public). bKash live needs the real site, so after launch.

## Repo

`github.com/SakifAzwad/daamkoto-theme` (public). Root = the LocalWP site folder. Tracked: the theme at
`app/public/wp-content/themes/astra-child/`, `docs/` (including `docs/brand/` logo files), `scripts/`.
Never commit `wp-config.php`, uploads or a database dump.

### Theme files that matter now

| File | What |
|---|---|
| `style.css` | The old stylesheet, cleaned as pages were redone: about 2,600 lines, dead rules gone (`docs/css-cleanup.md`). Tokens in `:root` (`--dk-text-dim`, `--dk-text-soft`, `--dk-bn`). Avoid adding to it. |
| `assets/site.css` | Site-wide polish, every page: announcement bar, desktop header, logos, eyebrow size, footer, **the password eye** (Day 13 v10) |
| `assets/cart.css` / `assets/checkout.css` | Cart (`.dk-ca-*`) / classic checkout and thank-you wrapper (`.dk-co`) |
| `assets/thankyou.css` | Thank-you page (`.dk-ty-*`); markup from functions.php THANK-YOU PAGE |
| `assets/product.css` | Single products only (`.dk-pp-*`); related cards use shop.css |
| `assets/shop.css` | Shop, category, tag, product search only (`.dk-sp-*`). Helpers `dk_sp_*` and `dk_size_range()` in `functions.php` |
| `assets/home.css` | Homepage only: hero, category tiles, new arrivals, story band, messages, hanging tags |
| `assets/brand/` | `logo-cream-amber.png`, `wordmark-amber.png`, `machine-black.png`, `site-icon.png`; use `dk_brand_url('file.png')` |
| `assets/slider.js` | All JS; edit in place, never append |
| `functions.php` | Enqueues (filemtime versions), `dk_add_logo_bar()` (announcement + logo + bag), mobile header, `[dk_cart]`; loads `inc/` at the top |
| `inc/stock.php` | Stock per size: counts, add-to-cart check, take/put back on order status, `dk_stock_sync()` |
| `inc/shop-admin.php` | Her admin: menu trimming, Dashboard, Add/Edit a product (`dk_admin_save()`), My products |
| `inc/shop-orders.php` | Her Orders (Day 13): list, one order, status actions, invoice / packing slip |
| `inc/shop-customers.php` | Her Customers (Day 13): index from orders (transient `dk_customers_v2`), list, one customer, CSV |
| `inc/shop-promos.php` | Her Promo codes (Day 13): list, new / edit, free-delivery rates, phone-only check |
| `inc/shop-settings.php` | Her Shop settings (Day 13): `dk_shop()`, `dk_delivery()`, `dk_exchange()`, `dk_shop_open()`, the page |
| `inc/shop-cats.php` | Her Categories (Day 13): list in order, panel, delete that moves things; `dk_cat_picture()` for the home tiles |
| `assets/admin.css` / `assets/admin.js` | Her admin screens only (`.dk-adm-*`); admin.js has sections 1 PRODUCT FORM, 2 ORDERS + CUSTOMERS + PROMO LIST, 3 PROMO CODE FORM, 4 SHOP SETTINGS, 5 CATEGORIES. Categories classes are `.dk-cg-*` (`.dk-ct-*` is Contact's) |
| `assets/print.css` | Invoice and packing slip (`.dk-pr-*`) |

For a page's redesign: give it new class names and its own `assets/<page>.css`, loaded only on that page, so
the old rules in `style.css` can't interfere (the homepage pattern).

## How we work

- **One Day = one page or task**, with a `docs/day-NN.md` (result, decisions, what was checked).
- **Show before installing:** Claude renders the page in its workspace with Sakif's product photos and sends
  a screenshot (desktop + phone) before the zip. A homepage built straight into code was rejected on Day 3.
- **Debug before fixing:** ask for console / WP-CLI / log output first; no speculative patches.
- **Delivery:** one zip laid out like the site folder, **with a version in the name**
  (`daamkoto-day04-v1-shop.zip`). Sakif extracts it into the site folder (overwrite), checks with a `grep`
  Claude gives, commits, pushes. Run `git pull` before starting (the README was once edited on GitHub).
- **Design rules:** no template giveaways (no italic accent word, no "→" sprinkled everywhere, no identical
  icon cards, no invented stats or fake "Verified" badges). Spend boldness in one place per page. Brand motifs
  are the **paper price tag** and the **stitched seam**; use them sparingly.
- After a wp-admin change that matters: re-run the snapshot and commit `docs/site-state.md`.
- Check at **100% zoom**; use DevTools device toolbar (Ctrl+Shift+M) for other widths.
- PHP is linted (`php -l`) and JS checked (`node --check`) before delivery.

## Rules that came from bugs (master doc Part 6)

- Variable products: `get_sale_price()` / `get_regular_price()` on the parent are `''`; use `get_variation_price('min')` etc. `get_variation_attributes()` ignores the custom size order: use `dk_size_range()`.
- Site Shell is `cmd.exe`: `wp eval "..."` with double quotes outside, single inside.

- Never append to `slider.js`; one handler of each kind.
- Never hardcode a footer in a template: `get_footer()` only.
- The add-to-cart form is `class="cart dk-cart-form"`, never `variations_form`.
- Watch for duplicated blocks when patching templates.
- Cart is `[dk_cart]`, checkout is WooCommerce's classic `[woocommerce_checkout]` (since Day 6), not blocks.
- Cash on delivery is unpaid until Delivered: WooCommerce stamps a paid date on Processing. Use `dk_ord_is_paid()` /
  `dk_ord_collect()`, not `get_date_paid()`, for COD (Day 13).
- Her products are made in her editor (`dk_admin_save()`): don't hand-edit variations in WooCommerce's screen, or the
  stock counts and option rows drift. Stock lives in product meta, not WooCommerce stock (Day 12).
- New products: price options as variations, sizes as plain attributes (`pa_body`, `pa_pant`), never sizes as variations
  (Day 9). Line text for cart, checkout and thank-you comes from `dk_line_meta()`.
- `wp product list` doesn't exist: `wp post list --post_type=product`.
- `get_variation_attributes()` keys are `pa_size`, not `attribute_pa_size`.
- WooCommerce stores term names HTML-encoded (`Fusion &amp; Tunics`): decode before `strtoupper()`.
- Product categories sort by WooCommerce's `order` term meta (her ↑ ↓): never pass `orderby => name` to `get_terms()`
  where categories are listed (Day 13 v9).
- The test copy's Astra is a stub, so parent-theme CSS can differ on the real site: when something is placed wrong only
  there, read `translate` as well as `transform` in the console (Day 13 v10b).

## Waiting on the client

All in **`docs/client-info.md`**: every question for the client and every placeholder on the site. Keep it current.

## Commands

```
# Git Bash, site folder
cd ~/"Local Sites/daamkoto"
git pull

# LocalWP → Site shell (opens in app/public)
wp eval-file ../../scripts/snapshot.php
wp db export ..\..\backups\<name>.sql --host=127.0.0.1 --port=10004
```
