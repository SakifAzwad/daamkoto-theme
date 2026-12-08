# Day 7: About + Contact (8 Dec 2026)

One page at a time. About first: mockup, approved, built.

## About

**Facts (Sakif, 8 Dec):** started 2020 with one sewing machine in a Chittagong home; kurtis, three-pieces,
co-ords, dupattas; **500+** customers (the old page said 5,000+); 100% handcrafted; 64 districts delivered.
The Unsplash rail photo stays (Sakif).

`page-about-us.php` rewritten, `assets/about.css` (`.dk-ab-*`), loaded only on `about-us`:
- Head like the shop page: crumbs, **"It started with a question"**, the "Daam koto? What's the price?" lead, and
  the brand's question on a **hang tag** on a string ("দাম কতো? · A fair price. Always.").
- **Our story:** the photo in a stitched frame + a timeline on the stitched seam: 2020 one machine → Then the range
  → Today 500+ women across Bangladesh.
- **What we stand for:** four hang tags on an amber seam with strings, Bengali labels (ন্যায্য দাম, হাতের কাজ,
  চট্টগ্রাম, সবার জন্য), like the home page's "Every order is a gift". Phone: two per row, no strings.
- Numbers strip between stitched seams: 2020, 500+, 100%, 64.
- **Find your piece:** delivery ৳70 / ৳150, pay when it arrives, Shop the collection + "Questions? Contact us".
- Gone: italic accent words, the identical ✦ cards, the watermark heading, "Est. 2020" twice.
- `style.css`: the old `.dk-about-*` rules deleted (143 lines, 3,206 → 3,063).
- Checked headless at 1280px and 390px.

## Contact

Mockup approved, built. Sakif: Facebook + Instagram links are real; the **phone, email, studio and hours stay
placeholders and must be replaced before handover**; drop the form and deactivate WPForms.

- **`dk_contact()`** (functions.php, CONTACT DETAILS): the one place for the shop's details, used by the Contact
  page, the footer's WhatsApp icon (it was `href="#"`) and the thank-you page. `DK_SHOP_PHONE` moved here.
  WhatsApp opens with "Hi Daam Koto, I have a question about " typed; Messenger is `m.me/daamkoto001`
  (from the real Facebook page).
- `page-contact-us.php` rewritten, `assets/contact.css` (`.dk-ct-*`), loaded only on `contact-us`:
  - Head like About: crumbs, **"Talk to us"**, the lead, and the brand's question as a chat (example messages,
    the home page's bubbles): "দাম কতো?" → "The rust co-ord, size L" → "৳1,450, and L is in stock…".
  - Three ways: **WhatsApp** (amber, first), **Call** (with the hours), **Messenger**.
  - **Quick answers** on stitched seams: delivery (৳70 / ৳150, days, Delivery policy), payment (COD), size guide,
    exchange (Return policy), your order (send the order number).
  - **Studio** card: address, hours, "Open in Google Maps" (link, no embedded map), email, Facebook, Instagram.
- Gone: the WPForms form, the embedded Google map, italic "hear"/"talk".
- `style.css`: the old contact rules, WPForms rules and the broad `body.page [class*="contact"] .entry-content`
  grid deleted (408 lines, 3,063 → 2,655).
- WPForms plugin: deactivated with WP-CLI (not deleted).
- Checked headless at 1280px and 390px.
