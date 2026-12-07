<?php
/**
 * Daam Koto — Cart page (Day 6). Loaded for the page with slug "cart".
 *
 * The page content is the [dk_cart] shortcode (functions.php), which prints the whole
 * cart (.dk-ca, assets/cart.css). It's printed here without Astra's .entry-content
 * wrapper: style.css's page rules (.entry-content > * { padding: 0 }, amber links,
 * 14px paragraphs: meant for the policy pages) would otherwise reach into the cart.
 * Same pattern as page-checkout.php.
 */
get_header();

while (have_posts()) : the_post();
    the_content();
endwhile;

get_footer();
