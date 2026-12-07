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

## Client

- Delivery: ৳70 for the whole Chittagong district (not only the city)? Delivery days (1–3 / 3–7).
- Email optional: customers without an email get no order emails (the shop still does). OK?
