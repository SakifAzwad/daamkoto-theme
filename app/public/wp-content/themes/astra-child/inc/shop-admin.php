<?php
/**
 * Daam Koto — her admin (Day 12). Loaded by functions.php.
 *
 * Three pages in wp-admin, in the brand's look (assets/admin.css, assets/admin.js):
 *   Dashboard (dk-home)       sales today / 7 days / this month, orders waiting (one tap: On the way,
 *                             Delivered), running low, best sellers this month.
 *   Add a product (dk-product) one page: name + category, photos, text, options with prices, sizes and
 *                             stock (inc/stock.php), size guide. ?id= edits, ?copy= starts from a copy.
 *                             Builds Day 9's setup: one variation per option (Set / Length / Option),
 *                             Body and Pant sizes as plain attributes, "Comes with a pant" per option.
 *   My products (dk-products)  every product: photo, price, options, stock flags; Edit / Copy / View.
 *                             &cat=ID shows one category's pieces (from Categories).
 *   Categories (dk-cats)        Day 13, inc/shop-cats.php.
 *   Orders (dk-orders)          Day 13, inc/shop-orders.php.
 *   Customers (dk-customers)    Day 13, inc/shop-customers.php.
 *   Promo codes (dk-promos)     Day 13, inc/shop-promos.php.
 *   Shop settings (dk-settings) Day 13, inc/shop-settings.php.
 * Users who can edit products but not manage the site (the Shop Manager role: her account) get a
 * trimmed wp-admin: only Dashboard, Add a product, My products, Orders; no other menus, admin-bar
 * items or notices; logging in lands on the Dashboard. Administrators see everything, with these
 * pages under "Daam Koto".
 */

defined('ABSPATH') || exit;

// Her account: can edit products, can't manage the site.
function dk_admin_trimmed() {
    return is_user_logged_in() && current_user_can('edit_products') && !current_user_can('manage_options');
}

function dk_orders_admin_url() {
    $hpos = class_exists('\Automattic\WooCommerce\Utilities\OrderUtil')
        && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
    return $hpos ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order';
}

function dk_admin_page_url($page, $args = array()) {
    return add_query_arg(array_merge(array('page' => $page), $args), admin_url('admin.php'));
}

function dk_is_dk_admin_page() {
    return is_admin() && isset($_GET['page']) && in_array($_GET['page'], array('dk-home', 'dk-product', 'dk-products', 'dk-cats', 'dk-orders', 'dk-customers', 'dk-promos', 'dk-settings'), true); // phpcs:ignore
}

/* ────────────────────────────── Menu ────────────────────────────── */

add_action('admin_menu', function () {
    $cap = 'edit_products';
    if (dk_admin_trimmed()) {
        $home  = add_menu_page('Dashboard', 'Dashboard', $cap, 'dk-home', 'dk_admin_home', 'dashicons-admin-home', 1);
        $edit  = add_menu_page('Add a product', 'Add a product', $cap, 'dk-product', 'dk_admin_product', 'dashicons-plus-alt2', 2);
        $list  = add_menu_page('My products', 'My products', $cap, 'dk-products', 'dk_admin_products', 'dashicons-screenoptions', 3);
        // Orders (dk-orders): inc/shop-orders.php, Day 13.
    } else {
        $home = add_menu_page('Daam Koto', 'Daam Koto', $cap, 'dk-home', 'dk_admin_home', 'dashicons-store', 3);
        add_submenu_page('dk-home', 'Dashboard', 'Dashboard', $cap, 'dk-home', 'dk_admin_home');
        $edit = add_submenu_page('dk-home', 'Add a product', 'Add a product', $cap, 'dk-product', 'dk_admin_product');
        $list = add_submenu_page('dk-home', 'My products', 'My products', $cap, 'dk-products', 'dk_admin_products');
    }
    add_action('load-' . $edit, 'dk_admin_product_load');
}, 9);

// Her menu: nothing else.
add_action('admin_menu', function () {
    if (!dk_admin_trimmed()) return;
    global $menu;
    $keep = array('dk-home', 'dk-product', 'dk-products', 'dk-cats', 'dk-orders', 'dk-customers', 'dk-promos', 'dk-settings');
    foreach ((array) $menu as $item) {
        if (!empty($item[2]) && !in_array($item[2], $keep, true)) remove_menu_page($item[2]);
    }
}, 9999);

// Logging in, or opening wp-admin's own dashboard: her Dashboard.
add_filter('login_redirect', function ($to, $requested, $user) {
    if ($user instanceof WP_User && $user->has_cap('edit_products') && !$user->has_cap('manage_options')) {
        return dk_admin_page_url('dk-home');
    }
    return $to;
}, 20, 3);
// The shop's own Log in form (My account) uses WooCommerce's filter, not login_redirect.
add_filter('woocommerce_login_redirect', function ($to, $user) {
    if ($user instanceof WP_User && $user->has_cap('edit_products') && !$user->has_cap('manage_options')) {
        return dk_admin_page_url('dk-home');
    }
    return $to;
}, 20, 2);
add_action('load-index.php', function () {
    if (dk_admin_trimmed()) {
        wp_safe_redirect(dk_admin_page_url('dk-home'));
        exit;
    }
});

// Admin bar: the shop and her name only.
add_action('admin_bar_menu', function ($bar) {
    if (!dk_admin_trimmed()) return;
    foreach ($bar->get_nodes() as $node) {
        if (!in_array($node->id, array('site-name', 'view-site', 'top-secondary', 'my-account', 'user-actions', 'user-info', 'logout', 'menu-toggle'), true)) {
            $bar->remove_node($node->id);
        }
    }
}, 9999);

// No notices on her pages (anyone's) or anywhere for her.
add_action('in_admin_header', function () {
    if (dk_is_dk_admin_page() || dk_admin_trimmed()) {
        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
        remove_all_actions('network_admin_notices');
    }
}, 1000);
add_filter('admin_footer_text', function ($t) { return dk_is_dk_admin_page() ? '' : $t; }, 99);
add_filter('update_footer', function ($t) { return dk_is_dk_admin_page() ? '' : $t; }, 99);
add_filter('admin_body_class', function ($c) {
    if (dk_admin_trimmed()) $c .= ' dk-trim';
    if (dk_is_dk_admin_page()) $c .= ' dk-adm-page';
    return $c;
});

// Styles and scripts: her pages; the branded menu wherever she is.
add_action('admin_enqueue_scripts', function () {
    $dir = get_stylesheet_directory();
    $uri = get_stylesheet_directory_uri();
    if (dk_is_dk_admin_page() || dk_admin_trimmed()) {
        wp_enqueue_style('dk-fonts', 'https://fonts.googleapis.com/css2?family=Playfair+Display&family=DM+Sans:wght@400;500;600&family=Tiro+Bangla&display=swap', array(), null);
        wp_enqueue_style('dk-admin', $uri . '/assets/admin.css', array(), filemtime($dir . '/assets/admin.css'));
        wp_add_inline_style('dk-admin', '#adminmenuwrap::before{background-image:url(' . esc_url($uri . '/assets/brand/logo-cream-amber.png') . ')}');
    }
    if (isset($_GET['page']) && $_GET['page'] === 'dk-product') { // phpcs:ignore
        wp_enqueue_media();
        wp_enqueue_script('dk-admin', $uri . '/assets/admin.js', array('jquery', 'jquery-ui-sortable'), filemtime($dir . '/assets/admin.js'), true);
    }
});

/* ────────────────────────────── Shared bits ────────────────────────────── */

function dk_tk_admin($n) {
    return '৳' . number_format((float) $n, 0);
}

// Top tabs on phones (wp-admin's own menu hides behind its ☰ there).
function dk_admin_tabs($on) {
    $tabs = array(
        'dk-home'     => array('Dashboard', dk_admin_page_url('dk-home')),
        'dk-product'  => array('Add a product', dk_admin_page_url('dk-product')),
        'dk-products' => array('My products', dk_admin_page_url('dk-products')),
        'cats'        => array('Categories', dk_admin_page_url('dk-cats')),
        'orders'      => array('Orders', dk_admin_page_url('dk-orders')),
        'customers'   => array('Customers', dk_admin_page_url('dk-customers')),
        'promos'      => array('Promo codes', dk_admin_page_url('dk-promos')),
        'settings'    => array('Shop settings', dk_admin_page_url('dk-settings')),
    );
    echo '<nav class="dk-adm-tabs" aria-label="Shop">';
    foreach ($tabs as $k => $t) {
        echo '<a href="' . esc_url($t[1]) . '"' . ($k === $on ? ' aria-current="page"' : '') . '>' . esc_html($t[0]) . '</a>';
    }
    echo '</nav>';
    dk_closed_line(); // closed for orders: a line at the top of every one of her screens (Day 13)
}

function dk_admin_icon($name) {
    $p = array(
        'add'  => '<path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'bag'  => '<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4H6zM3 6h18M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
        'list' => '<rect x="4" y="4" width="7" height="9" stroke="currentColor" stroke-width="1.5"/><rect x="13" y="4" width="7" height="9" stroke="currentColor" stroke-width="1.5"/><path d="M4 17h16M4 20h10" stroke="currentColor" stroke-width="1.5"/>',
    );
    return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" aria-hidden="true">' . $p[$name] . '</svg>';
}

// Orders that count as sales.
function dk_sales_statuses() {
    return array('wc-processing', 'wc-on-hold', 'wc-shipped', 'wc-completed');
}

function dk_sales_since($ts) {
    $orders = wc_get_orders(array(
        'limit'        => -1,
        'type'         => 'shop_order',
        'status'       => dk_sales_statuses(),
        'date_created' => '>=' . $ts,
    ));
    $sum = 0;
    foreach ($orders as $o) $sum += (float) $o->get_total() - (float) $o->get_total_refunded();
    return array('sum' => $sum, 'count' => count($orders), 'orders' => $orders);
}

// Per product that counts stock: sizes with 1 left, and kinds of top (or pants) all gone.
// (A 0 alone isn't news: she may never make that size.)
function dk_running_low($limit = 6) {
    $ids = get_posts(array(
        'post_type'   => 'product',
        'post_status' => array('publish', 'private'),
        'numberposts' => 200,
        'fields'      => 'ids',
        'meta_key'    => '_dk_stock_on', // phpcs:ignore WordPress.DB.SlowDBQuery
        'meta_value'  => 'yes',          // phpcs:ignore WordPress.DB.SlowDBQuery
    ));
    $out = array();
    foreach ($ids as $pid) {
        $p = wc_get_product($pid);
        if (!$p) continue;
        $kinds = dk_stock_kinds($p);
        $top   = dk_stock_top($pid);
        $picks = dk_pick_terms($pid);
        $lines = array();
        foreach ($kinds as $k => $kname) {
            $label = count($kinds) > 1 ? $kname : 'Top';
            $left  = 0;
            foreach ($picks['body'] ?? array() as $t) {
                $n = (int) ($top[$k][$t->slug] ?? 0);
                $left += $n;
                if ($n > 0 && $n <= dk_low_at()) $lines[] = array($label . ' ' . $t->name, $n);
            }
            if (!$left) $lines[] = array($label, 0);
        }
        if (!empty($picks['pant'])) {
            $pant = dk_stock_pant($pid);
            $left = 0;
            foreach ($picks['pant'] as $t) {
                $n = (int) ($pant[$t->slug] ?? 0);
                $left += $n;
                if ($n > 0 && $n <= dk_low_at()) $lines[] = array('Pant ' . $t->name, $n);
            }
            if (!$left) $lines[] = array('Pants', 0);
        }
        if ($lines) $out[] = array('product' => $p, 'lines' => $lines);
    }
    usort($out, function ($a, $b) { return count($b['lines']) <=> count($a['lines']); });
    return array_slice($out, 0, $limit);
}

/* ────────────────────────────── Dashboard ────────────────────────────── */

function dk_admin_home() {
    $tz    = wp_timezone();
    $now   = new DateTimeImmutable('now', $tz);
    $today = dk_sales_since($now->setTime(0, 0)->getTimestamp());
    $week  = dk_sales_since($now->modify('-6 days')->setTime(0, 0)->getTimestamp());
    $month = dk_sales_since($now->modify('first day of this month')->setTime(0, 0)->getTimestamp());
    $avg   = $month['count'] ? $month['sum'] / $month['count'] : 0;
    $hour  = (int) $now->format('G');
    $hello = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $user  = wp_get_current_user();
    $first = trim(strtok((string) ($user->first_name ?: $user->display_name), ' '));

    $waiting = wc_get_orders(array('limit' => 12, 'type' => 'shop_order', 'status' => array('wc-pending', 'wc-on-hold', 'wc-processing', 'wc-shipped'), 'orderby' => 'date', 'order' => 'DESC'));
    $to_send = 0;
    $on_way  = 0;
    foreach ($waiting as $o) {
        if ($o->has_status('shipped')) $on_way++; else $to_send++;
    }

    // Best sellers this month: pieces and money per product.
    $best = array();
    foreach ($month['orders'] as $o) {
        foreach ($o->get_items() as $item) {
            $pid = $item->get_product_id();
            if (!$pid) continue;
            if (!isset($best[$pid])) $best[$pid] = array('qty' => 0, 'sum' => 0);
            $best[$pid]['qty'] += (int) $item->get_quantity();
            $best[$pid]['sum'] += (float) $item->get_total();
        }
    }
    uasort($best, function ($a, $b) { return $b['qty'] <=> $a['qty']; });
    $best = array_slice($best, 0, 5, true);

    $low       = dk_running_low();
    $in_shop   = (int) (wp_count_posts('product')->publish ?? 0);
    $states    = WC()->countries->get_states('BD');
    $mark      = function ($o, $status) {
        return wp_nonce_url(admin_url('admin-ajax.php?action=woocommerce_mark_order_status&status=' . $status . '&order_id=' . $o->get_id()), 'woocommerce-mark-order-status');
    };
    ?>
    <div class="wrap dk-adm">
        <?php dk_admin_tabs('dk-home'); ?>
        <h1 class="dk-adm-title"><?php echo esc_html($hello . ($first ? ', ' . $first : '')); ?></h1>
        <p class="dk-adm-lead"><?php
            echo esc_html($today['count']
                ? ($today['count'] === 1 ? '1 order today.' : $today['count'] . ' orders today.') . ($to_send ? ' Here’s what’s waiting.' : '')
                : ($to_send ? 'No orders yet today. Here’s what’s waiting.' : 'No orders yet today.'));
        ?></p>

        <div class="dk-adm-big3">
            <a class="dk-adm-big is-amber" href="<?php echo esc_url(dk_admin_page_url('dk-product')); ?>"><span class="dk-adm-ic"><?php echo dk_admin_icon('add'); // phpcs:ignore ?></span><b>Add a product</b><small>Photos, prices, sizes: one page.</small></a>
            <a class="dk-adm-big" href="<?php echo esc_url(dk_admin_page_url('dk-orders')); ?>"><span class="dk-adm-ic"><?php echo dk_admin_icon('bag'); // phpcs:ignore ?></span><b>Orders</b><small><?php echo esc_html($to_send . ' to send · ' . $on_way . ' on the way'); ?></small></a>
            <a class="dk-adm-big" href="<?php echo esc_url(dk_admin_page_url('dk-products')); ?>"><span class="dk-adm-ic"><?php echo dk_admin_icon('list'); // phpcs:ignore ?></span><b>My products</b><small><?php echo esc_html($in_shop . ' in the shop · ' . count($low) . ' running low'); ?></small></a>
        </div>

        <div class="dk-adm-kpis">
            <div class="dk-adm-kpi"><span>Today</span><b><?php echo esc_html(dk_tk_admin($today['sum'])); ?></b><small><?php echo esc_html($today['count'] . ($today['count'] === 1 ? ' order' : ' orders')); ?></small></div>
            <div class="dk-adm-kpi"><span>Last 7 days</span><b><?php echo esc_html(dk_tk_admin($week['sum'])); ?></b><small><?php echo esc_html($week['count'] . ($week['count'] === 1 ? ' order' : ' orders')); ?></small></div>
            <div class="dk-adm-kpi"><span>This month</span><b><?php echo esc_html(dk_tk_admin($month['sum'])); ?></b><small><?php echo esc_html($month['count'] . ($month['count'] === 1 ? ' order' : ' orders')); ?></small></div>
            <div class="dk-adm-kpi"><span>Average order</span><b><?php echo esc_html(dk_tk_admin($avg)); ?></b><small>this month</small></div>
        </div>

        <h2 class="dk-adm-h">Waiting for you</h2>
        <div class="dk-adm-card dk-adm-orders">
            <?php if (!$waiting) : ?>
                <p class="dk-adm-empty">Nothing waiting. New orders show up here.</p>
            <?php endif; ?>
            <?php foreach ($waiting as $o) :
                $items = array_values($o->get_items());
                $first_item = $items ? $items[0] : null;
                $line = '';
                if ($first_item) {
                    $prod   = $first_item->get_product();
                    $parent = ($prod && $prod->is_type('variation')) ? wc_get_product($prod->get_parent_id()) : $prod;
                    $meta   = dk_line_meta(($prod && $prod->is_type('variation')) ? $prod->get_variation_attributes() : array(), (string) $first_item->get_meta('Body size'), (string) $first_item->get_meta('Pant size'));
                    $line   = ($parent ? $parent->get_name() : $first_item->get_name()) . ($meta ? ' · ' . implode(' · ', $meta) : '');
                    if (count($items) > 1) $line .= ' · +' . (count($items) - 1) . ' more';
                }
                $place = $states[$o->get_billing_state()] ?? '';
                $way   = $o->has_status('shipped');
                ?>
                <div class="dk-adm-ord">
                    <a class="dk-adm-no" href="<?php echo esc_url(dk_admin_page_url('dk-orders', array('id' => $o->get_id()))); ?>">#<?php echo esc_html($o->get_order_number()); ?></a>
                    <a class="dk-adm-who" href="<?php echo esc_url(dk_admin_page_url('dk-orders', array('id' => $o->get_id()))); ?>"><?php echo esc_html(trim($o->get_billing_first_name() . ' ' . $o->get_billing_last_name()) . ($place ? ' · ' . $place : '')); ?><small><?php echo esc_html($line); ?></small></a>
                    <span class="dk-adm-chip<?php echo $way ? ' is-way' : ' is-new'; ?>"><?php echo $way ? 'On the way' : 'New'; ?></span>
                    <span class="dk-adm-act">
                        <b><?php echo esc_html(dk_tk_admin($o->get_total())); ?></b>
                        <?php if ($way) : ?>
                            <a class="dk-adm-btn is-ghost" href="<?php echo esc_url($mark($o, 'completed')); ?>">Delivered</a>
                        <?php else : ?>
                            <a class="dk-adm-btn is-amber" href="<?php echo esc_url($mark($o, 'shipped')); ?>">On the way</a>
                        <?php endif; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="dk-adm-two">
            <div>
                <h2 class="dk-adm-h">Running low</h2>
                <div class="dk-adm-card dk-adm-minis">
                    <?php if (!$low) : ?><p class="dk-adm-empty">Nothing running low<?php echo get_posts(array('post_type' => 'product', 'meta_key' => '_dk_stock_on', 'meta_value' => 'yes', 'numberposts' => 1, 'fields' => 'ids')) ? '.' : ' (no product counts stock yet).'; // phpcs:ignore ?></p><?php endif; ?>
                    <?php foreach ($low as $l) :
                        $bits = array();
                        foreach (array_slice($l['lines'], 0, 3) as $ln) $bits[] = esc_html($ln[0]) . ': <span class="dk-adm-warn">' . ($ln[1] ? (int) $ln[1] . ' left' : 'sold out') . '</span>';
                        if (count($l['lines']) > 3) $bits[] = '+' . (count($l['lines']) - 3) . ' more';
                        ?>
                        <div class="dk-adm-mini">
                            <?php echo $l['product']->get_image(array(40, 52)); // phpcs:ignore ?>
                            <span><?php echo esc_html($l['product']->get_name()); ?><small><?php echo implode(' · ', $bits); // escaped above ?></small></span>
                            <a class="dk-adm-link" href="<?php echo esc_url(dk_admin_page_url('dk-product', array('id' => $l['product']->get_id())) . '#dk-stock'); ?>">Update</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <h2 class="dk-adm-h">Best sellers this month</h2>
                <div class="dk-adm-card dk-adm-minis">
                    <?php if (!$best) : ?><p class="dk-adm-empty">No sales yet this month.</p><?php endif; ?>
                    <?php $rank = 0; foreach ($best as $pid => $b) : $p = wc_get_product($pid); if (!$p) continue; $rank++; ?>
                        <div class="dk-adm-mini">
                            <?php echo $p->get_image(array(40, 52)); // phpcs:ignore ?>
                            <span><?php echo esc_html($p->get_name()); ?><small><?php echo esc_html($b['qty'] . ' sold · ' . dk_tk_admin($b['sum'])); ?></small></span>
                            <span class="dk-adm-rank"><?php echo (int) $rank; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/* ────────────────────────────── Product: load into the form ────────────────────────────── */

function dk_admin_presets() {
    return array(
        'set'    => array('Full set / Single top', 'pa_set'),
        'length' => array('Short / Long', 'pa_length'),
        'one'    => array('One price', 'pa_option'),
        'own'    => array('My own', 'pa_option'),
    );
}

function dk_admin_blank() {
    return array(
        'id' => 0, 'name' => '', 'cat' => 0, 'sub' => 0, 'short' => '', 'desc' => '', 'photos' => array(),
        'preset'   => 'set',
        'options'  => array(
            array('name' => 'Full set', 'price' => '', 'sale' => '', 'pant' => true, 'top' => 'top'),
            array('name' => 'Single top', 'price' => '', 'sale' => '', 'pant' => false, 'top' => 'top'),
        ),
        'tops'     => array('top' => 'Top'),
        'stock_on' => true, 'stock_top' => array(), 'stock_pant' => array(),
        'sg'       => array('sleeve' => '', 'length' => '', 'pant' => ''),
        'status'   => 'draft', 'hidden' => false,
    );
}

function dk_admin_from_product($p) {
    $d = dk_admin_blank();
    $d['id']     = $p->get_id();
    $d['name']   = $p->get_name();
    $d['short']  = $p->get_short_description();
    $d['desc']   = $p->get_description();
    $d['photos'] = array_values(array_filter(array_merge(array((int) $p->get_image_id()), array_map('intval', $p->get_gallery_image_ids()))));
    $d['status'] = $p->get_status();
    $d['hidden'] = $p->get_catalog_visibility() === 'hidden';
    foreach ($p->get_category_ids() as $cid) {
        $t = get_term($cid, 'product_cat');
        if (!$t || is_wp_error($t)) continue;
        if ($t->parent) { $d['sub'] = $t->term_id; $d['cat'] = $d['cat'] ?: $t->parent; } else { $d['cat'] = $t->term_id; }
    }
    $d['sg'] = array(
        'sleeve' => (string) $p->get_meta('_dk_sg_sleeve'),
        'length' => (string) $p->get_meta('_dk_sg_length'),
        'pant'   => (string) $p->get_meta('_dk_sg_pant_length'),
    );
    $d['tops']       = dk_stock_kinds($p);
    $d['stock_on']   = dk_stock_on($p->get_id()); // Day 9's products: not counted until she turns it on
    $d['stock_top']  = dk_stock_top($p->get_id());
    $d['stock_pant'] = dk_stock_pant($p->get_id());

    $vattrs = $p->is_type('variable') ? array_keys($p->get_variation_attributes()) : array();
    if (count($vattrs) === 1 && $vattrs[0] === 'pa_set') $d['preset'] = 'set';
    elseif (count($vattrs) === 1 && $vattrs[0] === 'pa_length') $d['preset'] = 'length';
    else $d['preset'] = 'own';

    $d['options'] = array();
    if ($p->is_type('variable')) {
        $children = array_filter(array_map('wc_get_product', $p->get_children()));
        usort($children, function ($a, $b) { return $a->get_menu_order() <=> $b->get_menu_order(); });
        foreach ($children as $v) {
            $names = array();
            $attrs = $v->get_attributes();
            foreach ($vattrs as $tax) {
                $slug = $attrs[$tax] ?? '';
                $t    = $slug !== '' ? get_term_by('slug', $slug, $tax) : null;
                $names[] = $t ? $t->name : $slug;
            }
            $d['options'][] = array(
                'name'  => implode(', ', array_filter($names)),
                'price' => $v->get_regular_price(),
                'sale'  => $v->get_sale_price(),
                'pant'  => $v->get_meta('_dk_has_pant') === 'yes',
                'top'   => dk_variation_kind($v),
            );
        }
        if (count($d['options']) === 1 && count($vattrs) === 1 && $vattrs[0] === 'pa_option' && sanitize_title($d['options'][0]['name']) === 'standard') {
            $d['preset'] = 'one';
        }
    } else {
        $d['preset']  = 'one';
        $d['options'] = array(array('name' => 'Standard', 'price' => $p->get_regular_price(), 'sale' => $p->get_sale_price(), 'pant' => !empty(dk_pick_terms($p->get_id())['pant']), 'top' => 'top'));
    }
    return $d;
}

// What came back in the form (to show again when something is missing).
function dk_admin_from_post($in) {
    $d = dk_admin_blank();
    $d['id']     = absint($in['id'] ?? 0);
    $d['name']   = sanitize_text_field(wp_unslash($in['name'] ?? ''));
    $d['cat']    = absint($in['cat'] ?? 0);
    $d['sub']    = absint($in['sub'] ?? 0);
    $d['short']  = sanitize_textarea_field(wp_unslash($in['short'] ?? ''));
    $d['desc']   = wp_kses_post(wp_unslash($in['desc'] ?? ''));
    $d['photos'] = array_values(array_filter(array_map('absint', explode(',', (string) ($in['photos'] ?? '')))));
    $d['preset'] = isset(dk_admin_presets()[$in['preset'] ?? '']) ? $in['preset'] : 'own';
    $d['tops']   = array();
    foreach ((array) ($in['tops'] ?? array()) as $t) {
        $key = sanitize_key($t['key'] ?? '');
        $name = trim(sanitize_text_field(wp_unslash($t['name'] ?? '')));
        if ($key !== '') $d['tops'][$key] = $name !== '' ? $name : 'Top';
    }
    if (!$d['tops']) $d['tops'] = array('top' => 'Top');
    $d['options'] = array();
    foreach ((array) ($in['opt'] ?? array()) as $o) {
        $d['options'][] = array(
            'name'  => trim(sanitize_text_field(wp_unslash($o['name'] ?? ''))),
            'price' => preg_replace('/[^\d.]/', '', (string) ($o['price'] ?? '')),
            'sale'  => preg_replace('/[^\d.]/', '', (string) ($o['sale'] ?? '')),
            'pant'  => !empty($o['pant']),
            'top'   => sanitize_key($o['top'] ?? 'top'),
        );
    }
    $d['stock_on'] = !empty($in['stock_on']);
    foreach ((array) ($in['stock_top'] ?? array()) as $k => $sizes) {
        foreach ((array) $sizes as $s => $n) $d['stock_top'][sanitize_key($k)][sanitize_title($s)] = max(0, (int) $n);
    }
    foreach ((array) ($in['stock_pant'] ?? array()) as $s => $n) $d['stock_pant'][sanitize_title($s)] = max(0, (int) $n);
    foreach (array('sleeve', 'length', 'pant') as $k) $d['sg'][$k] = sanitize_text_field(wp_unslash($in['sg'][$k] ?? ''));
    return $d;
}

/* ────────────────────────────── Product: save ────────────────────────────── */

function dk_admin_ensure_attr($slug, $label) {
    $tax = 'pa_' . $slug;
    if (!wc_attribute_taxonomy_id_by_name($tax)) {
        wc_create_attribute(array('name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false));
    }
    if (!taxonomy_exists($tax)) {
        register_taxonomy($tax, array('product', 'product_variation'), array('hierarchical' => false, 'show_ui' => false, 'query_var' => false, 'rewrite' => false));
    }
    return $tax;
}

function dk_admin_term($tax, $name) {
    $t = get_term_by('name', $name, $tax);
    if (!$t) {
        $r = wp_insert_term($name, $tax);
        if (is_wp_error($r)) {
            $t = isset($r->error_data['term_exists']) ? get_term((int) $r->error_data['term_exists'], $tax) : null;
        } else {
            $t = get_term($r['term_id'], $tax);
        }
    }
    return ($t && !is_wp_error($t)) ? $t : null;
}

function dk_admin_pa($tax, $ids, $variation) {
    $a = new WC_Product_Attribute();
    $a->set_id(wc_attribute_taxonomy_id_by_name($tax));
    $a->set_name($tax);
    $a->set_options(array_values(array_map('intval', $ids)));
    $a->set_visible(!$variation);
    $a->set_variation($variation);
    return $a;
}

// Returns the product id, or a WP_Error with what to fix.
function dk_admin_save($d, $action) {
    if ($d['name'] === '') return new WP_Error('dk', 'Give the product a name.');
    if (!$d['cat']) return new WP_Error('dk', 'Pick a category.');
    $opts = array();
    $seen = array();
    foreach ($d['options'] as $o) {
        if ($d['preset'] === 'one') $o['name'] = 'Standard';
        if ($o['name'] === '' && $o['price'] === '') continue;
        if ($o['name'] === '') return new WP_Error('dk', 'Every option needs a name.');
        if ((float) $o['price'] <= 0) return new WP_Error('dk', 'Give "' . $o['name'] . '" a price.');
        if (isset($seen[strtolower($o['name'])])) return new WP_Error('dk', 'Two options are called "' . $o['name'] . '". Give each its own name.');
        $seen[strtolower($o['name'])] = true;
        if (!isset($d['tops'][$o['top']])) $o['top'] = array_key_first($d['tops']);
        $opts[] = $o;
        if ($d['preset'] === 'one') break;
    }
    if (!$opts) return new WP_Error('dk', 'Add at least one option with its price.');

    // Kinds of top: new ones get a key from their name.
    $tops = array();
    $map  = array();
    foreach ($d['tops'] as $key => $name) {
        $final = strpos($key, 'new') === 0 ? (sanitize_title($name) ?: 'top') : $key;
        while (isset($tops[$final])) $final .= '-2';
        $tops[$final] = $name;
        $map[$key]    = $final;
    }

    $tax = dk_admin_presets()[$d['preset']][1];
    if ($tax === 'pa_option') dk_admin_ensure_attr('option', 'Option');
    $body = get_terms(array('taxonomy' => 'pa_body', 'hide_empty' => false));
    $pant = get_terms(array('taxonomy' => 'pa_pant', 'hide_empty' => false));
    if (is_wp_error($body) || !$body) return new WP_Error('dk', 'The Body size attribute is missing: run scripts/day09-products.php once.');
    usort($body, function ($a, $b) { return (int) get_term_meta($a->term_id, 'order', true) <=> (int) get_term_meta($b->term_id, 'order', true); });
    usort($pant, function ($a, $b) { return (int) get_term_meta($a->term_id, 'order', true) <=> (int) get_term_meta($b->term_id, 'order', true); });

    $terms = array();
    foreach ($opts as $i => $o) {
        $t = dk_admin_term($tax, $o['name']);
        if (!$t) return new WP_Error('dk', 'Couldn’t save the option "' . $o['name'] . '".');
        $terms[$i] = $t;
    }
    $has_pant = (bool) array_filter(wp_list_pluck($opts, 'pant'));

    $p = $d['id'] ? wc_get_product($d['id']) : null;
    if ($p && !$p->is_type('variable')) {
        wp_set_object_terms($p->get_id(), 'variable', 'product_type');
        $p = new WC_Product_Variable($p->get_id());
    }
    if (!$p) $p = new WC_Product_Variable();

    $p->set_name($d['name']);
    $p->set_short_description($d['short']);
    $p->set_description(strpos($d['desc'], '<') === false ? wpautop($d['desc']) : $d['desc']);
    $p->set_category_ids(array_values(array_filter(array($d['cat'], $d['sub']))));
    $p->set_image_id($d['photos'][0] ?? 0);
    $p->set_gallery_image_ids(array_slice($d['photos'], 1));
    $attrs = array(dk_admin_pa($tax, wp_list_pluck($terms, 'term_id'), true), dk_admin_pa('pa_body', wp_list_pluck($body, 'term_id'), false));
    if ($has_pant && $pant && !is_wp_error($pant)) $attrs[] = dk_admin_pa('pa_pant', wp_list_pluck($pant, 'term_id'), false);
    $p->set_attributes($attrs);
    $p->set_default_attributes(array($tax => $terms[0]->slug));
    $p->set_manage_stock(false);
    if ($action === 'hide') $p->set_catalog_visibility('hidden');
    elseif ($action === 'show' || !$d['id']) $p->set_catalog_visibility('visible');
    $status = $action === 'draft' ? 'draft' : (in_array($action, array('save', 'hide', 'show'), true) && $d['id'] ? $p->get_status() : 'publish');
    $p->set_status($status === 'auto-draft' ? 'draft' : $status);
    $p->update_meta_data('_dk_sg_sleeve', $d['sg']['sleeve']);
    $p->update_meta_data('_dk_sg_length', $d['sg']['length']);
    $p->update_meta_data('_dk_sg_pant_length', $d['sg']['pant']);
    $p->update_meta_data('_dk_tops', $tops);
    $p->update_meta_data('_dk_stock_on', $d['stock_on'] ? 'yes' : 'no');
    $st = array();
    foreach ($d['stock_top'] as $k => $sizes) if (isset($map[$k])) $st[$map[$k]] = $sizes;
    $p->update_meta_data('_dk_stock_top', $st);
    $p->update_meta_data('_dk_stock_pant', $has_pant ? $d['stock_pant'] : array());
    $pid = $p->save();

    // Variations: one per option, found again by its option.
    $existing = array();
    foreach ($p->get_children() as $cid) {
        $v = wc_get_product($cid);
        if (!$v) continue;
        $a = $v->get_attributes();
        $key = (count($a) === 1 && isset($a[$tax])) ? $a[$tax] : '';
        if ($key !== '' && !isset($existing[$key])) $existing[$key] = $v; else $existing['_old_' . $cid] = $v;
    }
    $keep = array();
    foreach ($opts as $i => $o) {
        $slug = $terms[$i]->slug;
        $v    = $existing[$slug] ?? new WC_Product_Variation();
        $v->set_parent_id($pid);
        $v->set_attributes(array($tax => $slug));
        $v->set_regular_price((string) (float) $o['price']);
        $sale = (float) $o['sale'];
        $v->set_sale_price($sale > 0 && $sale < (float) $o['price'] ? (string) $sale : '');
        $v->set_manage_stock(false);
        $v->set_status('publish');
        $v->set_menu_order($i);
        $v->update_meta_data('_dk_has_pant', $o['pant'] ? 'yes' : 'no');
        $v->update_meta_data('_dk_top', $map[$o['top']] ?? array_key_first($tops));
        $keep[] = $v->save();
    }
    foreach ($existing as $v) {
        if (!in_array($v->get_id(), $keep, true)) $v->delete(true);
    }
    dk_stock_sync($pid);
    return $pid;
}

// The form posts to its own page: saved → back to it (edit); missing → shown again with the message.
function dk_admin_product_load() {
    if (empty($_POST['dk_action'])) return; // phpcs:ignore
    check_admin_referer('dk_save_product');
    if (!current_user_can('edit_products')) wp_die('Not allowed.');
    $action = sanitize_key(wp_unslash($_POST['dk_action']));
    $d      = dk_admin_from_post(wp_unslash($_POST['dk'] ?? array())); // phpcs:ignore

    if ($action === 'trash' && $d['id']) {
        wp_trash_post($d['id']);
        wp_safe_redirect(dk_admin_page_url('dk-products', array('done' => 'trashed')));
        exit;
    }
    $r = dk_admin_save($d, $action);
    if (is_wp_error($r)) {
        $GLOBALS['dk_admin_form']  = $d;
        $GLOBALS['dk_admin_error'] = $r->get_error_message();
        return;
    }
    wp_safe_redirect(dk_admin_page_url('dk-product', array('id' => $r, 'done' => $action)));
    exit;
}

/* ────────────────────────────── Product: the page ────────────────────────────── */

function dk_admin_product() {
    $error = $GLOBALS['dk_admin_error'] ?? '';
    if (!empty($GLOBALS['dk_admin_form'])) {
        $d = $GLOBALS['dk_admin_form'];
    } elseif (!empty($_GET['id']) && ($p = wc_get_product(absint($_GET['id'])))) { // phpcs:ignore
        $d = dk_admin_from_product($p);
    } elseif (!empty($_GET['copy']) && ($p = wc_get_product(absint($_GET['copy'])))) { // phpcs:ignore
        $d = dk_admin_from_product($p);
        $d['id']     = 0;
        $d['name']   = $d['name'] . ' (copy)';
        $d['status'] = 'draft';
        $d['stock_top'] = array();
        $d['stock_pant'] = array();
    } else {
        $d = dk_admin_blank();
    }
    $editing = (bool) $d['id'];
    $done    = sanitize_key($_GET['done'] ?? ''); // phpcs:ignore
    $body    = get_terms(array('taxonomy' => 'pa_body', 'hide_empty' => false));
    $pant    = get_terms(array('taxonomy' => 'pa_pant', 'hide_empty' => false));
    $sorter  = function ($a, $b) { return (int) get_term_meta($a->term_id, 'order', true) <=> (int) get_term_meta($b->term_id, 'order', true); };
    if (is_array($body)) usort($body, $sorter); else $body = array();
    if (is_array($pant)) usort($pant, $sorter); else $pant = array();
    $cats = get_terms(array('taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => false, 'exclude' => array((int) get_option('default_product_cat'))));
    $multi = count($d['tops']) > 1;
    $done_words = array('publish' => 'Published.', 'draft' => 'Saved as a draft.', 'save' => 'Saved.', 'hide' => 'Hidden from the shop.', 'show' => 'Back in the shop.');
    $p = $editing ? wc_get_product($d['id']) : null;
    ?>
    <div class="wrap dk-adm dk-adm-product">
        <?php dk_admin_tabs($editing ? 'dk-products' : 'dk-product'); ?>
        <h1 class="dk-adm-title"><?php echo $editing ? 'Edit product' : 'Add a product'; ?></h1>
        <p class="dk-adm-lead"><?php echo $editing ? 'Change anything, then save.' : 'Fill it in top to bottom. You can change anything later.'; ?></p>

        <?php if ($error) : ?><p class="dk-adm-msg is-error" role="alert"><?php echo esc_html($error); ?></p><?php endif; ?>
        <?php if ($done && isset($done_words[$done]) && $p) : ?>
            <p class="dk-adm-msg" role="status"><?php echo esc_html($done_words[$done]); ?> <?php if ($p->get_status() === 'publish') : ?><a href="<?php echo esc_url($p->get_permalink()); ?>" target="_blank" rel="noopener">See it in the shop ↗</a><?php endif; ?></p>
        <?php endif; ?>

        <form method="post" class="dk-adm-form" id="dkProductForm" novalidate>
            <?php wp_nonce_field('dk_save_product'); ?>
            <input type="hidden" name="dk[id]" value="<?php echo (int) $d['id']; ?>" />
            <div class="dk-adm-cols">
            <div class="dk-adm-mainform">

            <section class="dk-adm-sec">
                <h2><i>1</i>Name and category</h2>
                <div class="dk-adm-row2">
                    <p><label class="dk-adm-l" for="dkName">Name</label><input class="dk-adm-in" id="dkName" name="dk[name]" value="<?php echo esc_attr($d['name']); ?>" placeholder="e.g. Flower Set" required /></p>
                    <div><span class="dk-adm-l">Category <a class="dk-adm-catlink" href="<?php echo esc_url(dk_admin_page_url('dk-cats')); ?>" target="_blank" rel="noopener">Add or change ↗</a></span>
                        <div class="dk-adm-seg" role="radiogroup" aria-label="Category">
                            <?php foreach ((array) $cats as $c) : if (is_wp_error($c)) continue; ?>
                                <label><input type="radio" name="dk[cat]" value="<?php echo (int) $c->term_id; ?>"<?php checked((int) $d['cat'], (int) $c->term_id); ?> /><span><?php echo esc_html(html_entity_decode($c->name, ENT_QUOTES, 'UTF-8')); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php foreach ((array) $cats as $c) :
                    $kids = get_terms(array('taxonomy' => 'product_cat', 'parent' => $c->term_id, 'hide_empty' => false));
                    if (!$kids || is_wp_error($kids)) continue; ?>
                    <div class="dk-adm-sub" data-parent="<?php echo (int) $c->term_id; ?>"<?php echo (int) $d['cat'] === (int) $c->term_id ? '' : ' hidden'; ?>>
                        <span class="dk-adm-l">Kind <small>(optional)</small></span>
                        <div class="dk-adm-chips is-radio">
                            <label><input type="radio" name="dk[sub]" value="0"<?php checked(!in_array((int) $d['sub'], wp_list_pluck($kids, 'term_id'), true)); ?> /><span>None</span></label>
                            <?php foreach ($kids as $k) : ?>
                                <label><input type="radio" name="dk[sub]" value="<?php echo (int) $k->term_id; ?>"<?php checked((int) $d['sub'], (int) $k->term_id); ?> /><span><?php echo esc_html(html_entity_decode($k->name, ENT_QUOTES, 'UTF-8')); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="dk-adm-sec">
                <h2><i>2</i>Photos<small>The first one shows in the shop. Drag to change the order.</small></h2>
                <input type="hidden" name="dk[photos]" id="dkPhotos" value="<?php echo esc_attr(implode(',', $d['photos'])); ?>" />
                <ul class="dk-adm-photos" id="dkPhotoList">
                    <?php foreach ($d['photos'] as $i => $aid) : $src = wp_get_attachment_image_url($aid, 'woocommerce_thumbnail') ?: wp_get_attachment_image_url($aid, 'thumbnail'); if (!$src) continue; ?>
                        <li data-id="<?php echo (int) $aid; ?>" style="background-image:url('<?php echo esc_url($src); ?>')"><button type="button" class="dk-adm-x" aria-label="Remove this photo">×</button></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="dk-adm-addphotos" id="dkAddPhotos"><span>+</span>Add photos<small>from your phone or computer</small></button>
            </section>

            <section class="dk-adm-sec">
                <h2><i>3</i>Description</h2>
                <p><label class="dk-adm-l" for="dkShort">Short, under the price</label><input class="dk-adm-in" id="dkShort" name="dk[short]" value="<?php echo esc_attr(wp_strip_all_tags($d['short'])); ?>" placeholder="One or two sentences" /></p>
                <p><label class="dk-adm-l" for="dkDesc">Details <small>colour, material, care</small></label><textarea class="dk-adm-in" id="dkDesc" name="dk[desc]" rows="5"><?php echo esc_textarea(trim(wp_strip_all_tags(str_replace(array('</p>', '<br>', '<br />'), "\n", $d['desc'])))); ?></textarea></p>
            </section>

            <section class="dk-adm-sec">
                <h2><i>4</i>Options and prices<small>One row per price</small></h2>
                <input type="hidden" name="dk[preset]" id="dkPreset" value="<?php echo esc_attr($d['preset']); ?>" />
                <div class="dk-adm-seg is-buttons" id="dkPresets">
                    <?php foreach (dk_admin_presets() as $k => $pr) : ?>
                        <button type="button" data-preset="<?php echo esc_attr($k); ?>"<?php echo $d['preset'] === $k ? ' aria-pressed="true"' : ' aria-pressed="false"'; ?>><?php echo esc_html($pr[0]); ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="dk-adm-opthead" aria-hidden="true"><span>Option</span><span>Price</span><span>Sale price <small>optional</small></span><span class="dk-adm-topcol">Which top</span><span></span><span></span></div>
                <div id="dkOptions" class="<?php echo $multi ? 'is-multi' : ''; ?> is-<?php echo esc_attr($d['preset']); ?>">
                    <?php foreach ($d['options'] as $i => $o) dk_admin_option_row($i, $o, $d['tops']); ?>
                </div>
                <button type="button" class="dk-adm-link" id="dkAddOption">+ Add an option</button>
                <template id="dkOptionTpl"><?php dk_admin_option_row('__i__', array('name' => '', 'price' => '', 'sale' => '', 'pant' => false, 'top' => array_key_first($d['tops'])), $d['tops']); ?></template>
            </section>

            <section class="dk-adm-sec" id="dk-stock">
                <h2><i>5</i>Sizes and stock
                    <label class="dk-adm-switch"><input type="checkbox" name="dk[stock_on]" id="dkStockOn" value="1"<?php checked($d['stock_on']); ?> /><i aria-hidden="true"></i>Count stock</label>
                </h2>
                <p class="dk-adm-hint" id="dkStockHint"><?php echo $d['stock_on']
                    ? 'How many you have of each. 0 = sold out on the shop. Orders take them off; cancelled orders put them back.'
                    : 'Not counting: every size can always be ordered (for made-to-order pieces).'; ?></p>
                <div class="dk-adm-stockbox<?php echo $d['stock_on'] ? '' : ' is-off'; ?>" id="dkStockWrap">
                    <div class="dk-adm-stockwrap">
                        <table class="dk-adm-stock" id="dkStockTop">
                            <thead><tr><th>Top <small>body</small></th><?php foreach ($body as $t) : ?><th><?php echo esc_html($t->name); ?></th><?php endforeach; ?><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($d['tops'] as $key => $name) dk_admin_top_row($key, $name, $body, $d['stock_top'][$key] ?? array(), $multi); ?>
                            </tbody>
                        </table>
                        <template id="dkTopTpl"><?php dk_admin_top_row('__k__', '', $body, array(), true); ?></template>
                        <table class="dk-adm-stock is-pant" id="dkStockPant"<?php echo array_filter(wp_list_pluck($d['options'], 'pant')) ? '' : ' hidden'; ?>>
                            <thead><tr><th>Pant</th><?php foreach ($pant as $t) : ?><th><?php echo esc_html($t->name); ?><small><?php echo esc_html($t->description); ?></small></th><?php endforeach; ?></tr></thead>
                            <tbody><tr><td>Pant</td><?php foreach ($pant as $t) : $n = (int) ($d['stock_pant'][$t->slug] ?? 0); ?><td><input type="number" min="0" inputmode="numeric" class="dk-adm-num<?php echo $n ? '' : ' is-zero'; ?>" name="dk[stock_pant][<?php echo esc_attr($t->slug); ?>]" value="<?php echo (int) $n; ?>" aria-label="<?php echo esc_attr('Pant ' . $t->name); ?>" /></td><?php endforeach; ?></tr></tbody>
                        </table>
                    </div>
                    <p class="dk-adm-hint"><span id="dkStockTotals"></span> · <button type="button" class="dk-adm-link" id="dkAddTop">+ Add another kind of top</button> <small>(e.g. Short and Long, or with and without sleeve inner)</small></p>
                </div>
            </section>

            <section class="dk-adm-sec">
                <h2><i>6</i>Size guide<small>Inches. Chest comes from the sizes.</small></h2>
                <div class="dk-adm-row3">
                    <p><label class="dk-adm-l" for="dkSgSleeve">Sleeve</label><input class="dk-adm-in" id="dkSgSleeve" name="dk[sg][sleeve]" value="<?php echo esc_attr($d['sg']['sleeve']); ?>" placeholder="21" /></p>
                    <p><label class="dk-adm-l" for="dkSgLength">Top length</label><input class="dk-adm-in" id="dkSgLength" name="dk[sg][length]" value="<?php echo esc_attr($d['sg']['length']); ?>" placeholder="38, or Short 30 · Long 34" /></p>
                    <p><label class="dk-adm-l" for="dkSgPant">Pant length</label><input class="dk-adm-in" id="dkSgPant" name="dk[sg][pant]" value="<?php echo esc_attr($d['sg']['pant']); ?>" placeholder="39" /></p>
                </div>
            </section>
            </div>

            <aside class="dk-adm-aside">
                <section class="dk-adm-sec dk-adm-preview">
                    <div class="dk-adm-prevphoto" id="dkPrevPhoto"></div>
                    <b id="dkPrevName"><?php echo esc_html($d['name'] ?: 'New product'); ?></b>
                    <p class="dk-adm-meta" id="dkPrevMeta"></p>
                    <div class="dk-adm-status"><span>In the shop</span><b><?php echo !$editing ? 'Not yet' : ($d['status'] !== 'publish' ? 'Draft' : ($d['hidden'] ? 'Hidden' : 'Yes')); ?></b></div>
                    <div class="dk-adm-status"><span>Photos</span><b id="dkPrevPhotos"><?php echo count($d['photos']); ?></b></div>
                    <div class="dk-adm-status"><span>Options</span><b id="dkPrevOptions"><?php echo count($d['options']); ?></b></div>
                    <?php if (!$editing || $d['status'] !== 'publish') : ?>
                        <button type="submit" name="dk_action" value="publish" class="dk-adm-btn is-amber is-wide">Publish</button>
                        <button type="submit" name="dk_action" value="draft" class="dk-adm-btn is-ghost is-wide">Save as draft</button>
                    <?php else : ?>
                        <button type="submit" name="dk_action" value="save" class="dk-adm-btn is-amber is-wide">Save changes</button>
                        <?php if ($d['hidden']) : ?>
                            <button type="submit" name="dk_action" value="show" class="dk-adm-btn is-ghost is-wide">Show in the shop again</button>
                        <?php else : ?>
                            <button type="submit" name="dk_action" value="hide" class="dk-adm-btn is-ghost is-wide">Hide from the shop</button>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($editing) : ?>
                        <p class="dk-adm-side-links">
                            <?php if ($p && $p->get_status() === 'publish') : ?><a href="<?php echo esc_url($p->get_permalink()); ?>" target="_blank" rel="noopener">View in shop ↗</a><?php endif; ?>
                            <a href="<?php echo esc_url(dk_admin_page_url('dk-product', array('copy' => $d['id']))); ?>">Copy as a new product</a>
                            <button type="submit" name="dk_action" value="trash" class="dk-adm-trash" data-confirm="Delete this product? It goes to the bin; orders keep their details.">Delete</button>
                        </p>
                    <?php endif; ?>
                </section>
            </aside>
            </div>
        </form>
    </div>
    <?php
}

function dk_admin_option_row($i, $o, $tops) {
    $n = 'dk[opt][' . $i . ']'; ?>
    <div class="dk-adm-opt">
        <input class="dk-adm-in dk-adm-optname" name="<?php echo esc_attr($n); ?>[name]" value="<?php echo esc_attr($o['name']); ?>" placeholder="e.g. Full set" aria-label="Option name" />
        <span class="dk-adm-money"><input class="dk-adm-in dk-adm-price" name="<?php echo esc_attr($n); ?>[price]" value="<?php echo esc_attr($o['price'] !== '' ? (float) $o['price'] : ''); ?>" inputmode="numeric" placeholder="Price" aria-label="Price" /></span>
        <span class="dk-adm-money"><input class="dk-adm-in dk-adm-sale" name="<?php echo esc_attr($n); ?>[sale]" value="<?php echo esc_attr($o['sale'] !== '' ? (float) $o['sale'] : ''); ?>" inputmode="numeric" placeholder="Sale" aria-label="Sale price (optional)" /></span>
        <select class="dk-adm-in dk-adm-topsel" name="<?php echo esc_attr($n); ?>[top]" aria-label="Which top">
            <?php foreach ($tops as $k => $tn) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($o['top'], $k); ?>><?php echo esc_html($tn); ?></option><?php endforeach; ?>
        </select>
        <label class="dk-adm-tick" title="This option comes with a pant"><input type="checkbox" class="dk-adm-pant" name="<?php echo esc_attr($n); ?>[pant]" value="1"<?php checked($o['pant']); ?> />With pant</label>
        <button type="button" class="dk-adm-x dk-adm-rmopt" aria-label="Remove this option">×</button>
    </div>
    <?php
}

function dk_admin_top_row($key, $name, $body, $counts, $named) { ?>
    <tr data-key="<?php echo esc_attr($key); ?>">
        <td>
            <input type="hidden" class="dk-adm-topkey" name="dk[tops][<?php echo esc_attr($key); ?>][key]" value="<?php echo esc_attr($key); ?>" />
            <input class="dk-adm-in dk-adm-topname" name="dk[tops][<?php echo esc_attr($key); ?>][name]" value="<?php echo esc_attr($name ?: 'Top'); ?>"<?php echo $named ? '' : ' readonly tabindex="-1"'; ?> aria-label="Kind of top" />
        </td>
        <?php foreach ($body as $t) : $n = (int) ($counts[$t->slug] ?? 0); ?>
            <td><input type="number" min="0" inputmode="numeric" class="dk-adm-num<?php echo $n ? '' : ' is-zero'; ?>" name="dk[stock_top][<?php echo esc_attr($key); ?>][<?php echo esc_attr($t->slug); ?>]" value="<?php echo (int) $n; ?>" aria-label="<?php echo esc_attr(($name ?: 'Top') . ' ' . $t->name); ?>" /></td>
        <?php endforeach; ?>
        <td><button type="button" class="dk-adm-x dk-adm-rmtop" aria-label="Remove this kind of top">×</button></td>
    </tr>
    <?php
}

/* ────────────────────────────── My products ────────────────────────────── */

function dk_admin_products() {
    // &cat=ID (from Categories): one category's pieces, its sub-categories' too.
    $only = function_exists('dk_cat_get') ? dk_cat_get($_GET['cat'] ?? 0) : null; // phpcs:ignore
    $q    = array('post_type' => 'product', 'post_status' => array('publish', 'draft', 'pending', 'private'), 'numberposts' => 300, 'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids');
    if ($only) $q['tax_query'] = array(array('taxonomy' => 'product_cat', 'terms' => $only->term_id, 'include_children' => true)); // phpcs:ignore
    $ids = get_posts($q);
    $live = 0;
    $rows = array();
    foreach ($ids as $id) {
        $p = wc_get_product($id);
        if (!$p) continue;
        $flags = array();
        if ($p->get_status() !== 'publish') $flags[] = 'Draft';
        elseif ($p->get_catalog_visibility() === 'hidden') $flags[] = 'Hidden';
        else $live++;
        if (!$p->is_in_stock()) $flags[] = 'Sold out';
        elseif (dk_stock_on($id)) {
            $pcs = 0;
            foreach (dk_stock_top($id) as $sizes) foreach ($sizes as $n) $pcs += max(0, (int) $n);
            $flags[] = $pcs . ($pcs === 1 ? ' top' : ' tops') . ' in stock';
        } else {
            $flags[] = 'Stock not counted';
        }
        $cat = dk_product_cat_name($p);
        $n   = $p->is_type('variable') ? count($p->get_children()) : 1;
        $rows[] = array($p, $cat, $n, $flags);
    }
    $done = sanitize_key($_GET['done'] ?? ''); // phpcs:ignore
    ?>
    <div class="wrap dk-adm">
        <?php dk_admin_tabs('dk-products'); ?>
        <h1 class="dk-adm-title">My products</h1>
        <p class="dk-adm-lead"><?php echo esc_html($live . ' in the shop' . (count($rows) > $live ? ' · ' . (count($rows) - $live) . ' hidden or drafts' : '') . '.'); ?></p>
        <?php if ($done === 'trashed') : ?><p class="dk-adm-msg" role="status">Deleted. It’s in the bin for 30 days.</p><?php endif; ?>
        <?php if ($only) : ?><p class="dk-adm-msg" role="status"><?php echo esc_html('Showing ' . dk_cat_name($only) . ' only. '); ?><a href="<?php echo esc_url(dk_admin_page_url('dk-products')); ?>">Show all</a></p><?php endif; ?>
        <div class="dk-adm-listbar">
            <input type="search" class="dk-adm-in" id="dkFind" placeholder="Find a product" aria-label="Find a product" />
            <a class="dk-adm-btn is-amber" href="<?php echo esc_url(dk_admin_page_url('dk-product')); ?>">+ Add a product</a>
        </div>
        <div class="dk-adm-card dk-adm-plist" id="dkPlist">
            <?php if (!$rows) : ?><p class="dk-adm-empty"><?php echo $only ? 'Nothing in this category yet.' : 'No products yet.'; ?></p><?php endif; ?>
            <?php foreach ($rows as $r) : list($p, $cat, $n, $flags) = $r; $edit = dk_admin_page_url('dk-product', array('id' => $p->get_id())); ?>
                <div class="dk-adm-pr" data-find="<?php echo esc_attr(strtolower($p->get_name() . ' ' . $cat)); ?>">
                    <a href="<?php echo esc_url($edit); ?>" class="dk-adm-primg"><?php echo $p->get_image(array(56, 72)); // phpcs:ignore ?></a>
                    <a href="<?php echo esc_url($edit); ?>" class="dk-adm-prname"><?php echo esc_html($p->get_name()); ?>
                        <small><?php echo esc_html(($cat ? $cat . ' · ' : '') . dk_price_text($p) . ' · ' . $n . ($n === 1 ? ' option' : ' options')); ?></small>
                        <?php if ($flags) : ?><small class="dk-adm-flags"><?php echo esc_html(implode(' · ', $flags)); ?></small><?php endif; ?>
                    </a>
                    <span class="dk-adm-practs">
                        <a href="<?php echo esc_url($edit); ?>">Edit</a>
                        <a href="<?php echo esc_url(dk_admin_page_url('dk-product', array('copy' => $p->get_id()))); ?>">Copy</a>
                        <?php if ($p->get_status() === 'publish') : ?><a href="<?php echo esc_url($p->get_permalink()); ?>" target="_blank" rel="noopener">View ↗</a><?php endif; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <script>
    (function () {
      var f = document.getElementById("dkFind");
      if (!f) return;
      f.addEventListener("input", function () {
        var q = f.value.trim().toLowerCase();
        document.querySelectorAll("#dkPlist .dk-adm-pr").forEach(function (r) {
          r.hidden = q && r.getAttribute("data-find").indexOf(q) === -1;
        });
      });
    })();
    </script>
    <?php
}
