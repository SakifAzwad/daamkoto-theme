<?php
/**
 * Email: the order is on the way (Daam Koto, Day 10). Sent when an order is set to "On the way".
 * Class DK_Email_On_The_Way in functions.php (ACCOUNTS); on/off and subject in
 * WooCommerce → Settings → Emails → Order on the way.
 *
 * @var WC_Order $order
 */

defined('ABSPATH') || exit;

do_action('woocommerce_email_header', $email_heading, $email); ?>

<p>Hi <?php echo esc_html($order->get_billing_first_name()); ?>,</p>
<p>Your order #<?php echo esc_html($order->get_order_number()); ?> is with the courier and on its way to you.</p>
<?php if ($dk_track = dk_track_url($order)) : ?>
<p><a href="<?php echo esc_url($dk_track); ?>">Track your order</a></p>
<?php endif; ?>

<?php
do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email);

if ($additional_content) {
    echo wp_kses_post(wpautop(wptexturize($additional_content)));
}

do_action('woocommerce_email_footer', $email);
