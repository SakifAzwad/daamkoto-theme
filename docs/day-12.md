# Day 12: her admin + stock per size (9 Dec 2026)

wp-admin is slow and confusing for the owner, so she gets her own screens inside it. Agreed split (9 Dec):
Day 12 = dashboard, Add/Edit a product with stock, My products, trimmed login. Day 13 = her Orders,
Customers, Promo codes, Shop settings. bKash moves to Day 14. Mockup approved ("yeah great"), built.

## Her login (role: Shop manager)

- A **Shop manager** user (edit_products, not manage_options) logs in straight to **Dashboard** (`dk-home`),
  never the WordPress one. The menu is only: **Dashboard · Add a product · My products · Orders**, with the
  logo on top. Everything else (posts, comments, tools, WooCommerce menus, notices, admin bar extras) is gone.
- Admins (Sakif) keep the full wp-admin, plus a **Daam Koto** menu with the same screens.
- **Orders** still opens WooCommerce's list for now (HPOS `admin.php?page=wc-orders`, legacy
  `edit.php?post_type=shop_order`). Her own Orders screen is Day 13.

## Dashboard

- Greeting by time of day, and a line about today's orders.
- Three big buttons: **Add a product** (amber), Orders (to send / on the way), My products (in the shop / running low).
- Sales: today, last 7 days, this month, average order (orders that are on hold, processing, on the way, delivered).
- **Waiting for you:** pending, on hold, processing and on-the-way orders, with what was bought (option, body, pant)
  and one button: **Sent** (→ On the way) or **Delivered** (→ Completed). Uses WooCommerce's own
  `woocommerce_mark_order_status` link, so the emails go out as usual.
- **Running low:** sizes with exactly 1 left, and a kind of top (or the pants) that's sold out in every size.
  Update → the product's editor.
- **Best sellers this month.**

## Add a product / Edit (one page, 6 parts + a live preview)

1. **Name.** 2. **Category** (Ethnic / Fusion / Saree / Homewear and their subgroups). 3. **Photos** (WordPress
   media picker, drag to reorder, first = cover) and **Description**.
4. **Options and prices**, four presets:
   - *Full set / Single top* → `pa_set`; *Short / Long* → `pa_length` (the same as Day 9);
   - *One price* → one variation, `pa_option` = Standard (hidden on the product page and in order lines);
   - *My own* → her names (`pa_option`), e.g. "Full set, With sleeve inner".
   Each row: name, price, sale price, **Which top** (when there's more than one kind), **With pant** tick.
5. **Sizes and stock**, switch **Count stock**:
   - off: every size can always be ordered (made to order);
   - on: a table per kind of top × body 32–54, and pant S–XL; totals underneath; "+ Add another kind of top".
6. **Size guide** (sleeve, length, pant length): the Day 9 tab's numbers.

Buttons: Publish / Save draft / Save changes, Hide from shop / Show, Delete (asks first), **Copy** (a "(copy)"
draft without stock). Leaving with unsaved changes asks. Errors come back in plain words with the form kept.

Old products open fine: Black Top as Short/Long; Dark Set (set × sleeve inner) opens as *My own* with 4 options
and 2 tops, and is saved as `pa_option` from then on.

## My products

Search, photo, name, category, price, flags (Draft, Hidden, Sold out, "N tops in stock", "Stock not counted"),
Edit · Copy · View.

## Stock per size (`inc/stock.php`)

- Counted on the product, not WooCommerce's stock (WooCommerce's manage_stock stays off):
  `_dk_stock_on`, `_dk_stock_top` [kind][body] => qty, `_dk_stock_pant` [pant] => qty, `_dk_tops` (kind names).
  A variation's kind is `_dk_top` (else its length / sleeve-inner slug, else "top").
- **Taken** when an order becomes on hold / processing / on the way / delivered, **put back** on cancelled /
  refunded / failed; once each (`_dk_stock_taken`), with an order note.
- Add to cart checks the count, including what's already in the cart: "Only 1 left in body 38." / "Body 38 is sold out."
- Product page: sold-out body and pant chips greyed (for the chosen option), " · Only 1 left" next to the size;
  a kind with nothing left marks its option sold out. Variation stock statuses follow the counts (`dk_stock_sync`).

## Files

- `inc/stock.php` (new), `inc/shop-admin.php` (new), both loaded at the top of `functions.php`.
- `assets/admin.css`, `assets/admin.js` (new; jQuery, wp.media, jquery-ui-sortable).
- `functions.php`: the two `require_once`; `dk_line_meta()` skips `pa_option` = Standard.
- `single-product.php`: `data-dk-stock` on the form; a single-option row is `is-fixed` (hidden, preselected).
- `assets/slider.js` PRODUCT PAGE: stock marks. `assets/product.css`: `.dk-pp-opt.is-fixed`.
- No script to run: `pa_option` is made the first time she saves a product that needs it.

## Checked

Test WordPress (WooCommerce 11.3.1), as a Shop manager: login lands on the Dashboard, 4 menu items, other admin
pages redirect; a new product published with photos, options, sale price, stock and size guide; Black Top and Dark
Set load and save; validation messages; copy; a One price draft. Front end: sold-out sizes greyed, "Only 1 left",
too many in the cart refused (also by a direct POST); an order took stock (body 38 → 0, pant M → 1) and cancelling
put it back. Desktop 1366 px and phone 390 px. No JS errors, no PHP notices.

Orders link checked by Sakif on LocalWP (HPOS): works.

## v2 (9 Dec)

Logging in from the shop's own Log in form (My account) took the Shop manager to My account: that form uses
`woocommerce_login_redirect`, not `login_redirect`. Both now send her to her Dashboard (`inc/shop-admin.php`).

## Left for Day 13

- Her editor, section 5: the line under the stock table ("+ Add another kind of top (e.g. …)") is cut off inside
  the table's scroll area and shows a grey patch at ~1480 px. Move it out of the scroller.
- Her Orders screen hides WooCommerce's checkout drafts.
