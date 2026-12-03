# Handoff: starting a new chat (after Day 1)

Read this first in a new chat, with `docs/backlog.md` and the latest `docs/day-NN.md`. The Claude Project's
`DAAM-KOTO-MASTER-DOC.md` holds the design system, past bugs and the reasons behind settled decisions.

## Where things stand

- **Client site** for Daam Koto? (women's clothing, Chattogram), ৳40,000 fixed. WordPress + WooCommerce, Astra
  parent + `astra-child`. Settled: the stack, the colours (amber `#D4891A`), dark theme, Playfair + DM Sans.
- **Local only.** LocalWP on Windows, site `daamkoto`, `http://daamkoto.local`, Apache, PHP 8.2.29,
  MySQL 8.0.35, WordPress 7.1.5. No domain or hosting yet.
- **Built:** homepage, shop, single product (custom size swatches, inner zoom), custom AJAX cart (`[dk_cart]`),
  styled block checkout, About, Contact (WPForms 67), shared `footer.php`, mobile header + drawer, 4 policy pages
  (content only, unstyled).
- **Data:** 4 variable products (IDs 22, 84, 85, 86) on global `pa_size` (S–XXL), 7 categories, COD only.
- **Open:** see `docs/backlog.md`. Next is **Day 2: fixes from the Day 1 audit.**

## Repo

`github.com/SakifAzwad/daamkoto-theme` (public). Root = the LocalWP site folder. Tracked: the theme at
`app/public/wp-content/themes/astra-child/`, `docs/`, `scripts/`. Never commit `wp-config.php`, uploads or a
database dump.

## How we work

- One Day = one task, with a `docs/day-NN.md` (result, decisions, what was checked).
- **Debug before fixing:** ask for console / WP-CLI / log output first, no speculative patches.
- Changed files are delivered whole, as downloads; Sakif copies them in, commits, pushes.
- After a wp-admin change that matters: re-run the snapshot and commit `docs/site-state.md`.
- After any CSS/PHP change: LiteSpeed → Purge All, then Ctrl+Shift+R.
- PHP is linted (`php -l`) and JS checked (`node --check`) in Claude's workspace before delivery.

## Rules that came from bugs (master doc Part 6)

- Never append to `slider.js`: edit in place or replace the file. One handler of each kind.
- Never hardcode a footer in a template: `get_footer()` only.
- The add-to-cart form is `class="cart dk-cart-form"`, never `variations_form`.
- Watch for duplicated blocks when patching templates (one `dk-size-selector-wrap`, one `#dkVarMsg`).
- Cart and checkout are block-based: `.wc-block-*` selectors, and they can change with WooCommerce updates.
- `wp product list` doesn't exist: `wp post list --post_type=product`.

## Commands

```
# Git Bash, site folder
cd ~/"Local Sites/daamkoto"
git pull

# LocalWP → Site shell (opens in app/public)
wp eval-file ../../scripts/snapshot.php
wp post list --post_type=product_variation --post_parent=86
```
