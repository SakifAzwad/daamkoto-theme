<?php
/**
 * Daam Koto — her Orders (Day 13). Loaded by functions.php, after inc/shop-admin.php.
 *
 * One admin page, dk-orders, in the look of her Dashboard (assets/admin.css, .dk-adm-*):
 *   list        tabs New (on hold, processing) · On the way · Delivered · Cancelled (also failed,
 *               refunded) · All (also unpaid); search by number, name or phone; grouped by day;
 *               per row WhatsApp · Call · the next step; tick several → On the way, print slips/invoices.
 *               WooCommerce's checkout drafts never show.
 *   &id=N       one order: print invoice / packing slip, copy for courier, the stitched road with the
 *               next step, what to pack, the customer (Call, WhatsApp, past orders), notes + history.
 *   &print=…    invoice or packing slip, one order per page, for one or many orders (&ids=1,2,3).
 * Status changes go through $order->update_status(), so the emails and the stock (inc/stock.php) work
 * as before. Her account (Shop manager) is sent here from WooCommerce's own order screens; admins keep
 * those, and get this page under "Daam Koto".
 */

defined('ABSPATH') || exit;

/* ────────────────────────────── Tabs and words ────────────────────────────── */

function dk_ord_tabs() {
    return array(
        'new'       => array('New', array('wc-on-hold', 'wc-processing')),
        'way'       => array('On the way', array('wc-shipped')),
        'done'      => array('Delivered', array('wc-completed')),
        'cancelled' => array('Cancelled', array('wc-cancelled', 'wc-failed', 'wc-refunded')),
        'all'       => array('All', array('wc-pending', 'wc-on-hold', 'wc-processing', 'wc-shipped', 'wc-completed', 'wc-cancelled', 'wc-failed', 'wc-refunded')),
    );
}

function dk_ord_tab_of($order) {
    foreach (dk_ord_tabs() as $k => $t) {
        if ($k !== 'all' && in_array('wc-' . $order->get_status(), $t[1], true)) return $k;
    }
    return 'all';
}

function dk_ord_count($statuses) {
    $n = 0;
    foreach ($statuses as $s) $n += (int) wc_orders_count(substr($s, 3));
    return $n;
}

function dk_ord_url($args = array()) {
    return dk_admin_page_url('dk-orders', $args);
}

// The chip: what she'd call it.
function dk_ord_chip($order) {
    $s = $order->get_status();
    $map = array(
        'pending'    => array('Not paid yet', ''),
        'on-hold'    => array('New', 'is-new'),
        'processing' => array('New', 'is-new'),
        'shipped'    => array('On the way', 'is-way'),
        'completed'  => array('Delivered', 'is-done'),
        'cancelled'  => array('Cancelled', 'is-off'),
        'failed'     => array('Payment failed', 'is-off'),
        'refunded'   => array('Refunded', 'is-off'),
    );
    $c = $map[$s] ?? array(wc_get_order_status_name($s), '');
    return '<span class="dk-adm-chip ' . $c[1] . '">' . esc_html($c[0]) . '</span>';
}

// The one next step: [status to set, button words, what happens].
function dk_ord_next($order) {
    $first = $order->get_billing_first_name() ?: 'The customer';
    switch ($order->get_status()) {
        case 'pending':
        case 'on-hold':
        case 'processing':
            return array('shipped', 'On the way', $first . ' gets the “On the way” email.');
        case 'shipped':
            return array('completed', 'Delivered', $first . ' gets the “Delivered” email.');
    }
    return null;
}

/* ────────────────────────────── Phone, place, lines ────────────────────────────── */

function dk_ord_phone_digits($order) {
    $d = preg_replace('/\D/', '', (string) $order->get_billing_phone());
    if (strpos($d, '880') === 0) $d = substr($d, 2);       // 8801812… → 01812…
    return $d;
}

function dk_ord_phone_nice($order) {
    $d = dk_ord_phone_digits($order);
    return strlen($d) === 11 ? substr($d, 0, 5) . '-' . substr($d, 5) : (string) $order->get_billing_phone();
}

function dk_ord_tel($order) {
    $d = dk_ord_phone_digits($order);
    return $d ? 'tel:+88' . $d : '';
}

function dk_ord_whatsapp($order) {
    $d = dk_ord_phone_digits($order);
    if (!$d) return '';
    $hi = 'Hi ' . ($order->get_billing_first_name() ?: 'there') . ', this is Daam Koto about your order #' . $order->get_order_number() . '.';
    return 'https://wa.me/88' . $d . '?text=' . rawurlencode($hi);
}

function dk_ord_place($order) {
    $states = WC()->countries->get_states('BD');
    return $states[$order->get_billing_state()] ?? $order->get_billing_city();
}

function dk_ord_name($order) {
    return trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()) ?: 'Guest';
}

// An order line: [product name, option words, size words, image html].
function dk_ord_line($item, $img = array(36, 46)) {
    $prod   = $item->get_product();
    $is_var = $prod && $prod->is_type('variation');
    $parent = $is_var ? wc_get_product($prod->get_parent_id()) : $prod;
    $opts   = dk_line_meta($is_var ? $prod->get_variation_attributes() : array());
    $sizes  = array();
    foreach (array('Body size' => 'Body ', 'Pant size' => 'Pant ') as $key => $word) {
        $v = (string) $item->get_meta($key);
        if ($v !== '') $sizes[] = $word . $v;
    }
    $image = $prod ? $prod->get_image($img) : '';
    return array($parent ? $parent->get_name() : $item->get_name(), $opts, $sizes, $image);
}

// Paid? Cash on delivery only once it's delivered: WooCommerce stamps a paid date on Processing (master doc, Bug 9).
function dk_ord_is_paid($order) {
    if ($order->get_payment_method() === 'cod') return $order->has_status('completed');
    return (bool) $order->get_date_paid();
}

function dk_ord_paid_line($order) {
    $how = $order->get_payment_method_title() ?: 'Not paid';
    if ($order->get_payment_method() === 'cod') return $order->has_status('completed') ? 'Cash on delivery · paid' : $how;
    return $order->get_date_paid() ? 'Paid · ' . $how : $how;
}

// Cash the courier collects: cash on delivery, still to be delivered.
function dk_ord_collect($order) {
    return $order->get_payment_method() === 'cod' && $order->has_status(array('pending', 'on-hold', 'processing', 'shipped'))
        ? (float) $order->get_total() : 0;
}

function dk_ord_day($dt) {
    if (!$dt) return '';
    $tz   = wp_timezone();
    $d    = (new DateTimeImmutable('@' . $dt->getTimestamp()))->setTimezone($tz)->format('Y-m-d');
    $now  = new DateTimeImmutable('now', $tz);
    if ($d === $now->format('Y-m-d')) return 'Today';
    if ($d === $now->modify('-1 day')->format('Y-m-d')) return 'Yesterday';
    return wp_date($now->format('Y') === substr($d, 0, 4) ? 'D, j M' : 'j M Y', $dt->getTimestamp());
}

function dk_ord_time($dt) {
    return $dt ? wp_date('g:i a', $dt->getTimestamp()) : '';
}

function dk_ord_when($dt) {
    if (!$dt) return '';
    $day = dk_ord_day($dt);
    return ($day === 'Today' || $day === 'Yesterday' ? $day . ' at ' : $day . ', ') . dk_ord_time($dt);
}

function dk_ord_ago($dt) {
    if (!$dt) return '';
    $day = dk_ord_day($dt);
    return ($day === 'Today' ? 'today' : ($day === 'Yesterday' ? 'yesterday' : 'on ' . $day)) . ' at ' . dk_ord_time($dt);
}

// The same customer's orders that count as sales (by account, else email, else phone).
function dk_ord_customer_history($order) {
    $args = array('limit' => -1, 'type' => 'shop_order', 'status' => dk_sales_statuses(), 'return' => 'objects');
    if ($order->get_customer_id())      $args['customer_id'] = $order->get_customer_id();
    elseif ($order->get_billing_email()) $args['billing_email'] = $order->get_billing_email();
    elseif ($order->get_billing_phone()) $args['billing_phone'] = $order->get_billing_phone();
    else return array(1, (float) $order->get_total());
    $list = wc_get_orders($args);
    $sum  = 0;
    foreach ($list as $o) $sum += (float) $o->get_total() - (float) $o->get_total_refunded();
    return array(max(1, count($list)), $sum);
}

function dk_ord_ordinal($n) {
    $s = array('th', 'st', 'nd', 'rd');
    $v = $n % 100;
    return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]);
}

/* ────────────────────────────── Menu, redirects ────────────────────────────── */

add_action('admin_menu', function () {
    $new   = dk_ord_count(dk_ord_tabs()['new'][1]);
    $label = 'Orders' . ($new ? ' <span class="awaiting-mod count-' . $new . '"><span class="pending-count">' . $new . '</span></span>' : '');
    if (dk_admin_trimmed()) {
        $hook = add_menu_page('Orders', $label, 'edit_shop_orders', 'dk-orders', 'dk_orders_page', 'dashicons-cart', 4);
    } else {
        $hook = add_submenu_page('dk-home', 'Orders', $label, 'edit_shop_orders', 'dk-orders', 'dk_orders_page');
    }
    add_action('load-' . $hook, 'dk_orders_load');
}, 10);

// Her account: WooCommerce's order screens (and links in the "New order" email) open hers.
add_action('admin_init', function () {
    if (!dk_admin_trimmed() || wp_doing_ajax()) return;
    global $pagenow;
    $id = 0;
    if ($pagenow === 'admin.php' && ($_GET['page'] ?? '') === 'wc-orders') {                      // phpcs:ignore
        $id = (int) ($_GET['id'] ?? 0);                                                          // phpcs:ignore
    } elseif ($pagenow === 'edit.php' && ($_GET['post_type'] ?? '') === 'shop_order') {          // phpcs:ignore
        $id = 0;
    } elseif ($pagenow === 'post.php' && isset($_GET['post']) && get_post_type((int) $_GET['post']) === 'shop_order') { // phpcs:ignore
        $id = (int) $_GET['post'];                                                               // phpcs:ignore
    } else {
        return;
    }
    wp_safe_redirect(dk_ord_url($id ? array('id' => $id) : array()));
    exit;
});

/* ────────────────────────────── Actions (before the page prints) ────────────────────────────── */

function dk_orders_load() {
    if (!current_user_can('edit_shop_orders')) wp_die('Sorry, you can’t see orders.');

    // Print view: its own page, no wp-admin around it.
    if (isset($_GET['print'])) { // phpcs:ignore
        $ids = array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? '')))); // phpcs:ignore
        dk_orders_print($_GET['print'] === 'slip' ? 'slip' : 'invoice', $ids); // phpcs:ignore
        exit;
    }

    $back = function ($args) { wp_safe_redirect(dk_ord_url($args)); exit; };

    // One order: a step, or a note.
    if (isset($_REQUEST['dk_do'])) { // phpcs:ignore
        check_admin_referer('dk_ord');
        $order = wc_get_order((int) ($_REQUEST['id'] ?? 0)); // phpcs:ignore
        $from  = sanitize_key($_REQUEST['from'] ?? '');       // phpcs:ignore
        if (!$order) $back(array('msg' => 'gone'));
        $do = sanitize_key($_REQUEST['dk_do']); // phpcs:ignore
        if ($do === 'note') {
            $text = trim(sanitize_textarea_field(wp_unslash($_POST['note'] ?? ''))); // phpcs:ignore
            if ($text !== '') $order->add_order_note($text, 0, true);
            $back(array('id' => $order->get_id(), 'msg' => $text !== '' ? 'note' : ''));
        }
        $allowed = array(
            'shipped'    => array('pending', 'on-hold', 'processing'),
            'completed'  => array('shipped', 'processing', 'on-hold'),
            'cancelled'  => array('pending', 'on-hold', 'processing', 'shipped'),
            'processing' => array('cancelled', 'failed'),
        );
        if (isset($allowed[$do]) && $order->has_status($allowed[$do])) {
            WC()->payment_gateways(); // gateways listen to status changes
            WC()->mailer();           // and so do the emails
            $order->update_status($do, '', true);
        }
        $args = array('msg' => $do, 'n' => $order->get_order_number());
        if ($from === 'list') {
            $args['tab'] = sanitize_key($_REQUEST['tab'] ?? 'new'); // phpcs:ignore
            if (!empty($_REQUEST['s'])) $args['s'] = sanitize_text_field(wp_unslash($_REQUEST['s'])); // phpcs:ignore
        } else {
            $args['id'] = $order->get_id();
        }
        $back($args);
    }

    // Several orders at once.
    if (isset($_POST['dk_bulk'])) { // phpcs:ignore
        check_admin_referer('dk_ord_bulk');
        $ids = array_filter(array_map('intval', (array) ($_POST['ids'] ?? array()))); // phpcs:ignore
        $tab = sanitize_key($_POST['tab'] ?? 'new'); // phpcs:ignore
        if (!$ids) $back(array('tab' => $tab, 'msg' => 'none'));
        $bulk = sanitize_key($_POST['dk_bulk']); // phpcs:ignore
        if ($bulk === 'slip' || $bulk === 'invoice') {
            wp_safe_redirect(dk_ord_url(array('print' => $bulk, 'ids' => implode(',', $ids))));
            exit;
        }
        $done = 0;
        if ($bulk === 'shipped' || $bulk === 'completed') {
            WC()->payment_gateways();
            WC()->mailer();
            foreach ($ids as $id) {
                $o = wc_get_order($id);
                $ok = $bulk === 'shipped' ? array('pending', 'on-hold', 'processing') : array('shipped');
                if ($o && $o->has_status($ok)) { $o->update_status($bulk, '', true); $done++; }
            }
        }
        $back(array('tab' => $tab, 'msg' => 'bulk-' . $bulk, 'n' => $done));
    }

    add_action('admin_enqueue_scripts', function () {
        $dir = get_stylesheet_directory();
        wp_enqueue_script('dk-admin', get_stylesheet_directory_uri() . '/assets/admin.js', array('jquery'), filemtime($dir . '/assets/admin.js'), true);
    }, 20);
}

function dk_ord_message() {
    $m = sanitize_key($_GET['msg'] ?? ''); // phpcs:ignore
    $n = sanitize_text_field(wp_unslash($_GET['n'] ?? '')); // phpcs:ignore
    $words = array(
        'shipped'        => 'Order #' . $n . ' is on the way. The customer got the email.',
        'completed'      => 'Order #' . $n . ' is delivered.',
        'cancelled'      => 'Order #' . $n . ' is cancelled. Its stock went back.',
        'processing'     => 'Order #' . $n . ' is back in New.',
        'note'           => 'Note added.',
        'gone'           => 'That order doesn’t exist any more.',
        'none'           => 'Tick at least one order first.',
        'bulk-shipped'   => ((int) $n === 1 ? '1 order is' : (int) $n . ' orders are') . ' on the way.',
        'bulk-completed' => ((int) $n === 1 ? '1 order is' : (int) $n . ' orders are') . ' delivered.',
    );
    if (!isset($words[$m])) return;
    $err = in_array($m, array('gone', 'none'), true);
    echo '<p class="dk-adm-msg' . ($err ? ' is-error' : '') . '" role="status">' . esc_html($words[$m]) . '</p>';
}

/* ────────────────────────────── The page ────────────────────────────── */

function dk_orders_page() {
    $id = (int) ($_GET['id'] ?? 0); // phpcs:ignore
    if ($id) {
        $order = wc_get_order($id);
        if ($order && $order->get_type() === 'shop_order' && !$order->has_status('checkout-draft')) {
            dk_order_view($order);
            return;
        }
    }
    dk_orders_list();
}

function dk_ord_icon($name) {
    $p = array(
        'wa'    => '<path d="M3.5 20.5l1.2-4.3A8.5 8.5 0 1112 20.5a8.4 8.4 0 01-4.2-1.1z"/><path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.6-2-1-1 1c-1-.5-2.4-1.9-2.9-2.9l1-1-1-2z"/>',
        'call'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2"/>',
        'print' => '<path d="M7 9V3h10v6M7 17H4v-7h16v7h-3M7 14h10v7H7z"/>',
        'copy'  => '<rect x="8" y="8" width="12" height="12"/><path d="M4 16V4h12"/>',
    );
    return '<svg class="dk-adm-svg" viewBox="0 0 24 24" width="19" height="19" aria-hidden="true">' . $p[$name] . '</svg>';
}

function dk_ord_step_link($order, $status, $from, $extra = array()) {
    return wp_nonce_url(dk_ord_url(array_merge(array('dk_do' => $status, 'id' => $order->get_id(), 'from' => $from), $extra)), 'dk_ord');
}

function dk_ord_contact_btns($order, $big = false) {
    $out = '';
    if ($wa = dk_ord_whatsapp($order)) {
        $out .= '<a class="' . ($big ? 'dk-adm-btn' : 'dk-adm-ib') . '" href="' . esc_url($wa) . '" target="_blank" rel="noopener" title="WhatsApp ' . esc_attr(dk_ord_phone_nice($order)) . '">' . dk_ord_icon('wa') . ($big ? 'WhatsApp' : '<span class="screen-reader-text">WhatsApp</span>') . '</a>';
    }
    if ($tel = dk_ord_tel($order)) {
        $out .= '<a class="' . ($big ? 'dk-adm-btn' : 'dk-adm-ib') . '" href="' . esc_url($tel) . '" title="Call ' . esc_attr(dk_ord_phone_nice($order)) . '">' . dk_ord_icon('call') . ($big ? 'Call' : '<span class="screen-reader-text">Call</span>') . '</a>';
    }
    return $out;
}

// Search: order number, phone (any way she types it), name or email. Straight from the billing
// details, so it works with or without HPOS's full-text index (WooCommerce's own search needs it for names).
function dk_ord_search_ids($s) {
    global $wpdb;
    $s      = trim($s);
    $digits = preg_replace('/\D/', '', $s);
    $ids    = array();
    if (preg_match('/^#?\d+$/', $s)) $ids[] = (int) $digits;                                 // an order number
    $like = array();
    if (preg_match('/^[\d\s\-+#()]+$/', $s) && strlen($digits) >= 5) {                    // a phone: 01812-345678, +8801812…
        $phone = strpos($digits, '880') === 0 ? substr($digits, 2) : $digits;
        $like['phone'] = '%' . $wpdb->esc_like(ltrim($phone, '0')) . '%';
    } elseif (!preg_match('/^#?\d+$/', $s)) {
        $like['text'] = '%' . $wpdb->esc_like($s) . '%';
    }
    if ($like) {
        $hpos = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
        if ($hpos) {
            $t = $wpdb->prefix . 'wc_order_addresses';
            $found = isset($like['phone'])
                ? $wpdb->get_col($wpdb->prepare("SELECT order_id FROM $t WHERE address_type = 'billing' AND REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', '') LIKE %s", $like['phone'])) // phpcs:ignore
                : $wpdb->get_col($wpdb->prepare("SELECT order_id FROM $t WHERE address_type = 'billing' AND (CONCAT(first_name, ' ', last_name) LIKE %s OR email LIKE %s)", $like['text'], $like['text'])); // phpcs:ignore
        } else {
            $found = isset($like['phone'])
                ? $wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_billing_phone' AND REPLACE(REPLACE(REPLACE(meta_value, '-', ''), ' ', ''), '+', '') LIKE %s", $like['phone']))
                : $wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE (meta_key IN ('_billing_first_name', '_billing_last_name', '_billing_email') AND meta_value LIKE %s) OR (meta_key = '_billing_address_index' AND meta_value LIKE %s)", $like['text'], $like['text']));
        }
        $ids = array_merge($ids, array_map('intval', $found));
    }
    return array_values(array_unique(array_filter($ids)));
}

/* ── The list ── */

function dk_orders_list() {
    $tabs  = dk_ord_tabs();
    $tab   = sanitize_key($_GET['tab'] ?? 'new'); // phpcs:ignore
    if (!isset($tabs[$tab])) $tab = 'new';
    $s     = trim(sanitize_text_field(wp_unslash($_GET['s'] ?? ''))); // phpcs:ignore
    $paged = max(1, (int) ($_GET['paged'] ?? 1)); // phpcs:ignore
    $per   = 20;
    $counts = array();
    foreach ($tabs as $k => $t) $counts[$k] = dk_ord_count($t[1]);

    $args = array(
        'limit'    => $per,
        'paged'    => $paged,
        'paginate' => true,
        'type'     => 'shop_order',
        'status'   => $s !== '' ? $tabs['all'][1] : $tabs[$tab][1],
        'orderby'  => 'date',
        'order'    => 'DESC',
    );
    $found = true;
    if ($s !== '') {
        $ids = dk_ord_search_ids($s);
        if (!$ids) $found = false;
        elseif (\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) $args['id'] = $ids;
        else $args['post__in'] = $ids;
    }
    $res    = $found ? wc_get_orders($args) : (object) array('orders' => array(), 'total' => 0, 'max_num_pages' => 0);
    $orders = $res->orders;

    // The line under the title.
    if ($s !== '') {
        $lead = $res->total ? ($res->total === 1 ? '1 order' : $res->total . ' orders') . ' for “' . $s . '”.' : 'No orders for “' . $s . '”. Try the number, a name or the phone.';
    } elseif ($tab === 'new') {
        $oldest = $counts['new'] ? wc_get_orders(array('limit' => 1, 'type' => 'shop_order', 'status' => $tabs['new'][1], 'orderby' => 'date', 'order' => 'ASC')) : array();
        $lead = $counts['new']
            ? ($counts['new'] === 1 ? '1 new order to send. It came in ' : $counts['new'] . ' new to send. The oldest came in ') . dk_ord_ago($oldest[0]->get_date_created()) . '.'
            : 'Nothing new to send. New orders show up here.';
    } elseif ($tab === 'way') {
        $lead = $counts['way'] ? ($counts['way'] === 1 ? '1 order is' : $counts['way'] . ' orders are') . ' with the courier. Tap Delivered when it arrives.' : 'Nothing on the way right now.';
    } elseif ($tab === 'done') {
        $lead = $counts['done'] === 1 ? '1 order delivered.' : $counts['done'] . ' orders delivered.';
    } elseif ($tab === 'cancelled') {
        $lead = 'Cancelled orders, failed payments and refunds. Their stock went back.';
    } else {
        $lead = 'Every order, newest first.';
    }
    $can_bulk = in_array($tab, array('new', 'way', 'all'), true) || $s !== '';
    ?>
    <div class="wrap dk-adm dk-adm-orderspage">
        <?php dk_admin_tabs('orders'); ?>
        <h1 class="dk-adm-title">Orders</h1>
        <p class="dk-adm-lead"><?php echo esc_html($lead); ?></p>
        <?php dk_ord_message(); ?>

        <nav class="dk-adm-otabs" aria-label="Orders">
            <?php foreach ($tabs as $k => $t) : ?>
                <a href="<?php echo esc_url(dk_ord_url($k === 'new' ? array() : array('tab' => $k))); ?>"<?php echo $k === $tab && $s === '' ? ' aria-current="page"' : ''; ?>><?php echo esc_html($t[0]); ?> <b><?php echo (int) $counts[$k]; ?></b></a>
            <?php endforeach; ?>
        </nav>

        <form class="dk-adm-obar" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" role="search">
            <input type="hidden" name="page" value="dk-orders" />
            <input class="dk-adm-in" type="search" name="s" value="<?php echo esc_attr($s); ?>" placeholder="Search: order number, name or phone" aria-label="Search orders" />
            <button class="dk-adm-btn is-ghost" type="submit">Search</button>
            <?php if ($s !== '') : ?><a class="dk-adm-link" href="<?php echo esc_url(dk_ord_url()); ?>">Clear</a><?php endif; ?>
        </form>

        <form method="post" action="<?php echo esc_url(dk_ord_url()); ?>" id="dkOrdBulk">
            <?php wp_nonce_field('dk_ord_bulk'); ?>
            <input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>" />
            <?php if ($orders && $can_bulk) : ?>
                <div class="dk-adm-bulk" id="dkBulkBar">
                    <label class="dk-adm-tick"><input type="checkbox" id="dkBulkAll" /> <b id="dkBulkCount">Tick orders</b></label>
                    <?php if ($tab === 'way') : ?>
                        <button class="dk-adm-btn is-amber" type="submit" name="dk_bulk" value="completed" disabled>Delivered</button>
                    <?php elseif ($tab === 'new') : ?>
                        <button class="dk-adm-btn is-amber" type="submit" name="dk_bulk" value="shipped" disabled>On the way</button>
                    <?php endif; ?>
                    <button class="dk-adm-btn is-ghost" type="submit" name="dk_bulk" value="slip" formtarget="_blank" disabled>Print packing slips</button>
                    <button class="dk-adm-btn is-ghost" type="submit" name="dk_bulk" value="invoice" formtarget="_blank" disabled>Print invoices</button>
                </div>
            <?php endif; ?>

            <div class="dk-adm-card dk-adm-olist">
                <?php if (!$orders) : ?>
                    <p class="dk-adm-empty"><?php echo esc_html($s !== '' ? 'Nothing found.' : ($tab === 'new' ? 'No new orders. You’re all caught up.' : 'No orders here yet.')); ?></p>
                <?php endif; ?>
                <?php
                $day = null;
                foreach ($orders as $o) :
                    $d = dk_ord_day($o->get_date_created());
                    if ($d !== $day) { $day = $d; echo '<div class="dk-adm-day">' . esc_html($d) . '</div>'; }
                    $items = array_values($o->get_items());
                    $first = $items ? dk_ord_line($items[0]) : array('', array(), array(), '');
                    $what  = array_merge($first[1], $first[2]);
                    if (count($items) > 1) {
                        $second = dk_ord_line($items[1]);
                        $what   = array(implode(' · ', $what), $second[0] . (($second[1] || $second[2]) ? ' · ' . implode(' · ', array_merge($second[1], $second[2])) : '') . (count($items) > 2 ? ' · +' . (count($items) - 2) . ' more' : ''));
                    }
                    $next = dk_ord_next($o);
                    $note = trim((string) $o->get_customer_note());
                    $url  = dk_ord_url(array('id' => $o->get_id()));
                    ?>
                    <div class="dk-adm-orow">
                        <?php if ($can_bulk) : ?><input type="checkbox" name="ids[]" value="<?php echo (int) $o->get_id(); ?>" aria-label="<?php echo esc_attr('Order #' . $o->get_order_number()); ?>" /><?php else : ?><span></span><?php endif; ?>
                        <a class="dk-adm-no" href="<?php echo esc_url($url); ?>">#<?php echo esc_html($o->get_order_number()); ?><small><?php echo esc_html(dk_ord_time($o->get_date_created())); ?></small></a>
                        <a class="dk-adm-cust" href="<?php echo esc_url($url); ?>"><b><?php echo esc_html(dk_ord_name($o)); ?></b><small><?php echo esc_html(implode(' · ', array_filter(array(dk_ord_phone_nice($o), dk_ord_place($o))))); ?></small></a>
                        <a class="dk-adm-what" href="<?php echo esc_url($url); ?>"><?php echo $first[3]; // phpcs:ignore ?><span><?php echo esc_html($first[0] . (count($items) > 1 ? ' + ' . (count($items) - 1) . ' more' : '')); ?><small><?php echo esc_html(count($items) > 1 ? implode('  |  ', $what) : implode(' · ', $what)); ?></small><?php if ($note !== '') : ?><span class="dk-adm-note"><?php echo esc_html('Note: ' . wp_trim_words($note, 7, '…')); ?></span><?php endif; ?></span></a>
                        <div class="dk-adm-money2"><b><?php echo esc_html(dk_tk_admin($o->get_total())); ?></b><small><?php echo esc_html(dk_ord_paid_line($o)); ?></small></div>
                        <div class="dk-adm-oacts">
                            <?php echo dk_ord_contact_btns($o); // phpcs:ignore ?>
                            <?php if ($tab === 'all' || $s !== '' || !$next) echo dk_ord_chip($o); // phpcs:ignore ?>
                            <?php if ($next && $tab !== 'all' && $s === '') : ?>
                                <a class="dk-adm-btn <?php echo $next[0] === 'shipped' ? 'is-amber' : 'is-ghost'; ?>" href="<?php echo esc_url(dk_ord_step_link($o, $next[0], 'list', array('tab' => $tab))); ?>"><?php echo esc_html($next[1]); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </form>

        <?php if ($res->max_num_pages > 1) :
            $base = array_filter(array('tab' => $tab === 'new' ? '' : $tab, 's' => $s)); ?>
            <nav class="dk-adm-pages" aria-label="Pages">
                <?php if ($paged > 1) : ?><a class="dk-adm-btn is-ghost" href="<?php echo esc_url(dk_ord_url($base + array('paged' => $paged - 1))); ?>">Newer</a><?php endif; ?>
                <span>Page <?php echo (int) $paged; ?> of <?php echo (int) $res->max_num_pages; ?></span>
                <?php if ($paged < $res->max_num_pages) : ?><a class="dk-adm-btn is-ghost" href="<?php echo esc_url(dk_ord_url($base + array('paged' => $paged + 1))); ?>">Older</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php
}

/* ── One order ── */

function dk_order_view($o) {
    $tab   = dk_ord_tab_of($o);
    $tabs  = dk_ord_tabs();
    $next  = dk_ord_next($o);
    $step  = dk_order_step($o);
    $name  = dk_ord_name($o);
    $first = $o->get_billing_first_name() ?: $name;
    $collect = dk_ord_collect($o);
    list($count, $spent) = dk_ord_customer_history($o);
    $ship_at = $o->get_meta('_dk_shipped_at');
    $addr  = array_filter(array($o->get_billing_address_1(), $o->get_billing_address_2()));
    $place = dk_ord_place($o);
    $courier = implode("\n", array_filter(array(
        $name,
        dk_ord_phone_nice($o),
        implode(', ', array_filter(array_merge($addr, array($place)))),
        $collect ? 'Cash to collect: ' . dk_tk_admin($collect) : 'Already paid, collect nothing',
        'Order #' . $o->get_order_number(),
    )));
    $pieces = 0;
    foreach ($o->get_items() as $it) $pieces += (int) $it->get_quantity();

    $notes = wc_get_order_notes(array('order_id' => $o->get_id(), 'order' => 'ASC'));
    ?>
    <div class="wrap dk-adm dk-adm-orderpage">
        <?php dk_admin_tabs('orders'); ?>
        <p class="dk-adm-crumb"><a href="<?php echo esc_url(dk_ord_url($tab === 'new' ? array() : array('tab' => $tab))); ?>">Orders</a> · <?php echo esc_html($tabs[$tab][0]); ?></p>
        <div class="dk-adm-titlerow"><h1 class="dk-adm-title">Order #<?php echo esc_html($o->get_order_number()); ?></h1><?php echo dk_ord_chip($o); // phpcs:ignore ?></div>
        <p class="dk-adm-lead"><?php echo esc_html(dk_ord_when($o->get_date_created()) . ' · ' . dk_ord_paid_line($o)); ?></p>
        <?php dk_ord_message(); ?>

        <div class="dk-adm-prints">
            <a class="dk-adm-btn is-ghost" href="<?php echo esc_url(dk_ord_url(array('print' => 'invoice', 'ids' => $o->get_id()))); ?>" target="_blank"><?php echo dk_ord_icon('print'); // phpcs:ignore ?>Print invoice</a>
            <a class="dk-adm-btn is-ghost" href="<?php echo esc_url(dk_ord_url(array('print' => 'slip', 'ids' => $o->get_id()))); ?>" target="_blank"><?php echo dk_ord_icon('print'); // phpcs:ignore ?>Print packing slip</a>
            <button class="dk-adm-btn is-ghost" type="button" data-dk-copy="<?php echo esc_attr($courier); ?>"><?php echo dk_ord_icon('copy'); // phpcs:ignore ?><span>Copy for courier</span></button>
            <?php if (!dk_admin_trimmed()) : ?><a class="dk-adm-link dk-adm-wclink" href="<?php echo esc_url($o->get_edit_order_url()); ?>">Open in WooCommerce</a><?php endif; ?>
        </div>

        <div class="dk-adm-card dk-adm-step">
            <?php if ($step) : ?>
                <div class="dk-adm-road" data-step="<?php echo (int) $step; ?>" role="list" aria-label="Order progress">
                    <div class="dk-adm-stop <?php echo $step > 1 ? 'done' : 'now'; ?>" role="listitem"><b>Order placed</b><?php echo esc_html(dk_ord_when($o->get_date_created())); ?></div>
                    <div class="dk-adm-stop <?php echo $step > 2 ? 'done' : ($step === 2 ? 'now' : ''); ?>" role="listitem"><b>On the way</b><?php echo esc_html($step >= 2 ? ($ship_at ? dk_ord_when(new WC_DateTime('@' . (int) $ship_at)) : 'With the courier') : 'When you hand it to the courier'); ?></div>
                    <div class="dk-adm-stop <?php echo $step === 3 ? 'done' : ''; ?>" role="listitem"><b>Delivered</b><?php echo esc_html($step === 3 ? dk_ord_when($o->get_date_completed() ?: $o->get_date_modified()) : ''); ?></div>
                </div>
            <?php else : ?>
                <div class="dk-adm-stopped"><b><?php echo esc_html(dk_order_words($o)[0]); ?></b><?php echo esc_html($o->has_status('failed') ? 'The payment didn’t go through. Nothing to send.' : 'Nothing to send. Any stock it took went back.'); ?></div>
            <?php endif; ?>
            <div class="dk-adm-next">
                <?php if ($next) : ?>
                    <a class="dk-adm-btn is-amber" href="<?php echo esc_url(dk_ord_step_link($o, $next[0], 'order')); ?>">Mark as <?php echo esc_html(strtolower($next[1])); ?></a>
                    <small><?php echo esc_html($next[2]); ?></small>
                <?php endif; ?>
                <?php if ($o->has_status(array('pending', 'on-hold', 'processing', 'shipped'))) : ?>
                    <a class="dk-adm-cancel" href="<?php echo esc_url(dk_ord_step_link($o, 'cancelled', 'order')); ?>" data-dk-confirm="<?php echo esc_attr('Cancel order #' . $o->get_order_number() . '? Its stock goes back. ' . $first . ' isn’t emailed.'); ?>">Cancel this order</a>
                <?php elseif ($o->has_status(array('cancelled', 'failed'))) : ?>
                    <a class="dk-adm-btn is-ghost" href="<?php echo esc_url(dk_ord_step_link($o, 'processing', 'order')); ?>" data-dk-confirm="Put this order back in New? Its stock is taken again.">Back to New</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="dk-adm-ocols">
            <div>
                <div class="dk-adm-card">
                    <h3>What to pack <small><?php echo esc_html($pieces === 1 ? '1 piece' : $pieces . ' pieces'); ?></small></h3>
                    <?php foreach ($o->get_items() as $item) :
                        list($pname, $opts, $sizes, $img) = dk_ord_line($item, array(60, 78));
                        $qty = (int) $item->get_quantity(); ?>
                        <div class="dk-adm-line">
                            <?php echo $img ?: '<span></span>'; // phpcs:ignore ?>
                            <div>
                                <b><?php echo esc_html($pname); ?></b>
                                <?php if ($opts) : ?><span class="dk-adm-lopt"><?php echo esc_html(implode(', ', $opts)); ?></span><?php endif; ?>
                                <div class="dk-adm-sz">
                                    <?php foreach ($sizes as $sz) : ?><span class="is-big"><?php echo esc_html($sz); ?></span><?php endforeach; ?>
                                    <span<?php echo $qty > 1 ? ' class="is-big"' : ''; ?>>Qty <?php echo (int) $qty; ?></span>
                                </div>
                            </div>
                            <div class="dk-adm-lp"><?php echo esc_html(dk_tk_admin($item->get_total())); ?><?php if ($qty > 1) : ?><small><?php echo esc_html($qty . ' × ' . dk_tk_admin($item->get_total() / $qty)); ?></small><?php endif; ?></div>
                        </div>
                    <?php endforeach; ?>
                    <div class="dk-adm-sum">
                        <div><span>Pieces</span><b><?php echo esc_html(dk_tk_admin($o->get_subtotal())); ?></b></div>
                        <?php foreach ($o->get_coupon_codes() as $code) : ?>
                            <div><span>Promo code <?php echo esc_html(strtoupper($code)); ?></span><b>−<?php echo esc_html(dk_tk_admin($o->get_discount_total())); ?></b></div>
                            <?php break; endforeach; ?>
                        <?php foreach ($o->get_shipping_methods() as $sm) : ?>
                            <div><span>Delivery · <?php echo esc_html($sm->get_method_title()); ?></span><b><?php echo esc_html(dk_tk_admin($sm->get_total())); ?></b></div>
                        <?php endforeach; ?>
                        <?php foreach ($o->get_fees() as $fee) : ?>
                            <div><span><?php echo esc_html($fee->get_name()); ?></span><b><?php echo esc_html(dk_tk_admin($fee->get_total())); ?></b></div>
                        <?php endforeach; ?>
                        <?php if ((float) $o->get_total_refunded()) : ?>
                            <div><span>Refunded</span><b>−<?php echo esc_html(dk_tk_admin($o->get_total_refunded())); ?></b></div>
                        <?php endif; ?>
                        <div class="is-total"><span>Total</span><b><?php echo esc_html(dk_tk_admin($o->get_total())); ?></b></div>
                    </div>
                    <?php if ($collect) : ?>
                        <div class="dk-adm-collect"><span>Courier collects on delivery</span><b><?php echo esc_html(dk_tk_admin($collect)); ?></b></div>
                    <?php elseif (dk_ord_is_paid($o) && !$o->has_status(array('completed', 'refunded'))) : ?>
                        <div class="dk-adm-collect is-paid"><span>Paid with <?php echo esc_html($o->get_payment_method_title()); ?>: collect nothing</span><b><?php echo esc_html(dk_tk_admin(0)); ?></b></div>
                    <?php endif; ?>
                </div>

                <div class="dk-adm-card">
                    <h3>Notes</h3>
                    <?php if (trim((string) $o->get_customer_note()) !== '') : ?>
                        <div class="dk-adm-said"><small><?php echo esc_html($first); ?> wrote at checkout</small><?php echo esc_html($o->get_customer_note()); ?></div>
                    <?php endif; ?>
                    <ul class="dk-adm-hist">
                        <?php foreach ($notes as $n) :
                            $mine = $n->added_by !== 'system' && !$n->customer_note && strpos($n->content, 'Order status changed') !== 0;
                            $when = $n->date_created ? dk_ord_day($n->date_created) : '';
                            ?>
                            <li class="<?php echo $mine ? 'is-mine' : ''; ?>"><span><?php echo esc_html(($when === 'Today' ? '' : $when . ' ') . dk_ord_time($n->date_created)); ?></span><div><?php echo wp_kses_post(wpautop(wptexturize($n->content))); ?><?php if ($mine) : ?><i>only you</i><?php elseif ($n->customer_note) : ?><i>sent to <?php echo esc_html($first); ?></i><?php endif; ?></div></li>
                        <?php endforeach; ?>
                    </ul>
                    <form class="dk-adm-addnote" method="post" action="<?php echo esc_url(dk_ord_url()); ?>">
                        <?php wp_nonce_field('dk_ord'); ?>
                        <input type="hidden" name="dk_do" value="note" />
                        <input type="hidden" name="id" value="<?php echo (int) $o->get_id(); ?>" />
                        <input class="dk-adm-in" name="note" placeholder="Add a note (only you see it)" aria-label="Add a note" />
                        <button class="dk-adm-btn is-ghost" type="submit">Add</button>
                    </form>
                </div>
            </div>

            <div>
                <div class="dk-adm-card dk-adm-who2">
                    <b><?php echo esc_html($name); ?></b>
                    <?php if ($o->get_billing_phone()) : ?>
                        <a class="dk-adm-link" href="<?php echo esc_url(dk_cust_url(dk_cust_key_for_order($o))); ?>"><?php echo esc_html($count > 1 ? dk_ord_ordinal($count) . ' order · ' . dk_tk_admin($spent) . ' so far' : 'First order'); ?></a>
                        <div class="dk-adm-phone"><?php echo esc_html(dk_ord_phone_nice($o)); ?></div>
                        <div class="dk-adm-contact2"><?php echo dk_ord_contact_btns($o, true); // phpcs:ignore ?></div>
                    <?php endif; ?>
                    <div class="dk-adm-kv"><small>Deliver to</small><?php echo nl2br(esc_html(implode("\n", array_filter(array_merge($addr, array($place)))))); ?></div>
                    <?php if ($o->get_billing_email()) : ?>
                        <div class="dk-adm-kv"><small>Email</small><a href="mailto:<?php echo esc_attr($o->get_billing_email()); ?>"><?php echo esc_html($o->get_billing_email()); ?></a></div>
                    <?php endif; ?>
                    <?php if ($o->get_customer_id()) : ?>
                        <div class="dk-adm-kv"><small>Account</small>Has an account on the shop</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="dk-adm-sticky">
            <?php echo dk_ord_contact_btns($o); // phpcs:ignore ?>
            <?php if ($next) : ?>
                <a class="dk-adm-btn is-amber" href="<?php echo esc_url(dk_ord_step_link($o, $next[0], 'order')); ?>">Mark as <?php echo esc_html(strtolower($next[1])); ?></a>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

/* ────────────────────────────── Invoice and packing slip ────────────────────────────── */

function dk_orders_print($kind, $ids) {
    $orders = array();
    foreach ($ids as $id) {
        $o = wc_get_order($id);
        if ($o && $o->get_type() === 'shop_order') $orders[] = $o;
    }
    $c   = dk_contact();
    $uri = get_stylesheet_directory_uri();
    $dir = get_stylesheet_directory();
    $title = ($kind === 'slip' ? 'Packing slip' : 'Invoice') . (count($orders) === 1 ? ' #' . $orders[0]->get_order_number() : 's');
    nocache_headers();
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html($title . ' · Daam Koto'); ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=DM+Sans:wght@400;500;600&family=Tiro+Bangla&display=swap" />
<link rel="stylesheet" href="<?php echo esc_url($uri . '/assets/print.css?v=' . filemtime($dir . '/assets/print.css')); ?>" />
</head><body class="dk-pr is-<?php echo esc_attr($kind); ?>">
<div class="dk-pr-bar">
    <b><?php echo esc_html(count($orders) === 1 ? $title : (count($orders) . ' ' . ($kind === 'slip' ? 'packing slips' : 'invoices'))); ?></b>
    <button type="button" onclick="window.print()">Print</button>
</div>
<?php if (!$orders) : ?><p class="dk-pr-empty">No orders to print.</p><?php endif; ?>
<?php foreach ($orders as $o) :
    $collect = dk_ord_collect($o);
    $place   = dk_ord_place($o);
    $addr    = array_filter(array($o->get_billing_address_1(), $o->get_billing_address_2(), $place));
    ?>
    <section class="dk-pr-page">
        <header class="dk-pr-head">
            <div class="dk-pr-brand">
                <img src="<?php echo esc_url($uri . '/assets/brand/machine-black.png'); ?>" alt="" />
                <div><b>Daam Koto?</b><span>দাম কতো?</span></div>
            </div>
            <div class="dk-pr-doc">
                <small><?php echo $kind === 'slip' ? 'Packing slip' : 'Invoice'; ?></small>
                <b>#<?php echo esc_html($o->get_order_number()); ?></b>
                <span><?php echo esc_html(wp_date('j F Y', $o->get_date_created() ? $o->get_date_created()->getTimestamp() : time())); ?></span>
            </div>
        </header>

        <div class="dk-pr-to">
            <div>
                <small><?php echo $kind === 'slip' ? 'Deliver to' : 'Bill to'; ?></small>
                <b><?php echo esc_html(dk_ord_name($o)); ?></b>
                <span class="dk-pr-phone"><?php echo esc_html(dk_ord_phone_nice($o)); ?></span>
                <span><?php echo nl2br(esc_html(implode("\n", $addr))); ?></span>
            </div>
            <div>
                <small>From</small>
                <b><?php echo esc_html($c['business'] ?: 'Daam Koto'); ?></b>
                <span><?php echo esc_html($c['phone']); ?></span>
                <span><?php echo esc_html($c['studio']); ?></span>
                <?php if ($kind === 'invoice') : ?><span><?php echo esc_html($c['email']); ?></span><?php endif; ?>
            </div>
        </div>

        <table class="dk-pr-items">
            <thead><tr><?php if ($kind === 'slip') : ?><th class="dk-pr-check"></th><?php endif; ?><th>Piece</th><th>Size</th><th class="dk-pr-n">Qty</th><?php if ($kind === 'invoice') : ?><th class="dk-pr-n">Price</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($o->get_items() as $item) :
                list($pname, $opts, $sizes) = dk_ord_line($item); ?>
                <tr>
                    <?php if ($kind === 'slip') : ?><td class="dk-pr-check"><i></i></td><?php endif; ?>
                    <td><b><?php echo esc_html($pname); ?></b><?php if ($opts) : ?><small><?php echo esc_html(implode(', ', $opts)); ?></small><?php endif; ?></td>
                    <td class="dk-pr-size"><?php echo esc_html($sizes ? implode(' · ', $sizes) : '—'); ?></td>
                    <td class="dk-pr-n"><?php echo (int) $item->get_quantity(); ?></td>
                    <?php if ($kind === 'invoice') : ?><td class="dk-pr-n"><?php echo esc_html(dk_tk_admin($item->get_total())); ?></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($kind === 'invoice') : ?>
            <div class="dk-pr-sum">
                <div><span>Pieces</span><b><?php echo esc_html(dk_tk_admin($o->get_subtotal())); ?></b></div>
                <?php if ((float) $o->get_discount_total()) : ?><div><span>Promo code <?php echo esc_html(strtoupper(implode(', ', $o->get_coupon_codes()))); ?></span><b>−<?php echo esc_html(dk_tk_admin($o->get_discount_total())); ?></b></div><?php endif; ?>
                <?php foreach ($o->get_shipping_methods() as $sm) : ?><div><span>Delivery · <?php echo esc_html($sm->get_method_title()); ?></span><b><?php echo esc_html(dk_tk_admin($sm->get_total())); ?></b></div><?php endforeach; ?>
                <?php foreach ($o->get_fees() as $fee) : ?><div><span><?php echo esc_html($fee->get_name()); ?></span><b><?php echo esc_html(dk_tk_admin($fee->get_total())); ?></b></div><?php endforeach; ?>
                <div class="is-total"><span>Total</span><b><?php echo esc_html(dk_tk_admin($o->get_total())); ?></b></div>
            </div>
            <p class="dk-pr-pay"><?php echo esc_html($collect ? 'Cash on delivery: pay ' . dk_tk_admin($collect) . ' when it arrives.' : (dk_ord_is_paid($o) ? ($o->get_payment_method() === 'cod' ? 'Paid in cash on delivery. Thank you!' : 'Paid with ' . $o->get_payment_method_title() . '. Thank you!') : dk_ord_paid_line($o))); ?></p>
        <?php else : ?>
            <?php if (trim((string) $o->get_customer_note()) !== '') : ?>
                <div class="dk-pr-note"><small>Customer’s note</small><?php echo esc_html($o->get_customer_note()); ?></div>
            <?php endif; ?>
            <div class="dk-pr-collect<?php echo $collect ? '' : ' is-paid'; ?>">
                <span><?php echo $collect ? 'Collect on delivery' : 'Paid. Collect nothing.'; ?></span>
                <?php if ($collect) : ?><b><?php echo esc_html(dk_tk_admin($collect)); ?></b><?php endif; ?>
            </div>
        <?php endif; ?>

        <footer class="dk-pr-foot">Handcrafted for your story. · <?php echo esc_html(preg_replace('#^https?://#', '', home_url())); ?></footer>
    </section>
<?php endforeach; ?>
<script>window.addEventListener("load", function () { setTimeout(function () { window.print(); }, 300); });</script>
</body></html>
    <?php
}
