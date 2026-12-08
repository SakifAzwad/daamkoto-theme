<?php
/**
 * Email (plain text): the order is on the way (Daam Koto, Day 10).
 *
 * @var WC_Order $order
 */

defined('ABSPATH') || exit;

echo "= " . esc_html(wp_strip_all_tags($email_heading)) . " =\n\n";
echo 'Hi ' . esc_html($order->get_billing_first_name()) . ",\n\n";
echo 'Your order #' . esc_html($order->get_order_number()) . " is with the courier and on its way to you.\n\n";
if ($dk_track = dk_track_url($order)) {
    echo 'Track your order: ' . esc_url_raw($dk_track) . "\n\n";
}
echo "----------------------------------------\n\n";
do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
echo "\n----------------------------------------\n\n";
do_action('woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email);
if ($additional_content) {
    echo "\n" . esc_html(wp_strip_all_tags(wptexturize($additional_content))) . "\n";
}
echo "\n" . wp_kses_post(apply_filters('woocommerce_email_footer_text', get_option('woocommerce_email_footer_text')));
