# Backlog: what's left before handover, in order

One list, so nothing gets lost. Each Day does one thing and gets a `docs/day-NN.md`. Updated as Days are
delivered (last: Day 13, 10 Dec 2026, and Day 9 part 2, 15 Dec; open items in `docs/handoff.md` → Open).

## Settled

- **Shipping:** ৳70 in Chittagong district, ৳150 elsewhere (two zones, Day 6; whole district vs city is still a
  client question). **No automatic free-delivery offer** (the ৳999+ promise is dropped everywhere); free delivery only through a promo
  code she makes (Day 13, Sakif 9 Dec).
- **Revisions:** there's no written list from the client. Sakif and Claude go through each page together and
  change what's needed (Days 3–8, one page per Day).

## Waiting on the client

Moved to **`docs/client-info.md`** (8 Dec 2026): one list of every question for the client and every placeholder
on the site, with where it's used. Ask now for the slow ones: **bKash PGW credentials** and the **domain +
hosting in her name**. Recommended 10 Dec: buy the hosting **now** (a fast test copy to show her instead of the slow
Live Link, and the website her bKash application asks for).

## Days

Reordered 3 Dec 2026: Sakif shows the client the whole site **before** bKash, so the page-by-page renovation
comes first.

| Day | Work | Depends on |
|---|---|---|
| 1 ✅ | Move to the new PC, site-folder repo, snapshot script, audit | — |
| 2 ✅ | Fixes from the audit (code + settings), ৳999+ promise removed. **Plugin + Astra updates still to run** | — |
| 3 ✅ | **Homepage hero** (direction A: amber Bengali question, clear headline, photo panel with a paper price tag), readable grey text site-wide, Bengali font; rest of the homepage: true ticker/stats, customer-message bubbles, three hanging tags, no Nagad; polish: portrait category tiles, slimmer header with the bag in the logo row, announcement bar on every page, footer badges; brand logo in header/footer/hero, business-card story band, stitched seam | — |
| 4 ✅ | **Shop**: client's category tree (Ethnic / Fusion / Saree / Homewear), দাম কতো? price tags, cards like New arrivals, tailor's-sketch placeholders, 14 demo products (`dk-demo`); homepage fixes (sizes, scroll-to-top, footer links, messages, 4 category tiles) | — |
| 5 ✅ | **Product page**: price as the paper tag, sizes in order with sold-out marked, live payment line, Details/Size guide/Delivery/Reviews sections, More like this from the same category, notices | — |
| 6 ✅ | **Cart + Checkout:** classic checkout (phone first, email required, BD phone check), thank-you page, delivery by district via two zones (৳70 Chittagong district / ৳150 elsewhere), cart total "+ delivery", prices "৳850"; style.css 5,855 → 3,206 lines | — |
| 7 ✅ | **About** (500+ customers, real facts) **+ Contact** (no form, details placeholders) | — |
| 8 ✅ | **Policy pages**: one template (side menu, Questions box, Last updated), text rewritten with marked placeholders (`scripts/day08-policies.php`); `docs/client-info.md` started; thank-you page was done in Day 6 v11 | — |
| 9 ✅ | **First real products** (8): price options as variations (Set / Length / Sleeve inner), Body size 32–54 and Pant size S–XL picked on the product page and saved on the order, per-product size guide, `scripts/day09-products.php`. **Part 2 (15 Dec):** five more (Navy, White, Kaftan, Midnight, Olive), `scripts/day09b-products.php` | — |
| 10 ✅ | **Accounts + order tracking:** log in / sign up (name, phone, email, password), past guest orders join, My account (overview, orders, one order with Order again, address, details), Create an account at checkout, status **On the way** + its email, Track your order page (number + phone) | — |
| → | **Show the client** (screenshots or Live Link; real content list goes to her) | — |
| 11 ✅ | **Wishlist + live search:** hearts on cards, home and product page (no login needed; joins the account on log in), `/wishlist/`, header heart + count; search panel with results as you type (`/wp-json/dk/v1/search`) | — |
| 12 ✅ | **Her admin + stock per size:** Shop manager login with a 4-item menu, Dashboard (sales, waiting orders with one-tap Sent/Delivered, running low, best sellers), Add/Edit a product on one page (photos, options with prices, stock per body/pant size, size guide), My products (`inc/shop-admin.php`, `inc/stock.php`) | — |
| 13 ✅ | **Her orders and shop:** ✅ her own Orders (tabs New / On the way / Delivered / Cancelled / All, search, WhatsApp / Call, bulk, order page, invoice + packing slip; `docs/day-13.md`) · ✅ Customers (one person per phone, CSV, sizes she orders) · ✅ Promo codes (incl. free delivery codes) · ✅ Shop settings (closed for orders, announcement bar, contact, delivery charges + days, exchange, invoices and emails, running low) · ✅ Categories (add, rename, move, order, picture, delete that moves pieces) | — |
| 14 | **bKash:** our own small gateway for the classic checkout (suggested; bKash's WordPress plugin is closed since 2022) or SSLCOMMERZ (decide with her), sandbox flow (Create → pay → Execute, success only on statusCode 0000), refund from her order page, "Paid by bKash" in her Orders / thank-you / emails, policy wording. Keys in `wp-config.php` only | PGW sandbox credentials (she applies: bkash.com/en/business → Online Business → Sign Up) |
| 15 | **Shop extras:** reviews from buyers (with photos), back-in-stock emails, Facebook Pixel + product catalog for FB/Instagram | — |
| 16 | **Handover-proofing:** menus from Appearance → Menus (mobile + footer), editable homepage/contact text, WP Mail SMTP, 404, Sale page | — |
| 17 | **Real content swap:** the rest of her products (she can add them herself in her Add a product screen), copy, contact details, reviews, packaging photo | Client content |
| 18 | **Launch** (can start early as a password-protected test copy): ExonHost, Standard 1 yr recommended (Starter: 2 sites, 5 GB, 700 MB RAM; Standard: 5 sites, 10 GB, 1 GB RAM; Standard 12 months ≈ ৳5,249 + VAT with `ExonLove`, 25% off the first invoice only; prices 8 Dec 2026, recheck), server BDIX or Singapore (not Los Angeles), `daamkotobd.com` (≈ ৳1,000–1,800/yr); remove the demo products (`wp eval-file ../../scripts/remove-demo.php`), hosting, migration, SSL, LiteSpeed Cache, Wordfence, UpdraftPlus, Rank Math DB fix, Search Console, Woo app connected | Domain + hosting |
| 19 | **Live test orders + delivery:** bKash live, COD, emails, mobile; handover pack (videos, guide, accounts in her name, maintenance terms, invoice) | bKash live credentials |

Order agreed 8 Dec 2026 (Sakif wants every feature a modern shop has): accounts → wishlist + search → her
admin → bKash as soon as the credentials come → extras → handover-proofing → content → launch.
9 Dec: her admin split in two (Day 12 products + stock, Day 13 orders + shop settings); bKash moved to Day 14.

## Optional (offer to the client, priced separately or after launch)

- Courier integration (Steadfast / Pathao / RedX) from the order screen.
- Order SMS to customer and owner (a Bangladeshi SMS gateway).
- AJAX mini-cart + no-reload add-to-cart (master doc 7.4; variable products need a custom call), and with it a
  "quick add" with a size picker on product cards.
- `style.css`: dead rules removed 6 Dec (9,059 → 5,858 lines, `docs/css-cleanup.md`). Still possible: split per page, merge the 51 repeated selectors, cut `!important` (each needs page-by-page checks).

## Decided against (don't reopen)

- Switching away from WordPress/WooCommerce (master doc 1.2).
- Changing the amber `#D4891A` (client-approved).
- The side-panel zoom and the "heritage" section on About (removed at the client's request).
