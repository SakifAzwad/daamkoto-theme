# Day 13: her Orders, Customers, Promo codes, Shop settings and Categories (9–10 Dec 2026)

Part 1: Orders. Part 2: Customers. Part 3: Promo codes. Part 4: Shop settings (below). Day 13 is done.
Each mockup approved ("ok go for it" / "include free delivery why not"), then built.

## What she gets

**Orders** (menu, Dashboard button, phone tabs) opens her own screen, `admin.php?page=dk-orders`
(`inc/shop-orders.php`). WooCommerce's order screens and the links in the "New order" email send her account
here (`wc-orders`, `wc-orders&action=edit&id=N`, `edit.php?post_type=shop_order`, `post.php?post=N`).
Admins keep WooCommerce's screens, and get **Daam Koto → Orders** too, with an "Open in WooCommerce" link
on each order for anything her screen doesn't do (editing items, refunds).

### The list

- Tabs: **New** (on hold + processing) · **On the way** (`wc-shipped`) · **Delivered** (completed) ·
  **Cancelled** (cancelled + failed + refunded) · **All** (also unpaid / pending). Each with a count. The menu
  shows the New count in an amber badge. WooCommerce's **checkout drafts never show** (left over from Day 12).
- A line under the title: "4 new to send. The oldest came in yesterday at 5:22 am." (per tab).
- **Search** by order number (`81`, `#81`), phone (any way: `01812-345678`, `+8801812345678`, part of it),
  name or email. `dk_ord_search_ids()` reads the billing details directly (HPOS `wc_order_addresses`, or post
  meta without HPOS); WooCommerce's own HPOS search can't find names without MySQL full-text, so it isn't used.
- Grouped by day (Today, Yesterday, "Mon, 7 Dec"), 20 a page, Newer / Older.
- Each row: number + time, name, phone, district; the first piece with its option and sizes (and "+ 1 more"),
  the customer's checkout note (short); total + how it's paid; **WhatsApp**, **Call**, and the next step:
  **On the way** (New) or **Delivered** (On the way). In All and in search results the status chip shows instead.
- **Tick several** → On the way (New tab) / Delivered (On the way tab), Print packing slips, Print invoices.
  The bulk bar is hidden on phones (no ticks there).

### One order (`&id=N`)

- Crumb, "Order #81" + chip, when + how it's paid.
- **Print invoice**, **Print packing slip**, **Copy for courier** (name, phone, address + district, cash to
  collect, order number in one block; works on http too).
- The **stitched road** (placed → on the way → delivered, with times) and one big button: **Mark as on the
  way** / **Mark as delivered**, with what email goes out. **Cancel this order** asks first ("Its stock goes
  back"). A cancelled or failed order shows why and **Back to New** (asks first; stock is taken again).
- **What to pack:** photo, piece, option, sizes as dark labels, qty, price; pieces, promo code, delivery,
  total; **"Courier collects on delivery ৳X"** for cash on delivery.
- **Customer:** name, "8th order · ৳12,710 so far" (links to a search by phone until the Customers page
  exists), phone big, Call + WhatsApp, address, email.
- **Notes:** the customer's checkout note, the order's history (WooCommerce notes, oldest first), her own
  notes marked "only you", and a box to add one (private note).
- Phone: customer card first; Call · WhatsApp · the next step pinned at the bottom.

### Invoice and packing slip (`&print=invoice|slip&ids=1,2,3`)

Own page, no wp-admin around it, prints itself on open (and a Print button). One order per A4 page
(`assets/print.css`, `.dk-pr-*`): logo machine + name, number, date, to / from (from `dk_contact()`, so the
placeholders show until her details arrive), pieces with sizes. Invoice: prices, totals, "Cash on delivery:
pay ৳X when it arrives" / "Paid…". Packing slip: sizes big, a box to tick per piece, the customer's note,
**Collect on delivery ৳X** in a box.

## Decisions

- **WhatsApp** opens with "Hi Nusrat, this is Daam Koto about your order #81." (English, `dk_ord_whatsapp()`).
  Sakif didn't pick; easy to change, or to move to Shop settings.
- **No courier tracking number** on "On the way" (not asked for yet).
- **Cash on delivery counts as unpaid until Delivered** (`dk_ord_is_paid()`): WooCommerce stamps a paid date
  when a COD order reaches Processing (master doc Bug 9), so the paid date isn't used for COD.
- Status changes go through `$order->update_status()`: the On the way / Delivered emails and the stock
  (`inc/stock.php`) work exactly as from WooCommerce's screen. Cancel doesn't email the customer (WooCommerce's
  Cancelled email goes to the shop only).
- Her notes are WooCommerce private order notes, so they also show in WooCommerce's order screen.

## Also (left from Day 12)

- Her editor, section 5: "+ Add another kind of top" sits under the stock tables now, outside the sideways
  scroller (`.dk-adm-stockbox` wraps both; `.dk-adm-stockwrap` only scrolls).
- Phone tabs strip no longer sticks out 10 px on the right (page scrolled sideways on every her-admin page).

## Files

- `inc/shop-orders.php` (new): tabs, search, list, one order, actions (`dk_orders_load()`), print.
- `inc/shop-admin.php`: menu (no WooCommerce Orders item for her; `dk-orders` kept), `dk_is_dk_admin_page()`,
  phone tabs and Dashboard links → her Orders; section 5 markup.
- `functions.php`: `require_once` of `inc/shop-orders.php`.
- `assets/admin.css`: Orders styles, menu badge, phone fixes, `.dk-adm-stockbox`.
- `assets/admin.js`: section 2 ORDERS (bulk ticks, "are you sure?", Copy for courier); section 1 unchanged.
- `assets/print.css` (new).
- No script to run, nothing in the database changes.

## Checked

Test WordPress 7.1.5 + WooCommerce 11.3.1 (SQLite), HPOS on (and search with HPOS off), the 8 real products,
42 test orders in every status + a checkout draft, as a Shop manager and as an admin:
- Login → Dashboard; menu Dashboard · Add a product · My products · Orders (badge); WooCommerce order URLs
  redirect to hers; admin keeps WooCommerce's list and gets Daam Koto → Orders.
- Row On the way (status, `_dk_shipped_at`, email attempted), Delivered, bulk On the way ×2, cancel (stock body 50
  and pant XL back to 3) and Back to New (taken again), note added ("only you"), Copy for courier.
- Search: number, `#82`, `01812-345678`, `+8801812345678`, name, email; nothing found. Draft not in All.
- Invoice and slips for 1 and 2 orders. Desktop 1366 / 1480 px, phone 390 px (no sideways scroll). `php -l`,
  `node --check`, no JS errors, no PHP notices from the theme.

# Part 2: Customers

**Customers** (menu after Orders, phone tabs; admins: Daam Koto → Customers), `admin.php?page=dk-customers`
(`inc/shop-customers.php`).

## Who is a customer

Anyone who has ordered, guests included (checkout drafts and trashed orders don't count). **One person = one
phone number** (01XXXXXXXXX; without a phone, the email). A shop account joins its orders even when she typed
another phone. Name, phone, email and address come from her latest order; search looks at every phone and
email she has used. "Came back" = 2 or more orders that weren't cancelled / failed / refunded.

Built from the orders once and kept in the transient `dk_customers_v2` (a day), thrown away whenever an order
is created, changed, trashed or deleted. Fine for thousands of orders; if the shop ever grows far past that,
move it to a table.

## The list

- Line: "13 people have ordered. 6 came back for more."
- Tabs **All** · **Came back** · **With an account** (counts).
- Search: name, phone (any way, part of it), email. Sort: last order first · spent most · most orders · newest
  customer (the menu applies at once).
- Row: letter avatar, name + **Came back** / **New** + **Account** tags, phone; district; orders; spent; last
  order; WhatsApp · Call. 30 a page.
- **Download list (CSV)**: name, phone, phone (international, +880… for Facebook audiences / SMS), email,
  district, address, orders, spent, first and last order, has an account. UTF-8 with BOM so Excel keeps Bengali
  names. Not on phones.

## One customer (`&c=01812345678`)

- Customer since, has an account / orders as a guest; WhatsApp ("Hi Nusrat, this is Daam Koto.") and Call.
- Orders (cancelled ones not counted, shown underneath), spent (cancelled orders not counted), average order,
  last order.
- Her orders, newest first (6, then Show all), each opens the order.
- **Sizes she orders** (body and pant, with how many), from orders that weren't cancelled.
- Phone, email, last delivered to; admins also see the account login.
- **Note about her**, only the shop sees it (option `dk_customer_notes`, by customer key; guests too).
- Phone: WhatsApp · Call · Last order pinned at the bottom.

The order page's "8th order · ৳12,710 so far" now opens her customer page.

## Files (part 2)

- `inc/shop-customers.php` (new); `functions.php` (`require_once`); `inc/shop-admin.php` (menu keep list,
  her-page check, phone tabs); `inc/shop-orders.php` (customer link); `assets/admin.css` (Customers);
  `assets/admin.js` (section 2 also on Customers: sort menu). No script to run.

## Checked (part 2)

Same test site, plus an account (Nusrat) with an order on a second phone: one person, 9 orders. As the Shop
manager: menu, list, tabs (13 / 6 / 1), search `01812`, `+880 1812`, `jahan`, `farzana@`, nothing; sort by
spent; CSV download (Bengali-safe, +880 numbers); note saved; order page → customer page. Desktop 1366 px, phone
390 px (no sideways scroll), no JS errors, no PHP notices from the theme.

## v3 (9 Dec)

Customers list headings sat to the right of their columns (each row is its own grid and the header row has no
buttons, so its `auto` last column was narrower). The button column is a fixed 92 px now, and the District /
Last order headings hide with their columns under 960 px. Checked at 900, 1288 and 1366 px: headings and values
start at the same x.

# Part 3: Promo codes

**Promo codes** (menu after Customers, phone tabs; admins: Daam Koto → Promo codes), `admin.php?page=dk-promos`
(`inc/shop-promos.php`). Plain WooCommerce coupons underneath: the bag's "Have a promo code?" and checkout already
take them, the order and thank-you show them. Nothing on the shop side changed except the two below.

## Decision: free delivery as a code

Sakif (9 Dec): "include free delivery why not". The master doc's "No free-delivery offer" means no automatic free
delivery for everyone; a **Free delivery code** she makes herself is allowed. WooCommerce's own "free shipping"
flag needs a Free shipping method in each zone (the shop has flat ৳70 / ৳150 only), so `dk_promo_free_rates()`
makes every delivery rate ৳0 while such a code is applied and keeps the old charge on the order's delivery line
(`_dk_was`, hidden) so the list can say how much it gave.

## The list

- Each code is the **paper hang tag** (code, what it gives, what on), then its rules, "14 used · ৳4,210 given ·
  last used today" (orders on hold / processing / on the way / delivered; transient `dk_promo_stats`, rebuilt on
  any order change), an **On/Off** switch (On = published, Off = draft: WooCommerce ignores drafts), Edit, Copy code.
- Tabs **Running** · **Ended** (past its end date, or uses ran out). Off codes are grey.
- Messages: "EID10 is saved and on. Customers can use it now." etc.

## New / edit (`&edit=new`, `&edit=ID`)

- **Code**: capitals, digits and hyphens only (typed in lower case → upper), up to 30; **Make one up** (EID10,
  WELCOME15, FREEDEL…). Same code twice (on or off) is refused in words.
- **What it gives**: % off (≤ 100) · ৳ off · Free delivery; **on** the whole order, one category, or some pieces
  (her real products, demo ones left out).
- **Rules** (optional): order at least ৳X (`minimum_amount`), ends on a date (works through that whole day:
  saved as 23:59:59 local), uses in total, each customer once / any number (once is the default, by account or
  email), only one customer by **phone** (`_dk_only`) or **email** (WooCommerce's email restriction).
- **How it looks**: the tag, a sample bag (pieces, promo, delivery, total), and the line to post ("Use EID10 for
  10% off orders of ৳2,000 or more, till 31 Dec.") with Copy. All live as she types.
- Save and turn on / Save, keep off (editing an On code: Save / Save and turn off) / Delete this code (asks; trash).
- Every code is "individual use" (one code per order).

## Shop side

- Phone-only codes: checked at checkout against the phone she types (`woocommerce_after_checkout_validation`);
  a wrong phone takes the code off with "Promo code NUSRAT200 is for one customer and doesn’t match this phone
  number. We took it off." Logged-in customers with a saved phone are refused in the bag already.
- Two WooCommerce messages in plain words: "ZZZ isn’t a promo code we have. Check the spelling." and
  "EID10 has ended."

## Files (part 3)

- `inc/shop-promos.php` (new); `functions.php` (`require_once`); `inc/shop-admin.php` (menu keep list, her-page
  check, phone tabs); `assets/admin.css` (`.dk-pc-*`, `[hidden]`, link buttons); `assets/admin.js` (copy buttons
  keep their own label; section 3 PROMO CODE FORM). No script to run.

## Checked (part 3)

As the Shop manager: empty list; made EID10 (10%, ৳2,000+, ends 31 Dec), FREEDEL (free delivery, ৳3,000+, kept off),
NUSRAT200 (৳200 off Ethnic, one phone, 1 use); refused: the same code again (her other fields kept), 150%, a bad
phone; turned FREEDEL on; Copy code; edit shows the saved values. A real cart (2 then 3 × Dark Set, ৳3,700):
EID10 −৳370; FREEDEL delivery ৳70 → ৳0; NUSRAT200 −৳200; FREEDEL while off refused; unknown code message; phone
rule wrong / right; an order with FREEDEL to Dhaka saved delivery ৳0 with `_dk_was` 150 and the list shows
"1 used · ৳150 given". Desktop 1366 px, phone 390 px, no JS errors, no PHP notices from the theme.

# Part 4: Shop settings (10 Dec)

**Shop settings** (menu after Promo codes, phone tabs; admins: Daam Koto → Shop settings), `admin.php?page=dk-settings`
(`inc/shop-settings.php`, loaded first among `inc/`). Sakif asked to check what else belongs there; mockup v2 added
Taking orders, Exchange, Invoices and emails, Stock and Messenger; approved "ok go for it". TikTok was in v5 and
removed the same night (Sakif: "remove tiktok from the settings", v6).

## Where the values live

- Option **`dk_shop`** (`dk_shop()`, defaults = the old placeholders, so nothing changes until she saves): open,
  closed message, open again on, announcement on / text / link, phone, WhatsApp (same as phone), email, hours,
  studio, Facebook, Instagram, Messenger, delivery days per zone, exchange days + condition, business name,
  running-low level.
- **Delivery charges are saved into WooCommerce's two zones** (the flat rates of "Chittagong district" BD-10 and
  "Bangladesh"), so checkout and the text always agree. `dk_delivery()` reads them back.
- **New order emails go to** = the recipient of WooCommerce's New, Cancelled and Failed order emails.
  **Emails to customers are signed** = `woocommerce_email_from_name`.

## What reads them (no more typed-in numbers)

- `dk_contact()` (functions.php) now builds from `dk_shop()`: Contact page, footer (Facebook, Instagram,
  WhatsApp), thank-you, policies' Questions box, Track your order, invoice / packing slip (business name).
  Contact page: no studio → "Chittagong, Bangladesh" and no map link; no Messenger → that way is hidden.
- `dk_delivery_text()` / `dk_delivery_html()`: announcement bar default, bag note, product page, About, Contact,
  home page packaging tag, thank-you steps.
- `dk_exchange()`: home hero note, product page, bag.
- `dk_low_at()`: Dashboard "Running low" lists sizes with 1…N left and shows the real number ("2 left").

## Closed for orders

`dk_shop_open()`: off = closed; with an "open again on" date it opens by itself that day (no cron: checked on read).
While closed: the announcement bar shows her message (black on cream), the product page shows it instead of the
options and Add to bag (Save for later stays), the phone bar says "Closed for now", add to cart is refused with
her message, checkout refuses and shows it on top. Every one of her screens shows "Your shop is closed for
orders … Open it now" (one tap, nonce).

## The page

Jump buttons to each section; sections Taking orders · Announcement bar (on/off, text, opens nothing / the shop /
a category / a product) · How customers reach you · Delivery charges (charge + days per zone) · Exchange ·
Invoices and emails · Stock; a sticky "Where it shows" column that updates as she types (bar, product page
delivery, exchange line, contact block); Save settings (pinned at the bottom on phones). Errors in words, nothing
saved, her typing kept: a phone that isn't a BD mobile, a Facebook / Instagram / Messenger link on the
wrong site, a missing charge or days, exchange days outside 1–60, a bad order email. Changing delivery or
exchange adds "update the words in your Delivery policy / Return and exchange policy too" with an Edit link.

## Also

- Her promo form and this form load their script even when a save fails (before, the promo form lost its live
  preview after an error).
- Checked checkboxes on her screens are amber, not wp-admin blue.

## Files (part 4)

`inc/shop-settings.php` (new); `functions.php` (require first, announcement bar, bag note + exchange, thank-you
days, `dk_contact()`); `front-page.php`, `single-product.php` (facts, closed state, phone bar), `page-about-us.php`,
`page-contact-us.php`, `footer.php`; `inc/shop-admin.php` (menu, tabs + closed line, running low); `inc/shop-orders.php`
(business name on the invoice); `inc/shop-promos.php` (script on error); `assets/admin.css`, `assets/admin.js`
(section 4 SHOP SETTINGS), `assets/site.css` (bar link + closed), `assets/product.css` (`.dk-pp-closed`).
No script to run: until she saves, every page reads the same as before.

## Checked (part 4)

As the Shop manager: menu (7 items), page, refused a bad phone (her typing kept) and a twitter.com Facebook link;
saved phone, email, no studio, an announcement linked to the shop, Chittagong ৳80, rest 3–6 days, exchange
5 days, business name, order email, running low 3 → option saved, the zone's flat rate is ৳80, New and Cancelled
order recipients changed, bag / contact / home texts and the bar read the new values, reminders link to both
policies' Edit screens. Closed: her line on Orders too, the bar and product page show the message, add to cart and
checkout refused, "Open it now" works; open-again today = open, in 3 days = closed. Live preview after a failed
save. Admin: Daam Koto → Shop settings. 1366 px and 390 px, no JS errors, no PHP notices from the theme.

## v7 (10 Dec): plain words on Shop settings

Sakif: "why this 'you'll get a reminder' in here. my client not gonna understand". Every hint on the page read again as
she would:
- Under Delivery: "The new charge is used at checkout and everywhere the shop mentions delivery. Your Delivery policy
  page doesn't change by itself. **Change it**" (straight to the page's editor). Under Exchange: the policy line only
  (the heading already says where it shows).
- After a save that changed delivery or exchange: "Your Delivery policy page still has the old delivery details.
  **Change it now**".
- "Empty = the delivery line" → "Keep it short. Leave it empty to show your delivery charges."; "(empty = not shown)"
  → "(leave empty to hide it)"; "(optional, opens by itself)" → "(optional: the shop opens by itself on this day)";
  the Taking orders hint, the business-name note and the Delivery heading note reworded the same way.

## v8 (10 Dec): found while filming the demo video

- **Phones: "+ New promo code" was hidden.** The phone rule meant for the Customers "Download list (CSV)" button hid
  every button in a page head (`.dk-adm-headrow .dk-adm-btn`); now only on Customers (`.dk-adm-custpage …`).
- Thank-you page: the promo code shows in capitals ("Promo EID10"), like the bag and her screens.

Demo video (10 Dec): `Daam Koto website demo.mp4`, 3:10, 1080×1920, no sound, filmed by Claude in its test copy
(sketch images, stand-in Astra header): home → shop → search → product (options, sizes, wishlist, add to bag) →
bag with EID10 → checkout (Chattogram, ৳70) → thank-you → Track your order → wishlist; then her login → Dashboard →
Orders (the new order, copy for courier, On the way, packing slip) → Customers → Promo codes (a free-delivery code) →
Add a product → Shop settings. Sent to the client with the Live Link.

# Part 5: Categories (10 Dec, v9)

Sakif: "what if the client wants to add or delete or edit or change the categories", then "include what should be there
just like in wp admin / woocommerce". `admin.php?page=dk-cats` (`inc/shop-cats.php`), in her menu after My products.
WooCommerce's own product categories underneath, so the shop, the product form and promo codes need nothing new.

## Everything wp-admin's Products → Categories does, in her words

| wp-admin / WooCommerce | Hers |
|---|---|
| Name | Name |
| Parent category | **Where it goes**: Main category, or Inside {a main one}. Two levels only, like the product form (category + "Kind"). A main category that has sub-categories stays main. |
| Thumbnail | **Picture** (its tile on your home page), main categories only. WordPress media window; Remove picture. No picture: the tile uses the newest piece's photo (`dk_cat_picture()`, also used by `front-page.php`). |
| Description | **A line about it**: now shown under the title on its shop page (`archive-product.php`, `.dk-sp-desc` in `shop.css`). |
| Slug | **Web address** (optional; empty = from the name, kept on edit). Shows the current link and warns that changing it breaks shared links. |
| Drag to reorder (WooCommerce) | **↑ ↓** on each main category (home tiles, shop tabs, search panel) and on sub-categories in the panel (the buttons under a shop tab). Saves WooCommerce's `order` term meta, 1..n. |
| Count | Pieces in the shop (published, sub-categories included: `dk_sp_cat_count()`). "the shop hides it until it has one" at 0; past the 6th: "not on the home page". **See its pieces** opens My products filtered (`&cat=ID`, sub-categories included). |
| View | View in the shop ↗ |
| Delete | **Delete** asks where its pieces and sub-categories go (another main category; a sub-category can also go into another one's sub-category). |
| Make default | Not offered: "Uncategorized" stays WooCommerce's hidden default and is never listed or editable. |
| Display type | Left out: our shop template ignores it. |

## Delete, carefully
- Its pieces (any status) get the chosen category added before the term goes, so none fall to Uncategorized.
- Its sub-categories move inside the chosen main category, at the end. One with the same name as a sub-category already
  there **joins it** (Ethnic › Top into Fusion › Top): its pieces and codes move, the duplicate is deleted.
- Promo codes for it work on the chosen category instead. With nothing to move (an empty category), a code that was only
  for it is **turned off**, never left on for the whole order. The announcement bar's link follows too (or goes to the shop).
- After any change: `wc_term_counts` cleared and `litespeed_purge_all` (the search panel lists categories on every page).

## Also
- New or moved categories go last in their place.
- Friendly errors: same name in the same place, a web address already used, nothing chosen for the pieces.
- Her account is sent here from `edit-tags.php` / `term.php?taxonomy=product_cat`.
- Product form: "Add or change ↗" next to Category (opens Categories in a new tab, so the product isn't lost).
- My products: `&cat=ID` filter with "Showing X only. Show all".
- Every select on her screens gets its arrow back (wp-admin's arrow was lost under our field background).
- Phone: tapping Edit shows the panel first.

## Files (part 5)
- New: `inc/shop-cats.php`.
- Changed: `functions.php` (require), `inc/shop-admin.php` (menu keep list, page check, tabs, My products `&cat=`, the
  link on the product form), `front-page.php` (tile picture fallback), `archive-product.php` (the line about it),
  `assets/admin.css` (`.dk-cg-*`, select arrow, phone rules), `assets/admin.js` (section 5), `assets/shop.css` (`.dk-sp-desc`).

## Checked (part 5)
Her account on the test copy, desktop and phone: list in order; add a main one (Dupattas) and a sub-category from the
chip (picture hidden for subs); same-name and same-web-address errors keep what she typed; ↑ ↓ on mains and on
sub-categories; Saree inside Ethnic and back; delete Ethnic → Fusion (4 pieces, sub-categories, NUSRAT200 now on Fusion,
announcement link moved); Ethnic › Top joined Fusion › Top with its piece; deleting empty Saree turned SAREE20 off;
category page shows the line; home tile without a picture shows the newest piece; wp-admin's category screen redirects
her; no PHP notices, no JS errors.

# v10: the password eye (10 Dec)

Sakif: the eye on Log in and Sign up sat on the field's top border. His console (real site, 425px): the button
was `top: 24px` with no transform, so WooCommerce's / Astra's own rules placed it and drew the eye (our old
`.dk-ac` rule lost on specificity); the test copy loads different parent CSS, so it looked right there.
Fix: the button and its eye are now ours entirely, in `site.css` (every password field: Log in, Sign up, Account
details, reset password, checkout's Create an account): forced placement (`html body .password-input
.show-password-input.show-password-input`, 48×48 at the field's right), our own eye drawn with a CSS mask (eye /
eye crossed out when `.display-password`), WooCommerce's `::after` turned off, text padded clear of it (checkout's
field rule included). **v10b:** the live CSS also pulls it back up with the newer `translate: 0 -50%` (a separate
property from `transform`, which is why the console showed `transform: none`), so after `top: 0` the button sat on the
top border; `translate`, `rotate` and `scale` are now forced to `none` too. Checked on the test copy at 1366 and 425px, before and after a click, and again with the
live site's rules forced in (`top: 50%` + `translate: 0 -50%`, a stray `::after`).

## Next

Day 13 is done (five parts). **Show the client** (master doc Part 9, including her admin on her phone), then Day 14 bKash when
the credentials arrive.
