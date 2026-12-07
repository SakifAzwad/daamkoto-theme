# style.css cleanup (6 Dec 2026, end of Day 4)

**Result:** 9,059 → 5,858 lines (249 KB → 171 KB), `!important` 3,727 → 2,436. Nothing that can reach a page
was changed: only rules and declarations that can never apply were removed.

## What was removed, and why it's safe

| What | Count | Why it can't change a page |
|---|---|---|
| Selectors naming a `.dk-*` / `#dk*` class or id that no template, `functions.php` or `slider.js` outputs | 363 selectors (354 whole rules) | Nothing on the site carries the class. Names built in code (`'dk-tab-' . $x`) count as used. Classes inside `:not()` / `:is()` are not judged, so those selectors stay. |
| Declarations overridden later in the file by a rule with the **same selector** in the **same @media** | 531 | Same selector = same specificity, so the later one always wins. Kept when the earlier one is `!important` and the later isn't (then the later one was removed instead), for vendor-prefixed values, custom properties, and fallbacks inside one rule. Every overriding value was checked as valid with `CSS.supports()` in Chrome. |
| Rules left with no declarations | 109 | Empty. |
| Section-header comments over sections that became empty | 44 | Comments. |

**Dead classes** (old homepage hero and reviews, old shop sidebar/toolbar/trust banner, payment strip, side-panel zoom,
old logo text, About heritage section): `dk-about-cta`, `dk-about-heritage`, `dk-about-heritage-img`, `dk-av-1`, `dk-av-2`, `dk-av-3`, `dk-badge-text`, `dk-bkash-bar`, `dk-bkash-btn`, `dk-bkash-sub`, `dk-bkash-title`, `dk-bread-sep`, `dk-btn-ghost`, `dk-btn-primary`, `dk-cat-bg-1`, `dk-cat-bg-2`, `dk-cat-bg-3`, `dk-cat-card`, `dk-cat-count`, `dk-cat-grid`, `dk-cat-img`, `dk-cat-label`, `dk-cat-overlay`, `dk-clear-filters`, `dk-contact-icon`, `dk-contact-info-item`, `dk-contact-label`, `dk-contact-value`, `dk-eyebrow-line`, `dk-eyebrow-text`, `dk-filter-block`, `dk-filter-cat-link`, `dk-filter-cats`, `dk-filter-title`, `dk-footer-logo-bn`, `dk-footer-logo-en`, `dk-hero`, `dk-hero-badge`, `dk-hero-bn`, `dk-hero-btns`, `dk-hero-en`, `dk-hero-eyebrow`, `dk-hero-img-frame`, `dk-hero-left`, `dk-hero-price-card`, `dk-hero-right`, `dk-hero-rule`, `dk-hero-slider`, `dk-hero-sub`, `dk-logo-bn`, `dk-logo-main`, `dk-logo-text-wrap`, `dk-mobile-logo-bn`, `dk-mobile-logo-en`, `dk-nav-cart-item`, `dk-pack-card`, `dk-pack-desc`, `dk-pack-grid`, `dk-pack-icon`, `dk-pack-title`, `dk-pay-icon`, `dk-payment-checkout-note`, `dk-payment-divider`, `dk-payment-icons`, `dk-payment-label`, `dk-payment-strip`, `dk-payment-strip-inner`, `dk-price-btn`, `dk-price-filter-wrap`, `dk-price-label`, `dk-price-old`, `dk-price-sub`, `dk-price-val`, `dk-review-author`, `dk-review-avatar`, `dk-review-card`, `dk-review-location`, `dk-review-name`, `dk-review-text`, `dk-review-verified`, `dk-reviews-grid`, `dk-reviews-section`, `dk-shop-breadcrumb`, `dk-shop-card-cat`, `dk-shop-card-no-img`, `dk-shop-empty`, `dk-shop-empty-icon`, `dk-shop-grid`, `dk-shop-hero`, `dk-shop-hero-content`, `dk-shop-hero-eyebrow`, `dk-shop-hero-overlay`, `dk-shop-hero-sub`, `dk-shop-hero-title`, `dk-shop-main`, `dk-shop-pagination`, `dk-shop-result-count`, `dk-shop-sidebar`, `dk-shop-toolbar`, `dk-shop-trust`, `dk-shop-wrap`, `dk-size-filter`, `dk-size-filter-btn`, `dk-size-row`, `dk-size-selector-group`, `dk-size-tag`, `dk-slide`, `dk-slide-no-img`, `dk-slider-dot`, `dk-slider-dots`, `dk-sort-select`, `dk-star`, `dk-stars`, `dk-stat`, `dk-stat-label`, `dk-stat-num`, `dk-stats`, `dk-sticky-atc-name`, `dk-sticky-atc-price`, `dk-story-strip`, `dk-story-sub`, `dk-story-sup`, `dk-story-title`, `dk-trust-bullet-icon`, `dk-trust-divider`, `dk-trust-icon`, `dk-trust-item`, `dk-trust-label`, `dk-trust-sub`, `dk-zoom-container`, `dk-zoom-img`, `dk-zoom-lens`, `dk-zoom-result`.

## Not touched (would need visual checks page by page)

- **51 selectors still appear more than once** in the same @media. Merging them moves declarations past other rules
  and can change which one wins.
- **2,436 `!important`.** Most fight Astra's own styles; removing them means testing each page.
- Rules whose selectors only use WooCommerce/Astra classes (can't know from the theme code whether they appear).

Re-run: `node scripts/tools/css-clean.js <theme dir> <out.css> <report.json>` (needs `npm i postcss
postcss-selector-parser`). It reads, never writes, `style.css`.


## Second pass (Day 6, 7 Dec 2026)

5,855 → 3,259 lines. The checkout sections went by hand (the checkout is now classic, styled by
`assets/checkout.css`); the rest by `scripts/tools/css-clean.js`: 277 rules for classes the Day 4–6 rewrites
stopped outputting (old shop cards, product page, cart). Pure deletions.
