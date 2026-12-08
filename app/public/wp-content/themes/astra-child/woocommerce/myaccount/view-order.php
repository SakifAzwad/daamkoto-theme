<?php
/**
 * My account → one order (Daam Koto, Day 10): where it is (the road), the pieces with their
 * sizes, the totals, the address, her notes, and "Order again" once delivered.
 *
 * Override of woocommerce/templates/myaccount/view-order.php.
 *
 * @package WooCommerce\Templates
 * @version 10.6.0
 */

defined('ABSPATH') || exit;

$notes                     = $order->get_customer_order_notes();
list($dk_eyebrow, $dk_line) = dk_order_words($order);
?>
<div class="dk-ac-card dk-ac-ordercard">
    <div class="dk-ac-cardhead">
        <div>
            <div class="dk-ac-eyebrow<?php echo dk_order_step($order) ? '' : ' is-off'; ?>"><?php echo esc_html($dk_eyebrow); ?></div>
            <p class="dk-ac-meta"><?php echo esc_html($dk_line); ?></p>
        </div>
        <span class="dk-ac-tag"><small>Order</small><b>#<?php echo esc_html($order->get_order_number()); ?></b></span>
    </div>
    <?php echo dk_order_road($order); // escaped inside ?>
</div>

<div class="dk-ac-two dk-ac-orderview">
    <div class="dk-ac-card">
        <div class="dk-ac-eyebrow">Your order</div>
        <ul class="dk-ac-pieces">
            <?php foreach ($order->get_items() as $item) :
                $product = $item->get_product();
                $parent  = ($product && $product->is_type('variation')) ? wc_get_product($product->get_parent_id()) : $product;
                $meta    = dk_line_meta(($product && $product->is_type('variation')) ? $product->get_variation_attributes() : array(),
                    (string) $item->get_meta('Body size'), (string) $item->get_meta('Pant size'));
                $meta[]  = 'Qty ' . (int) $item->get_quantity();
                $link    = ($parent && $parent->is_visible()) ? $parent->get_permalink() : '';
                ?>
                <li>
                    <span class="dk-ac-thumb"><?php echo $product ? $product->get_image('thumbnail') : wc_placeholder_img('thumbnail'); // phpcs:ignore ?></span>
                    <span class="dk-ac-line">
                        <?php if ($link) : ?><a href="<?php echo esc_url($link); ?>"><?php endif; ?><?php echo esc_html($parent ? $parent->get_name() : $item->get_name()); ?><?php if ($link) : ?></a><?php endif; ?>
                        <small><?php echo esc_html(implode(' · ', $meta)); ?></small>
                    </span>
                    <span class="dk-ac-price"><?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="dk-ac-totals">
            <?php foreach ($order->get_order_item_totals() as $key => $total) : ?>
                <div class="dk-ac-totalrow<?php echo $key === 'order_total' ? ' is-total' : ''; ?>"><span><?php echo esc_html(strtr(rtrim(wp_strip_all_tags($total['label']), ':'), array('Shipping' => 'Delivery', 'Payment method' => 'Payment'))); ?></span><span><?php echo wp_kses_post($total['value']); ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <div class="dk-ac-card">
            <div class="dk-ac-eyebrow">Delivering to</div>
            <address class="dk-ac-address"><?php echo wp_kses_post($order->get_formatted_billing_address() ?: '—'); ?><?php if ($order->get_billing_phone()) : ?><br><?php echo esc_html($order->get_billing_phone()); ?><?php endif; ?></address>
            <?php if ($order->get_customer_note()) : ?><p class="dk-ac-meta">Your note: <?php echo esc_html($order->get_customer_note()); ?></p><?php endif; ?>
        </div>

        <?php if ($notes) : ?>
        <div class="dk-ac-card">
            <div class="dk-ac-eyebrow">Messages from us</div>
            <ol class="dk-ac-notes">
                <?php foreach ($notes as $note) : ?>
                <li><small><?php echo esc_html(date_i18n('j F, g:i a', strtotime($note->comment_date))); ?></small><?php echo wp_kses_post(wpautop(wptexturize($note->comment_content))); ?></li>
                <?php endforeach; ?>
            </ol>
        </div>
        <?php endif; ?>

        <?php if ($order->has_status(apply_filters('woocommerce_valid_order_statuses_for_order_again', array('completed')))) : ?>
            <a class="dk-ac-btn" href="<?php echo esc_url(wp_nonce_url(add_query_arg('order_again', $order->get_id(), wc_get_cart_url()), 'woocommerce-order_again')); ?>">Order again</a>
        <?php endif; ?>
        <p class="dk-ac-help">Something wrong? <a class="dk-ac-link" href="<?php echo esc_url(dk_contact()['whatsapp']); ?>" target="_blank" rel="noopener">WhatsApp us</a> with the order number.</p>
    </div>
</div>

<?php
// Other plugins' additions to an order page. WooCommerce's own order table is replaced above.
remove_action('woocommerce_view_order', 'woocommerce_order_details_table', 10);
do_action('woocommerce_view_order', $order_id);
