# Backlog: what's left before handover, in order

One list, so nothing gets lost. Each Day does one thing and gets a `docs/day-NN.md`. Updated as Days are
delivered (last: Day 6, 7 Dec 2026).

## Settled

- **Shipping:** inside Chattogram **city** ৳70, outside the city ৳150. **No free-delivery offer** (the ৳999+
  promise is dropped everywhere).
- **Revisions:** there's no written list from the client. Sakif and Claude go through each page together and
  change what's needed (Days 3–8, one page per Day).

## Waiting on the client (ask now: these have the longest lead times)

| What | Why it matters |
|---|---|
| **bKash PGW API credentials** (App Key, App Secret, Username, Password; sandbox first). She has a merchant account and a trade licence (confirmed 3 Dec); online-payment (PGW) access is a separate request to bKash, so she should ask now | bKash's approval can take days to weeks |
| Real product photos, product descriptions | Everything is placeholder (logo received 5 Dec) |
| Real customer reviews she has permission to use, or none | The homepage ones are invented |
| **Before handover:** phone/WhatsApp, email, studio address, hours (all placeholders) | All in `dk_contact()` + `DK_SHOP_PHONE` in functions.php: Contact page, footer, thank-you page. Facebook + Instagram are real |
| What should "Sale" show? | Linked from 3 places, goes nowhere |
| Midi dress: Fusion or a Dress category? Dupattas: sold or not? | Category tree (Day 4) |
| Size guide measurements (per category if they differ); delivery days; exchange terms | Product page shows placeholders (Day 5) |
| Reviews: wanted? Guests can't review while WooCommerce allows verified owners only | Reviews hidden until a product has one (Day 5) |
| Delivery ৳70 for the whole Chittagong district (not just the city)? | Day 6 |
| Domain + hosting (ExonHost Starter, `daamkotobd.com`) in **her** name | Needed by Day 10 |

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
| 7 | **About** ✅ (500+ customers, real facts) **+ Contact** ✅ (no form, details placeholders) | — |
| 8 | **Policy pages (one shared template)** (thank-you page done in Day 6 v11) | — |
| → | **Show the client** (screenshots or Live Link; real content list goes to her) | — |
| 9 | **bKash:** block vs classic checkout, gateway plugin, sandbox flow, payment wording everywhere | PGW sandbox credentials |
| 10 | **Handover-proofing:** menus from Appearance → Menus (mobile + footer), editable homepage/contact text (Customizer), Shop Manager login, WP Mail SMTP, My Account, 404, search | — |
| 11 | **Real content swap:** photos, copy, contact details, reviews, packaging photo, logo | Client content |
| 12 | **Launch:** remove the demo products (`wp eval-file ../../scripts/remove-demo.php`), hosting, migration, SSL, LiteSpeed Cache, Wordfence, UpdraftPlus, Rank Math DB fix, Search Console | Domain + hosting |
| 13 | **Live test orders + delivery:** bKash live, COD, emails, mobile; handover pack (videos, guide, accounts in her name, maintenance terms, invoice) | bKash live credentials |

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
