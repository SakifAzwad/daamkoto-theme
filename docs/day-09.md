# Day 9: the first real products (8 Dec 2026)

The client sent 8 products (photos + her Facebook posts). Each one has two to four **price options**
(full set or single top, short or long, sleeve inner or not) and comes in **every body size 32–54**; sets add a
**pant S–XL**. Size never changes the price. Mockup approved, built. bKash moves to Day 10.

## How a product is set up

- **Price options are variations**, one per price: `pa_set` (Full set / Single top), `pa_length` (Short / Long),
  `pa_sleeve-inner` (No / With sleeve inner). A set has 2 variations (Dark Set 4) instead of 12 × 5 = 60.
- **Sizes are not variations.** `pa_body` (Body size, 32–54 even) and `pa_pant` (Pant size, S–XL; each term's
  description is its waist, `26–30` …) are plain attributes the client ticks per product. Untick a size and it
  disappears from the page.
- A variation's **"Comes with a pant"** box (Variations tab, meta `_dk_has_pant`) decides whether the pant row
  shows.
- **Size guide numbers:** a new **Size guide** tab in Product data (sleeve, top length, pant length; meta
  `_dk_sg_*`). Chest comes from the body sizes, waists from the pant terms. Replaces the invented table.
- Stock is ready: no stock counts, everything in stock. Delivery and exchange lines unchanged (Sakif).

## Product page (`single-product.php`, `product.css`, slider.js "PRODUCT PAGE")

- One row per variation attribute: boxes two across with the price under the name when prices tell them apart;
  the old `pa_size` (demo products) still shows as chips. Defaults from the product's default form values.
- **Body size** (6 a row, "Chest, inches · Size guide") and **Pant size** (4 across, the waist under each size,
  only while every possible variation comes with a pant). Picked box: cream, price in the tag's ink `#1E1A16`.
- The line above the button repeats the picks ("Full set · Body 38 · Pant M"); the button says what is missing
  ("Select body size"). The price tag follows the variation, or what every remaining option costs.
- All rows are inside the one form (`cart dk-cart-form`, never `variations_form`). slider.js: the old size
  handler was replaced in place, not appended.
- Size guide stays closed; its note is back: "Between two sizes? Take the larger one."

## Cart, checkout, order (`functions.php`, PRODUCT OPTIONS)

- Add to cart is refused without a body size (and a pant size when needed): `woocommerce_add_to_cart_validation`.
- The picks ride with the cart item (`dk_body`, `dk_pant`): a different size is a different line.
- Saved on the order line as **Body size** / **Pant size**: wp-admin order screen, emails, thank-you page.
- `dk_line_meta()` writes the cart, checkout and thank-you lines ("Full set · Body 38 · Pant M"). It also fixed
  the checkout showing a slug for a size.
- Shop cards: "Ethnic · 32–54" (`dk_size_range()` reads Body size first). The shop's S–XXL size chips only show
  sizes in use, so they disappear with the demo products.

## Products (`scripts/day09-products.php`)

Photos at `content/day09/` in the site folder (outside Git), 1600 px JPEGs converted from her HEIC files;
the hanger photo first, her model photo second.

| Product | Category | Options | Size guide (sleeve · length · pant) |
|---|---|---|---|
| Black Top | Fusion | Short ৳1,100 · Long ৳1,150 | 21 · Short 30 / Long 34 |
| Burgundy Top | Fusion | Short ৳1,150 · Long ৳1,200 | 21 · Short 28 / Long 34 |
| Butter Top | Fusion | Short ৳1,150 · Long ৳1,250 | 21 · Short 30 / Long 36 |
| Brown Mandarin Set | Fusion | Full set ৳1,450 · Single top ৳1,150 | 21 · 44 · 40 |
| Dark Set | Ethnic | Full set ৳1,850 / ৳1,900 · Single top ৳1,450 / ৳1,500 (no / with sleeve inner) | 21 · 34 · 39 |
| Flower Set | Ethnic | Full set ৳1,400 · Single top ৳1,050 | 21 · 38 · 39 |
| Jelly Set | Ethnic | Full set ৳1,450 · Single top ৳1,150 | 21 · 31–32 · 40 |
| Moss Set | Ethnic | Full set ৳1,500 · Single top ৳1,200 | 21 · 36 · 39 |

Names: the client's (Sakif). Text: rewritten from her posts, without delivery days or charges.
Safe to run twice (products by `_dk_key`, photos by `_dk_src`); a second run overwrites name, text, prices and
sizes edited in wp-admin.

## Checked

`php -l`, `node --check`. Run on a test WordPress with **WooCommerce 11.3.1** (the site's version): the script
twice (8 products, 18 variations, 33 photos, no duplicates); the product pages at 1280 px and 390 px (Flower,
Dark, Black); the shop; add to cart with and without a body size; cart and checkout lines; a COD order (order
line: Body size 40, Pant size L); the Size guide tab and "Comes with a pant" box in wp-admin. No PHP notices
from the theme.

# Part 2: five more products (15 Dec 2026)

She sent photos and post screenshots for five more. Sakif's split: Fusion: Navy Top, White Top, Kaftan Set. Ethnic:
Midnight Set, Olive Set. Added by `scripts/day09b-products.php`, photos in `content/day09b/` (outside Git).

| Product | Category | Options | Size guide (sleeve · length · pant) |
|---|---|---|---|
| Navy Top | Fusion | One price ৳1,150 | 21 · 35 |
| White Top | Fusion | Short ৳1,100 · Long ৳1,150 · Extra long ৳1,250 | 21 · Short 26 / Long 30 / Extra long 36 |
| Kaftan Set | Fusion | Full set ৳1,500 · Single kaftan ৳1,300 | 21 · 42 · 39 |
| Midnight Set | Ethnic | Full set ৳1,750 · Single top ৳1,500 | 21 · 35–36 · 40 |
| Olive Set | Ethnic | Full set ৳1,950 · 2-piece, no dupatta ৳1,650 | 21 · 42 · 39 |

- Saved through `dk_admin_save()` (her Add a product screen's own save), so they open and edit there. Stock not counted.
- **Olive:** both options come with the pant; the difference is the dupatta (90 inches), so the second box says so.
- New option names, ordered after the old ones: Length **Extra long**; Set **Single kaftan**, **2-piece, no dupatta**.
- Run twice: products already there are **left alone** (unlike part 1, which sets them again).
- Main photo: the full set where Full set is the default; her model photo second (Midnight and Olive have none).
- Her posts say 15 to 25 days for delivery; left out, as in part 1 (`client-info.md` row 9).

## Bug fixed: One price products couldn't be bought

Navy Top is the first real One price product (Day 12). Its hidden "Standard" row is picked but has an empty `data-sum`, and
slider.js (PRODUCT PAGE, `updateOptions()`) counted a picked row without a summary as missing: the button stayed on
"Select option" for ever. Any One price product made in her screen had it. Fixed in place: picked is picked, the summary
only decides whether there is something to say.

## Checked (part 2)

Test WordPress 7.1.5 + WooCommerce 11.3.1 (HPOS on): day09 script, then day09b twice; the five pages at 1280 and 390 px;
size guides; one order with all five (Kaftan both ways), cart to thank-you, ৳8,670 with delivery; Navy, White, Kaftan and
Olive opened and saved in her editor as a Shop manager with prices, options and pant boxes unchanged. No JS errors.
