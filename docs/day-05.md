# Day 5: the Product page (6 Dec 2026)

Shown as a mockup first (desktop + phone, Green Festive Three-Piece on sale, M picked, L sold out), approved,
then built. To review on the site.

## What the old page got wrong

- "Secure payment via bKash, Nagad & Cash on Delivery" (trust bullets and the shipping tab). Only COD is on; Nagad
  isn't planned.
- **Related products** came from WooCommerce's related logic, which also matches **tags**: every demo product
  shares `dk-demo`, so a three-piece set suggested pants and a kaftan. Every non-sale card said "New". The heading
  had the italic "*like*".
- Size buttons from `get_variation_attributes()`: L, M, S order on the real products. Sold-out sizes looked
  available until clicked.
- The long **description** (fabric, care) wasn't shown anywhere.
- Price as WooCommerce prints it ("৳ 2,450 ৳ 1,990"), a white "SALE" badge: unlike the shop.
- Four identical ✦ cards (shipping tab), four ✦ bullets, a Category row repeating the breadcrumb.
- No WooCommerce notices: after "add to cart" the page reloaded with no message.

## The new page

```
Home · Shop · Ethnic · Three-piece set
[photo, zoom on hover]      ETHNIC · THREE-PIECE SET
[thumbnails if any]         Green Festive Three-Piece
                            ┌──────────────────────┐
                            │● দাম ৳1,990 ¦ ৳2,450  │  ← the paper price tag
                            │             ¦ ৳460 off│
                            └──────────────────────┘
                            short description
                            SIZE                 Size guide
                            [S] [M] [L̸] [XL]     ← sold out crossed out
                            Size M
                            [− 1 +] [ ADD TO CART ]
                            DELIVERY ৳70 city (1–3 days), ৳150 elsewhere (3–7 days)
                            PAYMENT  Cash on delivery   ← from the enabled gateways
                            EXCHANGE Within 3 days, unworn with the tags on
                            ▾ Details (open) ▸ Size guide ▸ Delivery & exchange ▸ Reviews 0
THREE-PIECE SET / More like this: 4 shop cards
Phones: photo full width; sticky bar (name, price, Select size) once the photo scrolls away.
```

- **The one bold idea:** the price is the hero's paper tag, with দাম on it. Picking a size updates the tag to that
  variation's price (and the saving); un-picking restores it.
- **Payment line is live:** it lists the gateways that are switched on, so it says "Cash on delivery" today and
  will name bKash by itself after Day 9.
- **More like this:** newest products from the same subcategory, then the same top-level category. Cards are
  `dk_sp_card()` (shop.css now loads on product pages too; its image rules are scoped to `.dk-sp-grid`).
- **Sections** are `<details>` (no JS needed); "Size guide" opens its section. Reviews use WooCommerce's own form,
  restyled.
- **Notices** (`woocommerce_output_all_notices()`): "… has been added to your cart" now shows after adding.
- Kept: inner zoom (2.2×, follows the cursor, desktop only; no side panel), thumbnails, qty stepper, sticky bar.

## Files

- `single-product.php` rewritten (`.dk-pp-*`). Form stays `class="cart dk-cart-form"` (never `variations_form`),
  one size group, one `#dkVarMsg`, footer via `get_footer()`.
- New `assets/product.css` (single products only, after shop.css).
- `assets/shop.css`: card image rules scoped to `.dk-sp-grid` instead of `.dk-sp`, so they work on the product
  page.
- `assets/slider.js`, edited in place: the product block (photos, zoom, qty, sizes → price tag, submit check,
  size-guide link, sticky bar) replaces the old TABS/GALLERY/ZOOM/QTY/SWATCHES/STICKY blocks; `dkSwitchTab` removed
  (no tabs left). One handler of each kind.
- `functions.php`: enqueue for product.css; shop.css also on `is_product()`.

## Review on the site (v2)

| Fault | Cause | Fix |
|---|---|---|
| Size buttons turned blue on hover | Astra's `button:hover/:focus` colour; ours only changed the border | All button states set in product.css (sizes, qty, thumbnails) |
| "Payment" line missing | `get_available_payment_gateways()`: with an empty cart COD says it's unavailable | Lists gateways switched on (`enabled === 'yes'`) |
| Qty "1" sat high | Astra's input padding/height | Input padding 0, line-height = box |
| Left border on the size table | Astra's `table` border | `border: 0` on the table |
| Uneven spacing around "·" (crumbs, category line; shop crumbs too) | Whitespace in the HTML | Flex rows |
| Details repeated the description | Demo products have the same short and long text | Details hidden when it only repeats the short description |
| Phone: buy bar over the size buttons, see-through, under the scroll-to-top button | Showed once the photo left the screen | Shows once the buy box has scrolled past; solid; scroll-to-top raised above it on product pages |
| Phone (logged in): title visible above the header | Under 600px the admin bar scrolls away but the header kept `top: 46px` | `top: 0` under 600px (site.css) |

Checked by loading product.css after Astra-like styles (blue button hover, padded inputs, bordered tables):
no blue, no table border, the quantity centred.

## Second review (v3)

From an outside review, kept or not:

| Suggestion | Done |
|---|---|
| Tall empty space under the photo | The photo is now sticky (desktop), not the info column: the info column is taller than the screen, so making it sticky did nothing. |
| Add bKash to the Payment line | **No.** bKash isn't switched on (same false claim as Nagad). The line follows the enabled gateways and names bKash after Day 9. What it exposed: the **footer badge said bKash**. The footer badges now follow the enabled gateways too. |
| Delivery/exchange said twice | "Delivery & exchange" section removed; the Delivery and Exchange lines link to their policy pages. |
| "Only logged in customers who have purchased…" | Reviews section hidden while a product has 0 reviews. Guests (all customers) can't review with WooCommerce's verified-owners setting: question for the client. |
| "Three-piece se…" cut off | Not reproduced (no truncation rule on the card meta). |
| AI sparkle on the photos | Placeholder photos; goes with her real ones. |

## Placeholders (client)

- **Size guide measurements** (same table on every product): invented. Need hers, per category if they differ.
- Delivery days (1–3 / 3–7) and "Exchange within 3 days, unworn with the tags on": confirm against her policies.
- Product descriptions (Details): hers.
- Reviews: does she want them? If yes, turn off "verified owners only" (guests can't review otherwise) and add spam protection.

## Checked

`php -l`, `node --check`. The JS was run in Chrome against the template's markup: qty stepper; submit without a
size is blocked ("Pick a size first"); M → price ৳2,090, variation id set, button "Add to cart"; sold-out L →
"Size L is sold out. Size XL is still selected", selection kept; un-picking restores the original tag; "Size guide"
opens its section; no console errors. Not checked here: the real page (WordPress isn't installable in Claude's
workspace).
