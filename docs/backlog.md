# Backlog: what's left before handover, in order

One list, so nothing gets lost. Each Day does one thing and gets a `docs/day-NN.md`. Updated as Days are
delivered (last: Day 1, 3 Dec 2026).

## Settled

- **Shipping:** inside Chattogram **city** ৳70, outside the city ৳150. **No free-delivery offer** (the ৳999+
  promise is dropped everywhere).
- **Revisions:** there's no written list from the client. Sakif and Claude go through each page together and
  change what's needed (Days 5–7).

## Waiting on the client (ask now: these have the longest lead times)

| What | Why it matters |
|---|---|
| **bKash:** has she applied for a merchant account? Trade licence? Direct bKash PGW or an aggregator (SSLCommerz / aamarPay / ShurjoPay)? | Approval takes days to weeks |
| Real product photos, product descriptions, logo PNG (transparent) | Everything is placeholder |
| About copy and real numbers (or drop the stats) | The current stats are invented |
| Real customer reviews she has permission to use, or none | The homepage ones are invented |
| WhatsApp number, email, studio address, hours, map location | Contact page and footer |
| Which brand spelling: `দাম কতো?` or `দাম কত?` | Used in the logo, header, footer |
| What should "Sale" show? | Linked from 3 places, goes nowhere |
| Domain + hosting (ExonHost Starter, `daamkotobd.com`) in **her** name | Needed by Day 10 |

## Days

| Day | Work | Depends on |
|---|---|---|
| 1 ✅ | Move to the new PC, site-folder repo, snapshot script, audit | — |
| 2 | **Fixes from the audit:** B1–B5 in code (homepage footer, privacy link, asset versions, duplicate `dkSwitchTab`, dead code); **remove the ৳999+ free-delivery promise** (announcement bar, cart, product page, shop trust banner, Delivery Policy page if it says so) and delete the free-shipping method; B8–B10 + leftovers in wp-admin; plugin + Astra updates after a backup, then re-check checkout | — |
| 3 | **Shipping and checkout rules:** ৳70 inside Chattogram city / ৳150 elsewhere, set from the customer's address (a city/area choice at checkout, since WooCommerce's district code `BD-10` covers more than the city) instead of a rate the customer picks; phone required; Bangladesh checkout fields (drop postcode, company, last name) | — |
| 4 | **Checkout decision + bKash sandbox:** block vs classic checkout, pick the gateway plugin, full sandbox payment flow, COD rules (advance delivery charge outside Chittagong?) | bKash route |
| 5–7 | **Page-by-page review with Sakif:** go through Home, Shop, Product, Cart, Checkout, About, Contact together and change what's needed, one page per Day | — |
| 8 | **Remaining pages:** one shared policy template, thank-you / order-received, My Account, 404, search | — |
| 9 | **Handover-proofing:** menus from Appearance → Menus (mobile + footer), editable homepage/contact/trust text (Customizer), About/Contact from page content or settings, Shop Manager login for the client, WP Mail SMTP | — |
| 10 | **Real content swap:** photos, copy, contact details, reviews, logo | Client content |
| 11 | **Launch:** hosting, migration, SSL, LiteSpeed Cache, Wordfence (firewall), UpdraftPlus to Google Drive, Rank Math DB fix, Search Console | Domain + hosting |
| 12 | **Live test orders + delivery:** bKash live, COD, emails, mobile; handover pack (short videos, written guide, all accounts in her name, maintenance terms, invoice) | bKash live credentials |

## Optional (offer to the client, priced separately or after launch)

- Courier integration (Steadfast / Pathao / RedX) from the order screen.
- Order SMS to customer and owner (a Bangladeshi SMS gateway).
- AJAX mini-cart + no-reload add-to-cart (master doc 7.4; variable products need a custom call).
- `style.css` cleanup (9,000 lines, 3,698 `!important`): split per page, only if time allows.

## Decided against (don't reopen)

- Switching away from WordPress/WooCommerce (master doc 1.2).
- Changing the amber `#D4891A` (client-approved).
- The side-panel zoom and the "heritage" section on About (removed at the client's request).
