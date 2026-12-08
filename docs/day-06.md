# Day 6: Cart + Checkout (7 Dec 2026)

Mockups first (cart + checkout, desktop and phone), approved, then built.

## Decisions

| Question | Decision | Why |
|---|---|---|
| Block or classic checkout | **Classic** (`[woocommerce_checkout]`) | The block checkout always requires an email; customers here order by phone. Classic lets email be optional and the form be phone-first. The bKash plugins checked support both. |
| How delivery is charged | **By district** (Option 1): Chittagong district (`BD-10`) ৳70, everywhere else ৳150 | Two WooCommerce shipping zones do it natively, no extra field. Trade-off accepted: the parts of the district outside the city (Hathazari, Patiya, Sitakunda…) also pay ৳70. Client to confirm. |
| Name fields | One **Full name** | Last name dropped. |
| bKash route (for Day 9) | bKash's own API or a **Bangladesh Bank–licensed** aggregator (e.g. SSLCOMMERZ) | Bangladesh Bank named PipraPay, UddoktaPay and others as unlicensed aggregators (Sept 2026). Don't use those. |

## What changed

**Cart** (`[dk_cart]`, rewritten): item rows (photo, name, "Size L", qty, line price, Remove), summary with
Subtotal, promo code (dark field, behind a link), **Delivery: Set at checkout** + "৳70 in Chittagong district,
৳150 anywhere else in Bangladesh", **Total "৳X + delivery"** (the old total silently included ৳70 while saying
"shipping calculated at checkout"), Checkout button, Payment (enabled gateways) and Exchange lines. Removed: the
italic "*Cart*", the ✦ trust bullets with the false "bKash, Nagad", arrows, the white promo field.

**Checkout** (classic, `page-checkout.php` + `assets/checkout.css`, WooCommerce's own markup restyled, no
template overrides):
- Fields: Full name · Phone ("We call to confirm the order") · Email (optional) · District · Area / thana ·
  Address · Note for delivery. Gone: last name, company, address 2, postcode, country (Bangladesh only).
- **Phone check:** a Bangladeshi mobile number (`01[3-9]` + 8 digits). Bengali digits, spaces, dashes and +88
  are accepted and saved as `01XXXXXXXXX`.
- Your order: photo + name + "Size L · Qty 1", Subtotal, **Delivery: "Chittagong district ৳70"** (changes the
  moment the district changes), Total under the stitched seam, payment boxes, "By placing the order you agree to
  our Terms & conditions and Privacy policy" instead of a required checkbox and the long privacy paragraph,
  Place order.
- Words: "Delivery details", "Delivery", "promo code".

**Copy:** "inside Chittagong city" → "in Chittagong district" (announcement bar, homepage delivery tag, product
page Delivery line).

**Settings** (`scripts/day06-checkout-settings.php`): zones as above; Checkout page → `[woocommerce_checkout]`
(block content kept in the page meta `_dk_block_checkout_backup`); prices as "৳850"
(`woocommerce_currency_pos = left`); delivery shown before an address is typed; billing address only; phone
required.

**style.css:** 3,259 lines (was 5,855). Removed the old checkout sections (classic, block, block cart, three
rounds of "checkout fixes") and, with `scripts/tools/css-clean.js`, the rules for classes no template outputs
since Days 4–6 (`.dk-single-*`, `.dk-cart-*`, `.dk-shop-card*`, old tabs, sizes, zoom, sticky bar). Pure deletions.

**Thank-you page** now shares `page-checkout.php` (crumbs, "Thank you" title, checkout.css). Its order table is
untouched (checkout.css rules are scoped to `#order_review`). Designed on Day 8.

## Checked

`php -l` on every PHP file, `node --check`, style.css parses. Mockup re-rendered with the final CSS and the final
markup (cart delivery note, "+ delivery", single delivery line). Cart JS run in Chrome with a stubbed server
reply: + updates the line, subtotal, total, "3 pieces" and the header badge; Remove drops the row and updates
totals; the promo toggle opens. Not run here: WordPress (the settings script and the checkout itself are first
run on Sakif's machine).

## First run on the site (v2)

| Fault | Cause (from the console / WP-CLI) | Fix |
|---|---|---|
| "Your order" 284px wide with white side borders | Astra sizes the classic checkout itself (`#order_review` ~40%, floats, `border-width: 0 2px 2px`) and beat checkout.css | Astra's widths, floats and borders overridden on `#customer_details`, `#order_review`, `#order_review_heading` |
| Fields out of order, "Street address" back | `address-i18n.js` re-sorts by the **country defaults** (address 50, city 70, state 80, phone 100) and relabels from them; the checkout filter isn't enough | Order, labels and placeholders also set in `woocommerce_default_address_fields` and the BD locale (`dk_address_field_setup()`) |
| "৳ 850" with a space | WooCommerce's BDT symbol is `&#2547;&nbsp;` (the space is in the symbol; `currency_pos` was already `left`) | `woocommerce_currency_symbol` → `&#2547;` |
| SUBTOTAL / DELIVERY in small capitals | Astra's `table.shop_table th` | `text-transform: none`, `letter-spacing: 0` |
| Payment text indented with no radio | With one gateway, WooCommerce's JS hides the radio | No radio gap when it's hidden |

Checked: checkout.css loaded after Astra-like rules (55%/40% floats, side borders, uppercase th, hidden radio) at
1342px (two columns) and 756px (stacked). The field order needs the real page (WooCommerce's JS).

## v4

- Cart sat flush against the screen edges with amber links: style.css's policy-page rules
  (`.entry-content > * { padding: 0 !important }`, `.page-template-default .entry-content a { color: amber
  !important }`, 14px paragraphs) reached into `[dk_cart]` through Astra's content wrapper. New
  **`page-cart.php`** prints the page content without that wrapper, like `page-checkout.php`.

## v5

- WooCommerce prints notices ("… added to your cart", promo codes, checkout errors) as block-style banners with a
  blue tick and a blue button, on every page; product.css/checkout.css only covered the old `.woocommerce-message`
  markup. **site.css** now styles `.wc-block-components-notice-banner` everywhere: dark card, amber edge (pink for
  errors), the action as a text link. Checked against WooCommerce's own banner colours and a blue Astra button.

## v6

- v5 didn't change the cart notice: the console showed the cart prints the **classic** `<div class="woocommerce-message">`
  (blue tick = its `::before` icon, blue `.button.wc-forward`), not the block banner. site.css now styles the classic
  `.woocommerce-message / -info / -error` too, the same way. The checkout's "Have a promo code?" line (a
  `.woocommerce-info`) stays a plain line. Checked against WooCommerce-style notice CSS (top border, blue icon, blue
  floated button).

## v7

- **Autofill turned the fields pale blue** with near-invisible text: checkout.css's own field rule
  (`.dk-co .form-row input.input-text { box-shadow: none !important }`) outranked the Bug 7 autofill cover
  (`.dk-co input:-webkit-autofill`). The cover's selectors now include `.form-row input.input-text` (0,4,1 > 0,3,1),
  plus the standard `:autofill` and the long transition so Chrome's fill never shows. **Rule:** any later field rule
  with `box-shadow: … !important` must stay below the autofill selectors' specificity.

## Loaders (v8)

Sakif asked for a sewing machine instead of WooCommerce's spinner, and a loader between pages. Previewed live (an HTML
page), iterated (a needle-and-stitch version; the logo machine with the crank turning, "the wheel should move"; the
handwheel turning; the table toned down), then built.

- **Waiting inside a page** (WooCommerce's overlay: the checkout recalculating, promo codes): the **logo's sewing
  machine, running**. `assets/brand/machine-loader.svg` (15 KB, SMIL so it animates as a CSS background): the machine
  traced from `machine-black.png` (potrace), the **handwheel redrawn a little more open (37 vs 21 px wide) so its
  spokes visibly turn**, the needle bar going up and down, amber stitches running out along the table; the table in
  dark warm browns so the cream machine and the stitches stand out. Built by `scripts/tools/machine-loader.py`.
  Preloaded on the checkout (`wp_head`), so the first overlay isn't blank.
- **Page to page:** a **stitch runs across the top of the screen, pulled by a needle** (slider.js "PAGE LOADER",
  site.css "LOADERS"). Only if the next page takes longer than 0.25 s; never covers the page or blocks a click;
  cleared on Back (`pageshow`); not for other sites, new tabs, downloads, #links, mailto/tel, clicks a script already
  handled, or the AJAX checkout. Chosen over the full-screen machine for every click: page changes are constant on
  mobile data, a full-screen loader each time makes the site feel slower; the machine stays special.

Checked: both loaders rendered in Chrome at several sizes; the page loader's rules on a local server (fires for an
internal link and a form; not for #, new tab, script-handled clicks; cleared on Back). Not verifiable headless: the
old page painting the stitch mid-navigation. On the site: DevTools → Network → Slow 3G, click a link.

## v9

- **Two machines on the checkout:** WooCommerce blocks the order table and the payment box separately (two overlays).
  checkout.css hides the overlays' own machines and shows **one, centred over "Your order"**
  (`#order_review:has(.blockOverlay)::after`); browsers without `:has()` keep the two. Checked with WooCommerce's
  two overlays in the mock.

## v10

- Phone hint "We call to confirm the order" removed (Sakif).
- Found on the thank-you page: the COD **instructions** (WooCommerce → Settings → Payments → Cash on delivery) said
  "delivered within 1–3 days inside **Dhaka** and 3–7 days outside Dhaka". They also go into the order emails.
  Corrected with WP-CLI (`woocommerce_cod_settings` → instructions).

## Thank-you page (v11)

Mockup approved, then built. Sakif's calls: **email is now required** (field still says "For the order
confirmation"), dummy shop phone for now, step 1 "We get your order ready".

- No template override: WooCommerce 11.3.1's own `checkout/thankyou.php` is kept. `functions.php` (THANK-YOU PAGE):
  - `woocommerce_before_thankyou` prints the top: **"Thank you, {first name}"**, "Your order is in. A copy is on its
    way to {email}.", the order number on the **paper price tag**. Failed payment: "The payment didn't go through".
    It also unhooks WooCommerce's order table + address boxes and the COD instructions.
  - WooCommerce's "Thank you. Your order has been received." line is emptied and, with the overview strip,
    hidden (`.dk-ty-top ~ …`); with no valid order WooCommerce's line stays.
  - `woocommerce_thankyou` → `dk_thankyou_body()`: **What happens next** (ready → delivery 1–3 days in Chittagong
    district, or 3–7 days "To {district}" → "Pay ৳X in cash on arrival", or "Paid with …" once bKash exists), the
    **Delivering to** card (name, phone, address + district, note), **Continue shopping**, "Questions? Call or
    WhatsApp us", and **Your order** in the checkout box's look (photo, name, "Size L · Qty 1", subtotal, promo,
    delivery + zone, payment, total under the seam, date).
  - `DK_SHOP_PHONE` = `01700000000`, a **placeholder** until the client's number.
- `page-checkout.php`: on the thank-you page only the crumbs; the heading comes from the hook (after WooCommerce's
  order-key check).
- `assets/thankyou.css` (`.dk-ty-*`), loaded on the order-received page after checkout.css.
- `style.css`: the old ORDER CONFIRMATION rules deleted (white heading boxes, amber Playfair overview values).
- Checked headless with stubbed orders: Chittagong (৳70, 1–3 days) at 1280px, Dhaka (৳150, "To Dhaka.") at 390px.

## v12 (review of the live thank-you page)

- **Bug:** COD orders showed "Paid with Cash on delivery · Nothing to pay on arrival". COD orders go straight to
  *Processing*, which WooCommerce's `is_paid()` counts as paid. Now COD is checked first ("Pay ৳X in cash on
  arrival"); "Paid with …" only when `get_date_paid()` is set (a gateway took the money, e.g. bKash later).
- Your order → Delivery: "Chittagong district ৳70", so the amounts line up on the right (as on the checkout).
- Not changed: step 2 already depends on the district (outside BD-10: "Delivery in 3–7 days · To {district}.");
  blank email can't happen now (required), and old orders without one just skip the email sentence.

## Client

- Delivery: ৳70 for the whole Chittagong district (not only the city)? Delivery days (1–3 / 3–7).
