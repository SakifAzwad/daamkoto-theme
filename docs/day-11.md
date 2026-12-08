# Day 11: wishlist + live search (9 Dec 2026)

Next item in the agreed order (backlog, 8 Dec). Mockup approved, built.

## Wishlist

- **Hearts** on every card: shop, categories, search results, More like this (`dk_sp_card()`), the home
  page's New arrivals (wrapped in `.dk-wl-wrap`, the heart outside the link), and a square heart next to
  Add to cart (sold out: a "Save for later" button). Tap: amber, a small pop.
- **No account needed.** The list is the cookie `dk_wl` ("12.34.56", newest first, 60 at most), read and
  written by slider.js, so cached pages still show the right hearts and count.
- **Logged in:** also the user meta `_dk_wishlist`. Each change is saved (admin-ajax `dk_wl_save`, nonce only
  on logged-in pages); on log in the browser's hearts join the account's; sign-up (My account or checkout)
  keeps them; every logged-in page puts the account's list back in the cookie (another phone may have changed
  it); log out clears it from the browser.
- **Header:** a heart with the count (desktop and phone), hidden at 0.
- **Wishlist page** `/wishlist/` (`page-wishlist.php`, made by `scripts/day11-wishlist.php`): the shop's cards
  with ✕ to remove (the count follows, empty → "Nothing saved yet" + Shop the collection). Guests see "Saved on
  this browser. Log in to keep your wishlist on every device." **Never cached** (DONOTCACHEPAGE, LiteSpeed's
  no-cache action, no-store headers). Also in the My account menu (Overview · Orders · Wishlist · Address ·
  Details · Log out).

## Live search

- **Header:** a search box on the left (desktop), a search icon on phones. Phone header: search · heart ·
  account · bag · menu.
- **Panel** (`#dkSearch`, printed once in the footer): big input, with nothing typed the categories (with
  counts), New arrivals and the 4 newest pieces ("Just in").
- From the 2nd letter, 180 ms after the last key: up to 6 pieces from `/wp-json/dk/v1/search?q=` (photo, name
  with the typed words in amber, category, "From ৳1,050", sold-out marked) and the matching categories.
  "See all N results" / Enter → WooCommerce's own results page (`?s=…&post_type=product`, the shop template;
  one result goes straight to the product, WooCommerce's default). ↑ ↓ + Enter opens a piece; Esc, ✕ or a
  click outside closes; the page doesn't scroll behind it. Last 30 searches kept in memory.
- Searches title, description and short description (WordPress search), hides products marked
  "Hidden from search".

## Files

- `functions.php` → WISHLIST + LIVE SEARCH (helpers, cookie/meta sync, AJAX, REST route, footer panel);
  `dk_sp_card($product, $remove)`; header (`dk_search_button()`, `dk_wishlist_icon()`); `dkSite` for JS;
  shop.css also on the wishlist page; Wishlist in the account menu.
- `slider.js`: new sections WISHLIST and SEARCH (before PAGE LOADER).
- `site.css`: header search, heart buttons, search panel. `product.css`: the square heart; phones keep
  qty + button + heart on one row. `shop.css`: wishlist page.
- `front-page.php`, `single-product.php`: the hearts. `page-wishlist.php`. `scripts/day11-wishlist.php`.

## Checked

On the test WordPress (WooCommerce 11.3.1), desktop 1280 px and phone 390 px: hearts on shop / product /
home; count; survive reload; wishlist page (no-store header, remove, count); search: defaults, "set" (5 pieces,
highlight), ↑ ↓ Enter opens the second, "eth" (category), "zzzq" (nothing), Esc, Enter → results page;
log in merges the browser's hearts into the account; a logged-in heart saves to the account; the account
menu shows Wishlist; log out clears the browser's list. No JS errors, no PHP notices.
