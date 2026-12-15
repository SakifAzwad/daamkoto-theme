# What we need from the client

One list of everything the site is still guessing. Until she answers, the site shows **placeholders**.
**Every ❓ row must be answered or removed before handover.** Tick a row (❓ → ✅) the day it's replaced on
the site, and say where.

Started 8 Dec 2026 (Day 8). Sources: `backlog.md`, `handoff.md`, `day-04.md` … `day-07.md`.

On the site, placeholder text inside the policy pages is wrapped in `<span class="dk-ph">…</span>`: logged-in
admins see it outlined in amber, shoppers see plain text. Search for it before handover:
`wp post list --post_type=page --s="dk-ph" --fields=ID,post_title`.

## She can fill these in herself now (Day 13)

Since Day 13 her **Shop settings** screen holds rows 1–7 (contact), 8's charges and 9 (delivery days), 15–16
(exchange days and condition), 29 (business name, for invoices; Terms text stays hers) and 31 (who order emails go to
and the name they're signed with). Until she saves, the site shows the placeholders below. At the client meeting:
fill them in with her there, then tick the rows here.

## Contact details

From her Shop settings → `dk_contact()` (functions.php). Used by the Contact page, the footer, the thank-you page,
the policy pages, Track your order and the invoice / packing slip.

| | What | Placeholder now | Status |
|---|---|---|---|
| 1 | Phone, and is it the same number on WhatsApp? | `01700-000000` | ❓ |
| 2 | Email for customers | `hello@daamkoto.com` | ❓ |
| 3 | Studio / pickup address (or only "Chittagong", or none) | GEC Circle, Chittagong | ❓ |
| 4 | Hours she answers messages / calls | Sat–Thu, 10am – 8pm | ❓ |
| 5 | Facebook page | facebook.com/daamkoto001 | ✅ real |
| 6 | Instagram | instagram.com/daamkotoofficial | ✅ real |
| 7 | Messenger works on that page (m.me/daamkoto001)? | m.me/daamkoto001 | ❓ check |

## Delivery

| | What | Placeholder now (where) | Status |
|---|---|---|---|
| 8 | ৳70 for the **whole Chittagong district**, or only the city? | ৳70 district-wide (shipping zones, everywhere) | ❓ |
| 9 | Delivery days | 1–3 days Chittagong district, 3–7 elsewhere (home, product, checkout, thank-you, contact, policy). Her Facebook posts say 15–25 days; stock is ready now (Sakif, 8 Dec), terms unchanged for now. 15 Dec: the posts for the five new ones say 15 (Navy, Kaftan), 15–20 (Midnight), 20–25 (Olive, White): **are these five in stock too, or made to order?** | ❓ |
| 10 | How soon an order is sent out | "within 24 hours" (Delivery policy) | ❓ |
| 11 | Courier she uses (Pathao, Steadfast, RedX…) | "our courier" (Delivery and Privacy policies) | ❓ |
| 12 | Does the rider call before coming? Does she call/SMS to confirm orders, or send tracking? | "The rider calls you before coming" (Delivery policy); no confirmation call promised anywhere | ❓ |

## Payment

| | What | Placeholder now | Status |
|---|---|---|---|
| 13 | **bKash PGW API credentials** (App Key, App Secret, Username, Password; sandbox first). She applies at bkash.com/en/business → Online Business → Sign Up (NID, trade licence, bank account, website address), then the Merchant Integration Portal gives sandbox keys. Also: bKash direct or SSLCOMMERZ (cards + Nagad too, money to the bank, needs TIN / VAT / DBID)? Ask bKash's fee | bKash not on the site yet (Day 14); policies say COD only | ❓ ask now, slow |
| 14 | Partial advance for far districts (e.g. delivery fee by bKash first)? | none | ❓ |

## Exchange and returns

| | What | Placeholder now (where) | Status |
|---|---|---|---|
| 15 | How many days to ask for an exchange | 3 days (home hero, product page, Return policy) | ❓ confirm |
| 16 | Conditions | unworn, unwashed, tags on (product page, Return policy) | ❓ confirm |
| 17 | Exchange only, or refunds too? How are refunds paid, how fast? | refunds only for damaged/wrong items, by bKash in 3–5 working days (Return policy) | ❓ |
| 18 | Who pays delivery for an exchange (size swap vs her mistake) | customer for a size swap, shop for a wrong/damaged item | ❓ |
| 19 | Items she won't take back (sale, homewear, altered…) | "Final sale" and altered items | ❓ |

## Products and content

| | What | Placeholder now (where) | Status |
|---|---|---|---|
| 20 | Real product photos + descriptions | 13 real products added (Day 9: 8, part 2: 5); 14 demo products (`dk-demo`) still there; send the rest the same way (photos + post) | ❓ the rest |
| 20a | Model photos: are they hers to use? Navy, White and Kaftan's look like other brands' shoots | second photo on those products | ❓ confirm |
| 20b | Kaftan sleeve: her post says 21 inches, the photos show a short, wide sleeve | 21 (Size guide) | ❓ confirm |
| 21 | Size guide measurements (per category if they differ) | from her posts, per product (Day 9: Size guide tab) | ✅ 8 Dec |
| 21a | "Body 32–54" is the chest in inches? | product page says "Chest, inches" | ❓ confirm |
| 22 | Midi dress: Fusion or its own Dress category? Dupattas: a category? | not in the tree; she can add them herself now on **Categories** (Day 13) | ❓ |
| 23 | What should "Sale" show? | links to the whole shop | ❓ |
| 24 | Reviews: wanted? | hidden until a product has one | ❓ |
| 25 | Real customer messages she has permission to use | 3 invented ones (home page) | ❓ |
| 26 | Packaging photo | none | ❓ optional |
| 27 | About page facts (2020, one machine, 500+ customers, 64 districts, dupattas) | — | ✅ confirmed 8 Dec |
| 28 | About photo | Unsplash clothes rail | ✅ keep (Sakif) |

## Business and launch

| | What | Placeholder now | Status |
|---|---|---|---|
| 29 | Business name as on the trade licence (for Terms) | "Daam Koto" | ❓ |
| 30 | Domain + hosting in **her** name: ExonHost **Standard, 1 year** (or Starter), server BDIX / Singapore, `daamkotobd.com`. Buy now: test copy to show her + needed for bKash | LocalWP only (Live Link to show her) | ❓ asked 10 Dec |
| 31 | Email address the shop's order emails come from | WordPress default | ❓ |
| 32 | How fast she answers a privacy request (see / correct / delete details) | 48 hours (Privacy policy) | ❓ |

## Before handover (not questions, jobs)

- Replace every ❓ above, then search for `dk-ph` (command at the top) and for `PLACEHOLDER` in the theme.
- `wp eval-file ../../scripts/remove-demo.php` (demo products and sketch images).
- Make her **Shop manager** account (Users → Add New, her email), show her the Dashboard (Day 12).
- Ask her for **stock counts** per size for products already made, or leave "Count stock" off for made-to-order pieces.
