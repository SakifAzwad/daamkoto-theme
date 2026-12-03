# Day 3: the homepage

**Brief:** the client didn't like the left side of the hero. Sakif: make it look designed, not like a template
("not AI slop"), keep the approved black + amber. Dummy content is fine for now.

**Result:** a new hero built on the brand's own name, the template giveaways removed from the rest of the page,
secondary text made legible site-wide, and Bengali set in a real font everywhere.

---

## 1. The hero: the question and its answer

"Daam Koto?" means "what's the price?". The hero asks it in large Bengali and answers it with the price of the
piece in the photo. Both change together as the slides change.

```
┌──────────────────────────────┬──────────────────────┐
│ দাম কতো?   (Tiro Bangla,      │                      │
│            cream, 64–140px)  │  product photo, 3:4, │
│                              │  full height, runs   │
│ ৳1,000     (Playfair, amber) │  to the edges        │
│ Flowy Palazzo Set  (link)    │                      │
│ [Shop the collection]        │                      │
│ ── ── ── ──  (slide bars)    │                      │
└──────────────────────────────┴──────────────────────┘
Phone: question → photo → price, name, button
```

- **Removed:** eyebrow, corner brackets, short amber rule, second English headline, grey paragraph, the second
  button, the "MADE IN BD" badge, the floating price card, the frame around the photo.
- **Motion:** one moment only. The photos cross-fade; the price and name fade out, change and fade in. Autoplay
  every 5 s, paused on hover or keyboard focus. With "reduce motion" on, no autoplay and no fades.
- **Accessibility:** the slide bars are real buttons with names ("Show Flowy Palazzo Set") and `aria-current`;
  hidden slides are out of the tab order; visible focus rings.
- Markup: `front-page.php` (classes `.dk-qa-*`). Styles: new `assets/home.css`, loaded on the front page only,
  after `style.css`. JS: the "HERO SLIDER" block in `slider.js`, edited in place.

### Why new classes and a new CSS file

The old hero was styled in five places across `style.css` (`.dk-hero*` at lines ~224, 2703, 3110, 3321, plus
media queries). New class names can't be reached by any of those rules, so there's nothing to fight. The old
rules are now unused; delete them in a later CSS cleanup.

## 2. The rest of the page

| Before | After |
|---|---|
| ALL-CAPS label above every heading (BROWSE, JUST DROPPED, …) | Removed; headings are real `<h2>`s |
| One word in grey italic in every heading | Plain headings |
| "All products →", "View all →", "View →" | No arrows; underlined text links |
| Ticker repeating the announcement bar | Removed |
| Amber strip with invented stats (5K+, 2020, 100%) | Amber band with the tagline "Style for every woman. Price for every pocket." and a link to About |
| Review cards with avatars, stars, "✓ Verified" | Plain quotes with first name and city, **marked PLACEHOLDER in the code**; no "Verified" |
| "Every order is a gift": 3 identical icon cards | A photo panel (stand-in: the brand seal on cream, **PLACEHOLDER**) + three plain lines |
| Payment strip with bKash, Nagad, COD, SSL logos | Removed (payment wording is set when bKash goes live) |
| Announcement bar in tracked caps with "Pay with bKash" | One sentence: delivery prices |

## 3. Site-wide

- **Text contrast:** `--dk-text-dim` #666 → **#8A847A** (≈5:1 on black), new `--dk-text-soft` **#A39D92**
  (≈7:1). 64 hardcoded text colours (#333–#777, #1E1A16, #2A2520, #3A3530) now use these tokens. Borders and
  backgrounds untouched. Exceptions kept dark on purpose: the disabled add-to-cart button, the empty-cart icon.
  The footer description and copyright were near-invisible; now readable.
- **Bengali font:** Tiro Bangla is loaded with the other Google fonts and is the fallback in every
  DM Sans / Playfair stack, so `৳` and any Bengali text use a real font, the same on every device. The header,
  footer and mobile wordmarks use it directly.

## 4. Checked

- `php -l` on all PHP, `node --check` on `slider.js`.
- Rendered in Chrome (a static copy of the homepage with stand-in images): desktop 1440 and 1280, phone 390.
  Clicking a slide bar changes photo, price, name and link; autoplay advances; reduce-motion stops it.

## 5. Open

- Brand spelling: the header fallback says `দাম কত?`, everything else `দাম কতো?` (waiting on the client).
- Real packaging photo and real customer messages replace the two placeholders before launch.
- Category photos: same model and backdrop in every tile; replace with real ones when available.
