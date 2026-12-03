# Day 3: the homepage hero

**Brief:** the client didn't like the left side of the hero. Sakif: make it look designed, not like a template;
keep the approved black + amber; no italics.

**Result:** a new hero (direction "A"), the rest of the homepage reworked around the same paper-tag idea,
readable secondary text across the site, and Bengali in a real font everywhere.

## What went wrong first (kept so it isn't repeated)

A first version ("the question → the price", big cream Bengali, price as a headline, photo column sized by
the hero's height) was rejected: on Sakif's screen the photo took a third of the width and left a black void;
the white Bengali looked blunt; and stripping the other sections (plain headings, bare quotes, a placeholder
seal) made the page look unfinished. Lesson: **show a mockup with real photos before building**, and don't
remove decoration without putting a stronger idea in its place. That version was undone.

## The hero

```
┌──────────────────────────────────┬─────────────────────────┐
│ দাম কতো?   (Tiro Bangla, amber)   │ product photo, cropped  │
│ Handmade clothes,                │ to fill (any background │
│ honest prices.   (Playfair)      │ works)                  │
│ Kurtis, three-pieces, co-ords…   │   ┌────────┐            │
│ [Shop the collection]  New arr.  │   │ দাম     │ paper tag  │
│ Cash on delivery… Exchange…      │   │ ৳1,000 │ = answer   │
│                                  │   └────────┘   ── ── ── │
└──────────────────────────────────┴─────────────────────────┘
Phone: question + headline → photo with tag → description, button, link, note
```

- **The idea:** the brand's name asks "what's the price?"; a paper price tag on the garment answers it. The tag
  (cream, notched corners, punched hole, slight tilt) echoes her real hang tags and works on any photo.
- **Copy (made up, approve with the client):** "Handmade clothes, honest prices." / "Kurtis, three-pieces,
  co-ords and dupattas, cut and stitched in Chittagong and delivered anywhere in Bangladesh." / "Cash on
  delivery across Bangladesh. Exchange within 3 days." (check the 3-day exchange matches the Return policy).
- **Removed:** eyebrow, corner brackets, short amber rule, italic English headline, grey paragraph, "View
  collection" ghost button, "MADE IN BD" badge, the floating price card, the photo frame.
- **Slides:** the 5 newest products with a photo and price. Photos cross-fade every 5 s; the tag's price, name
  and link follow. Paused on hover/focus; no autoplay or fades with "reduce motion". Slide bars are named
  buttons with `aria-current`, on a dark pill so they show on light photos.
- Files: `front-page.php` (hero only), new `assets/home.css` (front page only, after `style.css`; classes
  `.dk-hh-*` so the old `.dk-hero` rules can't reach them), the "HERO SLIDER" block in `slider.js` (edited in
  place).

## The rest of the homepage

Kept the structure the client already knows (eyebrow labels, the amber band, the ticker, the category and
product grids). Changed only what was false, generic or italic:

| Section | Change |
|---|---|
| Ticker | Only true statements: new arrivals every week, handmade in Chittagong, দাম কতো?, cash on delivery, easy exchange, delivery across Bangladesh. "bKash payment" and "Premium quality" out. Hidden from screen readers (it repeats). |
| Section titles | No italic word ("Shop by category", "New arrivals", …). |
| Amber band | No italic. Invented stats (5K+ customers, 100% local) → 2020 / started in Chittagong, 64 / districts we deliver to, COD / pay when it arrives. **Confirm the 64 with the client** (true only if couriers reach every district). |
| Reviews | Now **customer messages**: her message in a dark chat bubble, the shop's reply in amber, then first name and city. No stars, no "✓ Verified". Placeholder text (marked in the code) in the mix of Banglish, Bengali and English real messages will have, so real screenshots/quotes drop straight in. |
| "Every order is a gift" | The three icon cards → **three paper tags hanging from one line** (the hero's tag again), each with a Bengali word (মোড়ক, ট্যাগ, ডেলিভারি), a title and one line. A slight tilt; they straighten on hover. Stacked without the line on phones. |
| Payment strip | Nagad removed. |

New classes `.dk-msg*` and `.dk-tags*`, styled in `assets/home.css`.

## Polish after review (Sakif's list)

| Point | Decision |
|---|---|
| Category tiles crop the clothes to faces | **Done.** Portrait 3:4 tiles, all six in one row on desktop, three per row on tablet, a swipeable row on phones; the name sits under the photo (no amber pill). New classes `.dk-cats*`. |
| Hero tag melts into white photos | **Done.** Two shadows: a 1px dark edge plus a deeper soft drop. |
| Sparkle in the photos' corner | Not code: Google Gemini's watermark inside the image files. Goes with the real photos. |
| "Quick add" on product cards | **Later**, with the mini-cart (needs a size picker and no-reload add-to-cart). The cards already show "View Product" on hover. |
| Header too tall, bag next to "About us" | **Done (desktop).** Kept the centred logo with the menu below (Sakif likes it). Announcement bar moved to the very top of **every** page (one sentence, slimmer), bag moved to the far right of the logo row, rows tightened (logo row 12px padding, menu 46px). Phones keep the mobile header. |
| Footer and eyebrow contrast | **Done.** Footer links and description → `--dk-text-soft`; eyebrows 10px → 12px. |
| Payment badges faint; two places | **Done.** Payment strip above the footer removed. Footer badges: bKash in its pink, "Cash on delivery" on a dark filled pill. "SSL" and the "দাম কতো?" tag removed (not payment methods). |
| Message bubbles blend into black | **Done.** 1px `--dk-border` edge on the customer bubble. |
| Tilted tags on mobile | Already straight and stacked on phones. |

New file `assets/site.css` (every page, after `style.css`): announcement bar, desktop header, eyebrow size,
footer. The cart filter that put the bag inside the menu is removed; `dk_add_logo_bar()` now prints the
announcement bar, the logo and the bag.

**Not verifiable here:** Astra's real header markup (the static render mocks the menu row). Check the header on
the site: bag at the far right of the logo row, nothing in the menu after "About us", and the menu still
centred.

## Site-wide

- **Text contrast:** `--dk-text-dim` #666 → **#8A847A** (≈5:1 on black), new `--dk-text-soft` **#A39D92**
  (≈7:1); 64 hardcoded text colours (#333–#777, #1E1A16, #2A2520, #3A3530) now use them. Borders and
  backgrounds untouched; the disabled add-to-cart button and the empty-cart icon stay dark on purpose.
- **Bengali font:** Tiro Bangla is loaded with the Google fonts, used for every Bengali wordmark, and is the
  fallback in every DM Sans / Playfair stack, so `৳` and Bengali text look the same on every device.

## Checked

`php -l`, `node --check`; rendered in Chrome with Sakif's product photos at 1440, 900 and 390 wide; clicking a
slide bar changes photo, tag price, name and link.

## Open

- Brand spelling: header fallback `দাম কত?` vs `দাম কতো?` everywhere else (client).
- Confirm with the client: "64 districts", the 3-day exchange, the placeholder messages' tone.
