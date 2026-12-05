# Day 4: homepage fixes, then the Shop page (5–6 Dec 2026)

## Homepage fixes (v1, v2)

| Point | Result |
|---|---|
| "Sizes L–XXL" | Data + code. `pa_size` terms were alphabetical; set to **Custom ordering** (S, M, L, XL, XXL) in Products → Attributes. `get_variation_attributes()` ignores that order (checked with `wp eval`), so the size line now uses `wc_get_product_terms()`, in the shared helper `dk_size_range()` (functions.php). The product page's size buttons have the same problem: Day 5. |
| Blue scroll-to-top | Astra's `#ast-scroll-top`, now amber in `site.css`. |
| Footer dead links | "Women", "Size guide", "Track order" removed (all went to the shop or Contact). "New arrivals" opens the shop sorted newest first. |
| Message names at different heights | Pinned to the bottom of each column; 🧡 removed from the replies (it vanished on amber). |

Windows note: Site Shell is `cmd.exe`. Single quotes don't group, and `>` (in `->`) redirects. Use double quotes
outside, single inside: `wp eval "print_r(wc_get_product(86)->get_variation_attributes());"`.

## Categories (the client's list)

```
Ethnic    → Three-piece set · Two-piece / Co-ords · Single kurti
Fusion    → Skirt set · Shrug · Shirt · Top · Pants
Saree
Homewear
```

Set by `scripts/day04-shop-data.php`. The 4 real products move in (Hand Block Print Kurta and Casual Kurti →
Single kurti, Flowy Palazzo Set → Two-piece / Co-ords, **Embroidered Midi Dress → Fusion**, as there's no dress
category: ask the client). The 6 old categories are deleted; their photos become the new categories' photos. The
dupatta photo is unused (no dupatta category).

## Placeholders and demo products

- **Tailor's-sketch placeholders** (`scripts/demo-images/`, drawn in code: garment line drawings on cream pattern
  paper, dashed stitching, "PATTERN NO."). For categories with no photo yet: Saree, Homewear, Skirt set, Shrug,
  Top, Pants. Not AI images; obviously not product photos. They stay after the demo products go, until real
  photos arrive. The homepage hero skips them (photos only).
- **14 demo products** (tag `dk-demo`, SKU `dk-demo-01…14`), so every state of the page shows: two on sale, one
  sold out, a mix of new (< 30 days) and older, sarees as one-size simple products. 18 products in all = 2 pages.
  **Before launch:** `wp eval-file ../../scripts/remove-demo.php`.
- Default sort is now **Newest** (`woocommerce_default_catalog_orderby = date`).

## The Shop page

Shown as a mockup with the real photos before building (desktop + phone), approved.

```
Home · Shop
All clothes  18 pieces
All  Ethnic  Fusion  Saree  Homewear          ← tabs; subcategory pills under a category
দাম কতো?  [Under ৳1,000 8] [৳1,000–2,000 7] [Over ৳2,000 3]   ← paper price tags
SIZE  S M L XL XXL        SORT [Newest ▾]
[card] [card] [card] [card]                   ← 4 / 3 / 2 columns, 12 a page
1 2 Next
```

- **The one bold idea:** the brand's question as the price filter, answered by three paper price tags (the hero's
  tag, lying sideways). Counts are for the current category and size; empty bands hide. Chosen tag turns amber.
- **Cards** speak the homepage's New arrivals language: no box, photo, name, price in Playfair, then
  "Subcategory · S–XXL". Sale shows the saving in taka ("৳460 off") and the old price struck through; "New" only
  < 30 days (the old template said 30 × 7 = 210 days, so everything was New); sold out goes grey with a band.
- **Removed:** the 300px hero banner ("Premium handcrafted pieces…"), the sidebar, the WooCommerce price-slider
  widget, the "View Product" overlay, the trust banner (four identical ✦ items; it also claimed Nagad, and "3-day
  return" where the hero says exchange).
- **Fixed:** sorting on a category page went back to the whole shop and dropped the filters (now a GET form that
  keeps them); categories with 0 products are hidden; sizes come from the `pa_size` terms in their custom order.
- **Empty states:** "Nothing matches these filters" + Clear filters; "Nothing here yet" + the other categories.
- Filters are WooCommerce's own query args (`min_price`/`max_price`, `filter_pa_size`, `orderby`), so the main
  query does the filtering. Price counts read `wc_product_meta_lookup`, the table WooCommerce filters on.
- Files: `archive-product.php` (rewritten), new `assets/shop.css` (`.dk-sp-*`, loaded only on shop, category,
  tag and product-search pages), helpers in `functions.php` (`dk_is_shop_page`, `dk_size_range`, `dk_sp_url`,
  `dk_sp_cat_count`, `dk_sp_price_bands`, `dk_sp_card`), 12 products a page.

## Also changed

- **Homepage categories:** 4 top-level tiles (Ethnic, Fusion, Saree, Homewear) in one row; 2×2 on tablets.
- **Homepage hero line:** "Three-pieces, kurtis, co-ords, sarees and homewear, made in Chittagong and delivered
  anywhere in Bangladesh." (dupattas were listed; there's no dupatta category). Approve with the client.
- **Homepage New arrivals:** a variable product on sale crashed `number_format('')` on PHP 8 (the parent has no
  sale price). Now uses the lowest variation price.
- **Footer logo** was 240px tall on WooCommerce pages (`.woocommerce img { height: auto }` beat our 84px): fixed
  with `!important`.

## After the first run (v4)

- The script ran cleanly on Sakif's machine (9 sketches, 12 categories, 4 products moved, 6 old categories
  deleted, 14 demo products). Price filter + "Highest price" sort checked on desktop.
- **Price band no longer follows you into another category** (Under ৳1,000 → Three-piece set gave an empty page).
  Category tabs and pills keep size and sort, drop the price band.
- **Phone:** the sort menu cut off "Price: high to low". Labels are now Newest / Lowest price / Highest price and
  the menu sizes to its text.
- The backup was taken after the script (`after-day04.sql`), not before: the 6 old categories can't be restored
  from it (nothing else was lost).

## Checked

`php -l` on every PHP file; the mockup re-rendered with the final `shop.css` at 1342 and 390 wide. **Not run
here:** WordPress isn't installable in Claude's workspace, so the scripts and the template were first run on
Sakif's machine (results below).

## Open

- Ask the client: Embroidered Midi Dress (Fusion, or a Dress category?); dupattas (sold or not?); the hero line.
- Day 5: the product page's size buttons use `get_variation_attributes()` (L, M, S order).
