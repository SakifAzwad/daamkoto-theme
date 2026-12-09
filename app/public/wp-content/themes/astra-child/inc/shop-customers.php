<?php
/**
 * Daam Koto — her Customers (Day 13, part 2). Loaded by functions.php, after inc/shop-orders.php.
 *
 * One admin page, dk-customers, in the look of her Orders (assets/admin.css, .dk-adm-*):
 *   list        everyone who has ordered, guests too. One person = one phone number (else one email);
 *               a shop account joins its orders together. Tabs All · Came back (2+ orders) · With an
 *               account; search by name, phone or email; sort by last order, spent, orders, newest;
 *               WhatsApp · Call per row; Download list (CSV).
 *   &c=KEY      one customer: orders, spent, average, last order; her orders; the sizes she orders;
 *               phone, email, last address; a note only the shop sees (option dk_customer_notes).
 * The list is built from the orders once and kept (transient dk_customers_v2), rebuilt when an order is
 * created, changed or deleted. Search looks at every phone and email she has ordered with.
 */

defined('ABSPATH') || exit;

/* ────────────────────────────── The index ────────────────────────────── */

// Who an order belongs to: the phone (01XXXXXXXXX), else the email.
function dk_cust_raw_key($order) {
    $d = dk_ord_phone_digits($order);
    if (strlen($d) >= 6) return $d;
    $e = strtolower(trim((string) $order->get_billing_email()));
    return $e !== '' ? $e : '';
}

function dk_cust_url($key, $args = array()) {
    return dk_admin_page_url('dk-customers', array_merge(array('c' => $key), $args));
}

// Orders that are just cancelled / failed don't make someone a "came back" customer or add to "spent".
function dk_cust_index() {
    $idx = get_transient('dk_customers_v2');
    if (is_array($idx)) return $idx;

    $ids = wc_get_orders(array(
        'limit'   => -1,
        'type'    => 'shop_order',
        'status'  => dk_ord_tabs()['all'][1],
        'orderby' => 'date',
        'order'   => 'ASC',
        'return'  => 'ids',
    ));
    $sales  = array_map(function ($s) { return substr($s, 3); }, dk_sales_statuses());
    $people = array();
    $by_user = array();
    $by_email = array();
    foreach ($ids as $id) {
        $o = wc_get_order($id);
        if (!$o) continue;
        $uid   = (int) $o->get_customer_id();
        $email = strtolower(trim((string) $o->get_billing_email()));
        $key   = dk_cust_raw_key($o);
        if ($uid && isset($by_user[$uid])) $key = $by_user[$uid];          // her account: one person
        elseif ($key !== '' && !isset($people[$key]) && strpos($key, '@') !== false && isset($by_email[$key])) $key = $by_email[$key];
        if ($key === '') continue;
        if (!isset($people[$key])) {
            $people[$key] = array(
                'key' => $key, 'name' => '', 'phone' => '', 'email' => '', 'place' => '', 'addr' => '',
                'user' => 0, 'first' => 0, 'last' => 0, 'last_id' => 0, 'orders' => 0, 'off' => 0,
                'sales' => 0, 'spent' => 0.0, 'ids' => array(), 'phones' => array(), 'emails' => array(),
            );
        }
        $p = &$people[$key];
        $ts = $o->get_date_created() ? $o->get_date_created()->getTimestamp() : 0;
        $p['ids'][] = $o->get_id();
        $p['orders']++;
        if ($o->has_status(array('cancelled', 'failed', 'refunded'))) $p['off']++;
        if ($o->has_status($sales)) {
            $p['sales']++;
            $p['spent'] += (float) $o->get_total() - (float) $o->get_total_refunded();
        }
        if (!$p['first'] || $ts < $p['first']) $p['first'] = $ts;
        if ($ts >= $p['last']) {                                             // the latest details win
            $p['last']    = $ts;
            $p['last_id'] = $o->get_id();
            $p['name']    = dk_ord_name($o);
            $p['phone']   = dk_ord_phone_nice($o) ?: $p['phone'];
            $p['email']   = $email ?: $p['email'];
            $p['place']   = dk_ord_place($o);
            $p['addr']    = implode("\n", array_filter(array($o->get_billing_address_1(), $o->get_billing_address_2(), dk_ord_place($o))));
        }
        $digits = dk_ord_phone_digits($o);
        if ($digits !== '' && !in_array($digits, $p['phones'], true)) $p['phones'][] = $digits;
        if ($email !== '' && !in_array($email, $p['emails'], true)) $p['emails'][] = $email;
        if ($uid) { $p['user'] = $uid; $by_user[$uid] = $key; }
        if ($email !== '' && !isset($by_email[$email])) $by_email[$email] = $key;
        unset($p);
    }
    set_transient('dk_customers_v2', $people, DAY_IN_SECONDS);
    return $people;
}

function dk_cust_forget() {
    delete_transient('dk_customers_v2');
}
foreach (array('woocommerce_new_order', 'woocommerce_update_order', 'woocommerce_order_status_changed', 'woocommerce_delete_order', 'woocommerce_trash_order', 'woocommerce_untrash_order') as $dk_hook) {
    add_action($dk_hook, 'dk_cust_forget');
}

function dk_cust_back($p) {
    return ($p['orders'] - $p['off']) >= 2;
}

function dk_cust_find($key) {
    $idx = dk_cust_index();
    return $idx[$key] ?? null;
}

// The customer an order belongs to (for links from her Orders).
function dk_cust_key_for_order($order) {
    foreach (dk_cust_index() as $k => $p) {
        if (in_array($order->get_id(), $p['ids'], true)) return $k;
    }
    return dk_cust_raw_key($order);
}

function dk_cust_notes() {
    $n = get_option('dk_customer_notes', array());
    return is_array($n) ? $n : array();
}

function dk_cust_ago($ts) {
    if (!$ts) return '';
    $day = dk_ord_day(new WC_DateTime('@' . $ts));
    return $day === 'Today' || $day === 'Yesterday' ? $day : $day;
}

/* ────────────────────────────── Menu ────────────────────────────── */

add_action('admin_menu', function () {
    if (dk_admin_trimmed()) {
        $hook = add_menu_page('Customers', 'Customers', 'edit_shop_orders', 'dk-customers', 'dk_customers_page', 'dashicons-groups', 5);
    } else {
        $hook = add_submenu_page('dk-home', 'Customers', 'Customers', 'edit_shop_orders', 'dk-customers', 'dk_customers_page');
    }
    add_action('load-' . $hook, 'dk_customers_load');
}, 11);

/* ────────────────────────────── Actions ────────────────────────────── */

function dk_customers_load() {
    if (!current_user_can('edit_shop_orders')) wp_die('Sorry, you can’t see customers.');

    // Her note about someone.
    if (isset($_POST['dk_cust_note'])) { // phpcs:ignore
        check_admin_referer('dk_cust_note');
        $key   = sanitize_text_field(wp_unslash($_POST['c'] ?? '')); // phpcs:ignore
        $text  = trim(sanitize_textarea_field(wp_unslash($_POST['dk_cust_note']))); // phpcs:ignore
        $notes = dk_cust_notes();
        if ($text === '') unset($notes[$key]); else $notes[$key] = $text;
        update_option('dk_customer_notes', $notes, false);
        wp_safe_redirect(dk_cust_url($key, array('msg' => 'note')));
        exit;
    }

    // Download the list (CSV, opens in Excel with Bengali names intact).
    if (isset($_GET['export'])) { // phpcs:ignore
        check_admin_referer('dk_cust_csv');
        $rows = dk_cust_index();
        uasort($rows, function ($a, $b) { return $b['last'] <=> $a['last']; });
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=daamkoto-customers-' . wp_date('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array('Name', 'Phone', 'Phone (international)', 'Email', 'District', 'Address', 'Orders', 'Spent', 'First order', 'Last order', 'Has an account'));
        foreach ($rows as $p) {
            $digits = preg_replace('/\D/', '', $p['phone']);
            fputcsv($out, array(
                $p['name'],
                $p['phone'],
                strlen($digits) === 11 ? '+88' . $digits : '',
                $p['email'],
                $p['place'],
                str_replace("\n", ', ', $p['addr']),
                $p['orders'] - $p['off'],
                round($p['spent']),
                $p['first'] ? wp_date('Y-m-d', $p['first']) : '',
                $p['last'] ? wp_date('Y-m-d', $p['last']) : '',
                $p['user'] ? 'Yes' : 'No',
            ));
        }
        fclose($out);
        exit;
    }

    add_action('admin_enqueue_scripts', function () {
        wp_enqueue_script('dk-admin', get_stylesheet_directory_uri() . '/assets/admin.js', array('jquery'), filemtime(get_stylesheet_directory() . '/assets/admin.js'), true);
    }, 20);
}

/* ────────────────────────────── The page ────────────────────────────── */

function dk_customers_page() {
    $key = sanitize_text_field(wp_unslash($_GET['c'] ?? '')); // phpcs:ignore
    if ($key !== '' && ($p = dk_cust_find($key))) {
        dk_customer_view($p);
        return;
    }
    dk_customers_list();
}

function dk_cust_contact_btns($p, $big = false) {
    $d = preg_replace('/\D/', '', $p['phone']);
    if (strlen($d) < 6) return '';
    $first = strtok($p['name'], ' ') ?: 'there';
    $wa  = 'https://wa.me/88' . $d . '?text=' . rawurlencode('Hi ' . $first . ', this is Daam Koto.');
    $cls = $big ? 'dk-adm-btn' : 'dk-adm-ib';
    return '<a class="' . $cls . '" href="' . esc_url($wa) . '" target="_blank" rel="noopener" title="WhatsApp ' . esc_attr($p['phone']) . '">' . dk_ord_icon('wa') . ($big ? 'WhatsApp' : '<span class="screen-reader-text">WhatsApp</span>') . '</a>'
         . '<a class="' . $cls . '" href="' . esc_url('tel:+88' . $d) . '" title="Call ' . esc_attr($p['phone']) . '">' . dk_ord_icon('call') . ($big ? 'Call' : '<span class="screen-reader-text">Call</span>') . '</a>';
}

function dk_cust_tags($p) {
    $t = dk_cust_back($p) ? '<span class="dk-adm-tagm is-back">Came back</span>' : '<span class="dk-adm-tagm">New</span>';
    if ($p['user']) $t .= '<span class="dk-adm-tagm">Account</span>';
    return $t;
}

function dk_cust_initial($name) {
    $c = function_exists('mb_substr') ? mb_substr(trim($name), 0, 1) : substr(trim($name), 0, 1);
    return function_exists('mb_strtoupper') ? mb_strtoupper($c) : strtoupper($c);
}

/* ── The list ── */

function dk_customers_list() {
    $all   = dk_cust_index();
    $tab   = sanitize_key($_GET['tab'] ?? 'all'); // phpcs:ignore
    $sort  = sanitize_key($_GET['sort'] ?? 'last'); // phpcs:ignore
    $s     = trim(sanitize_text_field(wp_unslash($_GET['s'] ?? ''))); // phpcs:ignore
    $paged = max(1, (int) ($_GET['paged'] ?? 1)); // phpcs:ignore
    $per   = 30;
    $tabs  = array(
        'all'     => array('All', $all),
        'back'    => array('Came back', array_filter($all, 'dk_cust_back')),
        'account' => array('With an account', array_filter($all, function ($p) { return $p['user'] > 0; })),
    );
    if (!isset($tabs[$tab])) $tab = 'all';
    $list = $s !== '' ? $all : $tabs[$tab][1];

    if ($s !== '') {
        $digits = preg_replace('/\D/', '', $s);
        $num    = preg_match('/^[\d\s\-+()]+$/', $s) && strlen($digits) >= 4;
        if ($num && strpos($digits, '880') === 0) $digits = substr($digits, 2);
        $needle = function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
        $list = array_filter($list, function ($p) use ($num, $digits, $needle) {
            if ($num) return strpos(implode(' ', $p['phones']), ltrim($digits, '0')) !== false;
            $hay = (function_exists('mb_strtolower') ? mb_strtolower($p['name']) : strtolower($p['name'])) . ' ' . implode(' ', $p['emails']);
            return strpos($hay, $needle) !== false;
        });
    }
    $sorts = array(
        'last'   => array('Last order first', function ($a, $b) { return $b['last'] <=> $a['last']; }),
        'spent'  => array('Spent most', function ($a, $b) { return $b['spent'] <=> $a['spent'] ?: $b['last'] <=> $a['last']; }),
        'orders' => array('Most orders', function ($a, $b) { return ($b['orders'] - $b['off']) <=> ($a['orders'] - $a['off']) ?: $b['last'] <=> $a['last']; }),
        'new'    => array('Newest customer', function ($a, $b) { return $b['first'] <=> $a['first']; }),
    );
    if (!isset($sorts[$sort])) $sort = 'last';
    uasort($list, $sorts[$sort][1]);
    $total = count($list);
    $pages = max(1, (int) ceil($total / $per));
    $paged = min($paged, $pages);
    $rows  = array_slice($list, ($paged - 1) * $per, $per, true);

    $count_all  = count($all);
    $count_back = count($tabs['back'][1]);
    if ($s !== '') {
        $lead = $total ? ($total === 1 ? '1 customer' : $total . ' customers') . ' for “' . $s . '”.' : 'Nobody found for “' . $s . '”. Try part of the name or the phone.';
    } elseif (!$count_all) {
        $lead = 'Nobody has ordered yet. Customers show up here with their first order.';
    } else {
        $lead = ($count_all === 1 ? '1 person has ordered.' : $count_all . ' people have ordered.') . ($count_back ? ' ' . $count_back . ' came back for more.' : '');
    }
    $base = array_filter(array('tab' => $tab === 'all' ? '' : $tab, 'sort' => $sort === 'last' ? '' : $sort, 's' => $s));
    ?>
    <div class="wrap dk-adm dk-adm-custpage">
        <?php dk_admin_tabs('customers'); ?>
        <div class="dk-adm-headrow">
            <div>
                <h1 class="dk-adm-title">Customers</h1>
                <p class="dk-adm-lead"><?php echo esc_html($lead); ?></p>
            </div>
            <?php if ($count_all) : ?>
                <a class="dk-adm-btn is-ghost" href="<?php echo esc_url(wp_nonce_url(dk_admin_page_url('dk-customers', array('export' => 'csv')), 'dk_cust_csv')); ?>">Download list (CSV)</a>
            <?php endif; ?>
        </div>

        <nav class="dk-adm-otabs" aria-label="Customers">
            <?php foreach ($tabs as $k => $t) : ?>
                <a href="<?php echo esc_url(dk_admin_page_url('dk-customers', array_filter(array('tab' => $k === 'all' ? '' : $k, 'sort' => $sort === 'last' ? '' : $sort)))); ?>"<?php echo $k === $tab && $s === '' ? ' aria-current="page"' : ''; ?>><?php echo esc_html($t[0]); ?> <b><?php echo (int) count($t[1]); ?></b></a>
            <?php endforeach; ?>
        </nav>

        <form class="dk-adm-obar" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" role="search">
            <input type="hidden" name="page" value="dk-customers" />
            <?php if ($tab !== 'all') : ?><input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>" /><?php endif; ?>
            <input class="dk-adm-in" type="search" name="s" value="<?php echo esc_attr($s); ?>" placeholder="Search: name, phone or email" aria-label="Search customers" />
            <select class="dk-adm-in dk-adm-sort" name="sort" aria-label="Sort" data-dk-autosubmit>
                <?php foreach ($sorts as $k => $so) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($k, $sort); ?>><?php echo esc_html($so[0]); ?></option><?php endforeach; ?>
            </select>
            <button class="dk-adm-btn is-ghost" type="submit">Search</button>
            <?php if ($s !== '') : ?><a class="dk-adm-link" href="<?php echo esc_url(dk_admin_page_url('dk-customers')); ?>">Clear</a><?php endif; ?>
        </form>

        <div class="dk-adm-card dk-adm-olist">
            <?php if (!$rows) : ?>
                <p class="dk-adm-empty"><?php echo esc_html($s !== '' ? 'Nothing found.' : 'Nobody here yet.'); ?></p>
            <?php else : ?>
                <div class="dk-adm-crow is-head" aria-hidden="true"><span></span><span>Customer</span><span class="dk-adm-cplace">District</span><span class="dk-adm-r">Orders</span><span class="dk-adm-r">Spent</span><span class="dk-adm-clast">Last order</span><span></span></div>
            <?php endif; ?>
            <?php foreach ($rows as $p) :
                $url = dk_cust_url($p['key']);
                $n   = $p['orders'] - $p['off']; ?>
                <div class="dk-adm-crow">
                    <span class="dk-adm-ava" aria-hidden="true"><?php echo esc_html(dk_cust_initial($p['name'])); ?></span>
                    <a class="dk-adm-cname" href="<?php echo esc_url($url); ?>"><b><?php echo esc_html($p['name']); ?></b><?php echo dk_cust_tags($p); // phpcs:ignore ?><small><?php echo esc_html($p['phone'] ?: $p['email']); ?></small></a>
                    <span class="dk-adm-cplace"><?php echo esc_html($p['place']); ?></span>
                    <span class="dk-adm-r dk-adm-num2 is-orders"><?php echo (int) $n; ?><small><?php echo $n === 1 ? 'order' : 'orders'; ?></small></span>
                    <span class="dk-adm-r dk-adm-num2 is-spent"><?php echo esc_html(dk_tk_admin($p['spent'])); ?><small>spent</small></span>
                    <span class="dk-adm-clast"><span>Last order </span><?php echo esc_html(dk_cust_ago($p['last'])); ?></span>
                    <span class="dk-adm-oacts"><?php echo dk_cust_contact_btns($p); // phpcs:ignore ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1) : ?>
            <nav class="dk-adm-pages" aria-label="Pages">
                <?php if ($paged > 1) : ?><a class="dk-adm-btn is-ghost" href="<?php echo esc_url(dk_admin_page_url('dk-customers', $base + array('paged' => $paged - 1))); ?>">Previous</a><?php endif; ?>
                <span>Page <?php echo (int) $paged; ?> of <?php echo (int) $pages; ?></span>
                <?php if ($paged < $pages) : ?><a class="dk-adm-btn is-ghost" href="<?php echo esc_url(dk_admin_page_url('dk-customers', $base + array('paged' => $paged + 1))); ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php
}

/* ── One customer ── */

function dk_customer_view($p) {
    $orders = array();
    foreach (array_reverse($p['ids']) as $id) {
        $o = wc_get_order($id);
        if ($o) $orders[] = $o;
    }
    // Sizes she orders: from every order that isn't cancelled / failed.
    $sizes = array();
    foreach ($orders as $o) {
        if ($o->has_status(array('cancelled', 'failed', 'refunded', 'pending'))) continue;
        foreach ($o->get_items() as $item) {
            foreach (array('Body size' => 'Body ', 'Pant size' => 'Pant ') as $meta => $word) {
                $v = (string) $item->get_meta($meta);
                if ($v === '') continue;
                $sizes[$word . $v] = ($sizes[$word . $v] ?? 0) + (int) $item->get_quantity();
            }
        }
    }
    uksort($sizes, function ($a, $b) use ($sizes) {
        $ka = strpos($a, 'Body') === 0 ? 0 : 1;
        $kb = strpos($b, 'Body') === 0 ? 0 : 1;
        return $ka <=> $kb ?: $sizes[$b] <=> $sizes[$a];
    });
    $avg   = $p['sales'] ? $p['spent'] / $p['sales'] : 0;
    $last  = $orders ? $orders[0] : null;
    $note  = dk_cust_notes()[$p['key']] ?? '';
    $show  = isset($_GET['all']) ? count($orders) : 6; // phpcs:ignore
    $first = strtok($p['name'], ' ') ?: $p['name'];
    $back  = dk_cust_back($p);
    $user  = $p['user'] ? get_userdata($p['user']) : null;
    ?>
    <div class="wrap dk-adm dk-adm-custpage dk-adm-orderpage">
        <?php dk_admin_tabs('customers'); ?>
        <p class="dk-adm-crumb"><a href="<?php echo esc_url(dk_admin_page_url('dk-customers', $back ? array('tab' => 'back') : array())); ?>">Customers</a> · <?php echo $back ? 'Came back' : 'New'; ?></p>
        <?php if (($_GET['msg'] ?? '') === 'note') : // phpcs:ignore ?><p class="dk-adm-msg" role="status">Note saved.</p><?php endif; ?>

        <div class="dk-adm-chead">
            <span class="dk-adm-ava is-big" aria-hidden="true"><?php echo esc_html(dk_cust_initial($p['name'])); ?></span>
            <div>
                <h1 class="dk-adm-title"><?php echo esc_html($p['name']); ?></h1>
                <p><?php echo esc_html('Customer since ' . wp_date('j M Y', $p['first']) . ($user ? ' · has an account' : ' · orders as a guest')); ?></p>
            </div>
            <div class="dk-adm-contact2"><?php echo dk_cust_contact_btns($p, true); // phpcs:ignore ?></div>
        </div>

        <div class="dk-adm-kpis">
            <div class="dk-adm-kpi"><span>Orders</span><b><?php echo (int) ($p['orders'] - $p['off']); ?></b><small><?php echo esc_html($p['off'] ? $p['off'] . ' cancelled' : ' '); ?></small></div>
            <div class="dk-adm-kpi"><span>Spent</span><b><?php echo esc_html(dk_tk_admin($p['spent'])); ?></b><small>cancelled orders not counted</small></div>
            <div class="dk-adm-kpi"><span>Average order</span><b><?php echo esc_html(dk_tk_admin($avg)); ?></b><small>&nbsp;</small></div>
            <div class="dk-adm-kpi"><span>Last order</span><b><?php echo esc_html(dk_cust_ago($p['last'])); ?></b><small><?php echo $last ? esc_html('#' . $last->get_order_number() . ', ' . wp_strip_all_tags(dk_ord_chip($last))) : ''; ?></small></div>
        </div>

        <div class="dk-adm-ocols">
            <div>
                <div class="dk-adm-card">
                    <h3><?php echo esc_html($first); ?>’s orders <small><?php echo (int) count($orders); ?></small></h3>
                    <?php foreach (array_slice($orders, 0, $show) as $o) :
                        $items = array_values($o->get_items());
                        $line  = '';
                        if ($items) {
                            $l    = dk_ord_line($items[0]);
                            $line = $l[0] . (($l[1] || $l[2]) ? ' · ' . implode(' · ', array_merge($l[1], $l[2])) : '') . (count($items) > 1 ? ' · +' . (count($items) - 1) . ' more' : '');
                        } ?>
                        <a class="dk-adm-corow" href="<?php echo esc_url(dk_ord_url(array('id' => $o->get_id()))); ?>">
                            <span class="dk-adm-no">#<?php echo esc_html($o->get_order_number()); ?></span>
                            <span class="dk-adm-cdate"><?php echo esc_html(dk_ord_day($o->get_date_created())); ?></span>
                            <span class="dk-adm-cline"><?php echo esc_html($line); ?></span>
                            <?php echo dk_ord_chip($o); // phpcs:ignore ?>
                            <span class="dk-adm-r"><?php echo esc_html(dk_tk_admin($o->get_total())); ?></span>
                        </a>
                    <?php endforeach; ?>
                    <?php if (count($orders) > $show) : ?>
                        <p class="dk-adm-more"><a class="dk-adm-link" href="<?php echo esc_url(dk_cust_url($p['key'], array('all' => 1))); ?>">Show all <?php echo (int) count($orders); ?></a></p>
                    <?php endif; ?>
                </div>

                <form class="dk-adm-card" method="post" action="<?php echo esc_url(dk_admin_page_url('dk-customers')); ?>">
                    <h3>Note about <?php echo esc_html($first); ?> <small>only you see it</small></h3>
                    <?php wp_nonce_field('dk_cust_note'); ?>
                    <input type="hidden" name="c" value="<?php echo esc_attr($p['key']); ?>" />
                    <textarea class="dk-adm-in dk-adm-cnote" name="dk_cust_note" rows="3" placeholder="e.g. Prefers WhatsApp. Usually takes the long length." aria-label="Note"><?php echo esc_textarea($note); ?></textarea>
                    <p class="dk-adm-more"><button class="dk-adm-btn is-ghost" type="submit">Save note</button></p>
                </form>
            </div>

            <div>
                <div class="dk-adm-card dk-adm-who2">
                    <?php if ($sizes) : ?>
                        <div class="dk-adm-kv is-first"><small>Sizes <?php echo esc_html($first); ?> orders</small>
                            <div class="dk-adm-sizes"><?php foreach ($sizes as $sz => $n) : ?><span><?php echo esc_html($sz); ?><i>×<?php echo (int) $n; ?></i></span><?php endforeach; ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if ($p['phone']) : ?><div class="dk-adm-kv<?php echo $sizes ? '' : ' is-first'; ?>"><small>Phone</small><span class="dk-adm-phone2"><?php echo esc_html($p['phone']); ?></span></div><?php endif; ?>
                    <?php if ($p['email']) : ?><div class="dk-adm-kv"><small>Email</small><a href="mailto:<?php echo esc_attr($p['email']); ?>"><?php echo esc_html($p['email']); ?></a></div><?php endif; ?>
                    <?php if ($p['addr']) : ?><div class="dk-adm-kv"><small>Last delivered to</small><?php echo nl2br(esc_html($p['addr'])); ?></div><?php endif; ?>
                    <?php if ($user && !dk_admin_trimmed()) : ?><div class="dk-adm-kv"><small>Account</small><a href="<?php echo esc_url(get_edit_user_link($user->ID)); ?>"><?php echo esc_html($user->user_login); ?></a></div><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="dk-adm-sticky"><?php echo dk_cust_contact_btns($p); // phpcs:ignore ?><?php if ($last) : ?><a class="dk-adm-btn is-ghost" href="<?php echo esc_url(dk_ord_url(array('id' => $last->get_id()))); ?>">Last order #<?php echo esc_html($last->get_order_number()); ?></a><?php endif; ?></div>
    </div>
    <?php
}
