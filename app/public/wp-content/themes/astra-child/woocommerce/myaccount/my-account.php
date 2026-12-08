<?php
/**
 * My account: the menu and the part you're on (Daam Koto, Day 10).
 * Wrapped by page-my-account.php; styles in assets/account.css.
 *
 * Override of woocommerce/templates/myaccount/my-account.php.
 *
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

defined('ABSPATH') || exit;
?>
<div class="dk-ac-grid">
    <?php do_action('woocommerce_account_navigation'); ?>
    <div class="dk-ac-main woocommerce-MyAccount-content">
        <?php do_action('woocommerce_account_content'); ?>
    </div>
</div>
