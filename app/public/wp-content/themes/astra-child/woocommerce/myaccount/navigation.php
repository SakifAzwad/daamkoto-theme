<?php
/**
 * My account menu (Daam Koto, Day 10): a stitched line on the left, like the policy pages;
 * a row of chips on phones. Items and names: woocommerce_account_menu_items (functions.php).
 *
 * Override of woocommerce/templates/myaccount/navigation.php.
 *
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_account_navigation');
?>
<nav class="dk-ac-nav woocommerce-MyAccount-navigation" aria-label="Account pages">
    <?php foreach (wc_get_account_menu_items() as $endpoint => $label) : ?>
        <a class="<?php echo $endpoint === 'customer-logout' ? 'is-out' : ''; ?>" href="<?php echo esc_url(wc_get_account_endpoint_url($endpoint)); ?>"<?php echo wc_is_current_account_menu_item($endpoint) ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
</nav>
<?php do_action('woocommerce_after_account_navigation'); ?>
