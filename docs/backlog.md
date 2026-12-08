# Backlog: what's left before handover, in order

One list, so nothing gets lost. Each Day does one thing and gets a `docs/day-NN.md`. Updated as Days are
delivered (last: Day 9, 8 Dec 2026).

## Settled

- **Shipping:** ৳70 in Chittagong district, ৳150 elsewhere (two zones, Day 6; whole district vs city is still a
  client question). **No free-delivery offer** (the ৳999+ promise is dropped everywhere).
- **Revisions:** there's no written list from the client. Sakif and Claude go through each page together and
  change what's needed (Days 3–8, one page per Day).

## Waiting on the client

Moved to **`docs/client-info.md`** (8 Dec 2026): one list of every question for the client and every placeholder
on the site, with where it's used. Ask now for the slow ones: **bKash PGW credentials** and the **domain +
hosting in her name**.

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
| 9 ✅ | **First real products** (8): price options as variations (Set / Length / Sleeve inner), Body size 32–54 and Pant size S–XL picked on the product page and saved on the order, per-product size guide, `scripts/day09-products.php` | — |
| → | **Show the client** (screenshots or Live Link; real content list goes to her) | — |
| 10 | **bKash:** block vs classic checkout, gateway plugin, sandbox flow, payment wording everywhere | PGW sandbox credentials |
| 11 | **Handover-proofing:** menus from Appearance → Menus (mobile + footer), editable homepage/contact text (Customizer), Shop Manager login, WP Mail SMTP, My Account, 404, search | — |
| 12 | **Real content swap:** the rest of her products (same setup as Day 9), copy, contact details, reviews, packaging photo | Client content |
| 13 | **Launch:** remove the demo products (`wp eval-file ../../scripts/remove-demo.php`), hosting, migration, SSL, LiteSpeed Cache, Wordfence, UpdraftPlus, Rank Math DB fix, Search Console | Domain + hosting |
| 14 | **Live test orders + delivery:** bKash live, COD, emails, mobile; handover pack (videos, guide, accounts in her name, maintenance terms, invoice) | bKash live credentials |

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
