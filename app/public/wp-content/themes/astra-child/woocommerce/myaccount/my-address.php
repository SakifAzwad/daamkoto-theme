<?php
/**
 * My account → Address (Daam Koto, Day 10). One address: delivery goes to it (Bangladesh only,
 * shipping to the billing address). Its form (form-edit-address.php) is WooCommerce's, with the
 * checkout's fields: Full name, Phone, District, Address.
 *
 * Override of woocommerce/templates/myaccount/my-address.php.
 *
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

defined('ABSPATH') || exit;

$dk_address = wc_get_account_formatted_address('billing');
$dk_phone   = (new WC_Customer(get_current_user_id()))->get_billing_phone();
?>
<div class="dk-ac-card dk-ac-addresscard">
    <div class="dk-ac-eyebrow">Delivering to</div>
    <?php if ($dk_address) : ?>
        <address class="dk-ac-address"><?php echo wp_kses_post($dk_address); ?><?php if ($dk_phone) : ?><br><?php echo esc_html($dk_phone); ?><?php endif; ?></address>
    <?php else : ?>
        <p class="dk-ac-meta">No address yet. Add it now, or your first checkout fills it in.</p>
    <?php endif; ?>
    <a class="dk-ac-btn is-ghost" href="<?php echo esc_url(wc_get_endpoint_url('edit-address', 'billing')); ?>"><?php echo $dk_address ? 'Edit address' : 'Add address'; ?></a>
    <?php do_action('woocommerce_my_account_after_my_address', 'billing'); ?>
</div>
