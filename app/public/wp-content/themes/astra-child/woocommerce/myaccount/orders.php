<?php
/**
 * My account → Orders (Daam Koto, Day 10): one row per order, number, date, pieces, status, total.
 *
 * Override of woocommerce/templates/myaccount/orders.php.
 *
 * @package WooCommerce\Templates
 * @version 9.5.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_account_orders', $has_orders); ?>

<?php if ($has_orders) : ?>
    <ul class="dk-ac-orders">
        <?php foreach ($customer_orders->orders as $customer_order) :
            $order = wc_get_order($customer_order); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
            if (!$order) continue;
            $count = $order->get_item_count() - $order->get_item_count_refunded();
            $step  = dk_order_step($order);
            $words = dk_order_words($order);
            ?>
            <li>
                <a class="dk-ac-orderrow" href="<?php echo esc_url($order->get_view_order_url()); ?>">
                    <span class="dk-ac-no">#<?php echo esc_html($order->get_order_number()); ?></span>
                    <span class="dk-ac-tot"><?php echo esc_html(dk_tk($order->get_total())); ?></span>
                    <span class="dk-ac-meta"><?php echo esc_html(wc_format_datetime($order->get_date_created(), 'j M Y') . ' · ' . ($count === 1 ? '1 piece' : $count . ' pieces')); ?></span>
                    <span><span class="dk-ac-chip<?php echo $step === 2 ? ' is-way' : ($step === 0 ? ' is-off' : ''); ?>"><?php echo esc_html($step === 1 ? 'Getting it ready' : $words[0]); ?></span></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php do_action('woocommerce_before_account_orders_pagination'); ?>

    <?php if (1 < $customer_orders->max_num_pages) : ?>
        <div class="dk-ac-pager">
            <?php if (1 !== $current_page) : ?>
                <a class="dk-ac-link" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page - 1)); ?>">Newer orders</a>
            <?php endif; ?>
            <?php if (intval($customer_orders->max_num_pages) !== $current_page) : ?>
                <a class="dk-ac-link" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page + 1)); ?>">Older orders</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

<?php else : ?>
    <div class="dk-ac-card dk-ac-empty">
        <p>No orders yet.</p>
        <a class="dk-ac-btn" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop the collection</a>
    </div>
<?php endif; ?>

<?php do_action('woocommerce_after_account_orders', $has_orders); ?>
