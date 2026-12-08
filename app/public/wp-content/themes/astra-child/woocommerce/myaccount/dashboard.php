<?php
/**
 * My account → Overview (Daam Koto, Day 10): the latest order with its road, the delivery
 * address, the account.
 *
 * Override of woocommerce/templates/myaccount/dashboard.php.
 *
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

defined('ABSPATH') || exit;

$dk_customer = new WC_Customer(get_current_user_id());
$dk_latest   = wc_get_orders(array(
    'customer_id' => get_current_user_id(),
    'limit'       => 1,
    'orderby'     => 'date',
    'order'       => 'DESC',
    'status'      => array_keys(wc_get_order_statuses()),
));
$dk_latest  = $dk_latest ? $dk_latest[0] : null;
$dk_address = wc_get_account_formatted_address('billing');
$dk_since   = $dk_customer->get_date_created();
?>

<?php if ($dk_latest) : ?>
    <p class="dk-ac-section">Latest order</p>
    <?php echo dk_order_card($dk_latest, $dk_latest->get_view_order_url()); // escaped inside ?>
<?php else : ?>
    <div class="dk-ac-card dk-ac-empty">
        <p>No orders yet. When you order, you can follow it here, from the day it’s packed to the day it arrives.</p>
        <a class="dk-ac-btn" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop the collection</a>
    </div>
<?php endif; ?>

<div class="dk-ac-two">
    <div class="dk-ac-card">
        <div class="dk-ac-eyebrow">Delivering to</div>
        <?php if ($dk_address) : ?>
            <address class="dk-ac-address"><?php echo wp_kses_post($dk_address); ?><?php if ($dk_customer->get_billing_phone()) : ?><br><?php echo esc_html($dk_customer->get_billing_phone()); ?><?php endif; ?></address>
        <?php else : ?>
            <p class="dk-ac-meta">Nothing yet. Your first checkout fills it in.</p>
        <?php endif; ?>
        <a class="dk-ac-link" href="<?php echo esc_url(wc_get_endpoint_url('edit-address', 'billing')); ?>"><?php echo $dk_address ? 'Edit address' : 'Add address'; ?></a>
    </div>
    <div class="dk-ac-card">
        <div class="dk-ac-eyebrow">Account</div>
        <p class="dk-ac-strong"><?php echo esc_html($dk_customer->get_email()); ?></p>
        <?php if ($dk_since) : ?><p class="dk-ac-meta">Member since <?php echo esc_html(wc_format_datetime($dk_since, 'F Y')); ?></p><?php endif; ?>
        <a class="dk-ac-link" href="<?php echo esc_url(wc_get_endpoint_url('edit-account')); ?>">Change details or password</a>
    </div>
</div>

<?php
do_action('woocommerce_account_dashboard');
do_action('woocommerce_before_my_account'); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action('woocommerce_after_my_account'); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
