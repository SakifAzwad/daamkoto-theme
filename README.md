# Daam Koto? — online shop

WordPress + WooCommerce shop for **Daam Koto?** (দাম কতো?), a handcrafted women's clothing brand from
Chattogram, Bangladesh. Custom child theme on Astra: dark design, amber accent, Playfair Display + DM Sans.

Built by Sakif Azwad.

## What's custom

- Homepage with a product hero slider, category grid and new arrivals
- Shop with category, price and size filters
- Product page with size swatches, inner image zoom, qty stepper and a mobile sticky add-to-cart
- A fully custom cart (`[dk_cart]`) with AJAX quantity and remove
- WooCommerce's block checkout, restyled (not replaced, so payment and validation stay WooCommerce's)
- About and Contact pages, a shared footer, a mobile header and menu drawer

## This repo

The repo root is the LocalWP site folder. Only these are tracked:

```
app/public/wp-content/themes/astra-child/   the theme
docs/                                       day-by-day notes, backlog, handoff, site state
scripts/                                    setup and snapshot scripts
```

WordPress core, plugins, uploads, `wp-config.php` and the database are not in Git.
`docs/site-state.md` (from `scripts/snapshot.php`) records the database side: plugins, pages, WooCommerce
settings, shipping, products, menus.

## Run it locally

1. LocalWP: import the site export (Apache, PHP 8.2, MySQL 8.0).
2. In the site folder: connect the repo (`scripts/move-to-site-root.sh` on a fresh import).
3. After CSS or PHP changes: LiteSpeed Cache → Purge All, then hard-refresh.

You can Start with the doc `docs/handoff.md`.
