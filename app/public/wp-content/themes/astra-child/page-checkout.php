<?php
/**
 * Daam Koto — Checkout page (Day 6). Loaded for the page with slug "checkout".
 *
 * The page content is the classic [woocommerce_checkout] shortcode; this template
 * only adds the crumbs and the title around it, inside .dk-co (assets/checkout.css).
 * WooCommerce's own checkout markup is kept: fields come from dk_checkout_fields()
 * in functions.php, delivery from the two shipping zones (district decides).
 * The order-received (thank-you) endpoint uses this page too: same wrapper and crumbs,
 * but its heading ("Thank you, {name}" + the order tag) comes from functions.php
 * (woocommerce_before_thankyou), after WooCommerce has checked the order key.
 */
get_header();

$dk_thanks = function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('order-received');
?>

<main class="dk-co<?php echo $dk_thanks ? ' dk-co-thanks' : ''; ?>">
    <header class="dk-co-head">
        <nav class="dk-co-crumbs" aria-label="Breadcrumb">
            <?php if ($dk_thanks) : ?>
                <a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span><span>Order received</span>
            <?php else : ?>
                <a href="<?php echo esc_url(wc_get_cart_url()); ?>">Cart</a><span aria-hidden="true">·</span><span>Checkout</span>
            <?php endif; ?>
        </nav>
        <?php if (!$dk_thanks) : ?><h1 class="dk-co-title">Checkout</h1><?php endif; ?>
    </header>

    <?php
    while (have_posts()) : the_post();
        the_content();
    endwhile;
    ?>
</main>

<?php
get_footer();
