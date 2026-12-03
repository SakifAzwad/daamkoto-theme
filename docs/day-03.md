# Day 3: the homepage hero

**Brief:** the client didn't like the left side of the hero. Sakif: make it look designed, not like a template;
keep the approved black + amber; no italics.

**Result:** a new hero (direction "A"), readable secondary text across the site, and Bengali in a real font
everywhere. The rest of the homepage is unchanged for now.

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
- Rest of the homepage (section labels, reviews, packaging, ticker, payment strip): in the page review.
