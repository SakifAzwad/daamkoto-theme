<?php
/**
 * Daam Koto — her Promo codes (Day 13, part 3). Loaded by functions.php, after inc/shop-customers.php.
 *
 * Plain WooCommerce coupons underneath, so the bag and checkout promo box already take them. One admin page,
 * dk-promos, in the look of her other screens (assets/admin.css, .dk-adm-* and .dk-pc-*):
 *   list        each code as the paper hang tag: what it gives, its rules, used / given / last used,
 *               On/Off (published / draft), Edit, Copy code. Tabs Running · Ended (past its end date or
 *               out of uses).
 *   &edit=ID    new (&edit=new) or edit: the code (or "Make one up"), % off / ৳ off / Free delivery, on the
 *   (&edit=new) whole order, one category or some products; rules: minimum order, ends on, uses in total,
 *               once per customer, only one customer (phone or email); live preview: the tag, a sample
 *               bag, a line to post on Facebook. Save and turn on / Save, keep off / Delete.
 *
 * Our meta on the coupon: _dk_kind (percent | fixed | delivery), _dk_only (her phone, digits) for the
 * one-customer rule by phone (WooCommerce only knows emails). Free delivery = a ৳0 coupon with WooCommerce's
 * "free shipping" flag; dk_promo_free_rates() makes every delivery rate ৳0 while it's applied and keeps
 * the old price on the order's delivery line (_dk_was) so "given" can count it.
 */

defined('ABSPATH') || exit;

/* ────────────────────────────── Reading a code ────────────────────────────── */

function dk_promo_kind($c) {
    $k = $c->get_meta('_dk_kind');
    if (in_array($k, array('percent', 'fixed', 'delivery'), true)) return $k;
    if ($c->get_free_shipping() && !(float) $c->get_amount()) return 'delivery';
    return $c->get_discount_type() === 'percent' ? 'percent' : 'fixed';
}

function dk_promo_num($n) {
    return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
}

// [big words, small words] for the tag.
function dk_promo_gives($c) {
    $kind = dk_promo_kind($c);
    $big  = $kind === 'delivery' ? 'Free delivery' : ($kind === 'percent' ? dk_promo_num($c->get_amount()) . '% off' : dk_tk_admin($c->get_amount()) . ' off');
    $cats = $c->get_product_categories();
    $ids  = $c->get_product_ids();
    if ($kind === 'delivery') {
        $small = 'anywhere in Bangladesh';
    } elseif ($cats) {
        $t = get_term((int) $cats[0], 'product_cat');
        $small = ($t && !is_wp_error($t) ? html_entity_decode($t->name, ENT_QUOTES, 'UTF-8') : 'One category') . ' only';
    } elseif ($ids) {
        $small = count($ids) === 1 ? (($p = wc_get_product($ids[0])) ? $p->get_name() . ' only' : '1 piece only') : count($ids) . ' pieces only';
    } else {
        $small = 'the whole order';
    }
    return array($big, $small);
}

function dk_promo_ends($c) {
    $d = $c->get_date_expires();
    // Stored as 23:59:59 local on the last day: show that day.
    return $d ? $d->getTimestamp() : 0;
}

function dk_promo_ended($c) {
    $end = dk_promo_ends($c);
    if ($end && time() > $end) return true;
    return $c->get_usage_limit() && $c->get_usage_count() >= $c->get_usage_limit();
}

function dk_promo_only($c) {
    $phone = (string) $c->get_meta('_dk_only');
    if ($phone !== '') return strlen($phone) === 11 ? substr($phone, 0, 5) . '-' . substr($phone, 5) : $phone;
    $emails = $c->get_email_restrictions();
    return $emails ? $emails[0] : '';
}

function dk_promo_rules($c) {
    $r   = array();
    $min = (float) $c->get_minimum_amount();
    if ($min) $r[] = 'Orders of ' . dk_tk_admin($min) . ' or more';
    $end = dk_promo_ends($c);
    $r[] = $end ? (time() > $end ? 'Ended ' : 'Ends ') . wp_date('D, j M' . (wp_date('Y', $end) !== wp_date('Y') ? ' Y' : ''), $end) : 'No end date';
    if ($c->get_usage_limit()) $r[] = 'Uses left: ' . max(0, $c->get_usage_limit() - $c->get_usage_count()) . ' of ' . $c->get_usage_limit();
    if ($only = dk_promo_only($c)) $r[] = 'For one customer: ' . $only;
    elseif ((int) $c->get_usage_limit_per_user() === 1) $r[] = 'Once per customer';
    return $r;
}

// The line to post: "Use EID10 for 10% off orders of ৳2,000 or more, till 31 Dec."
function dk_promo_sentence($c) {
    list($big, $small) = dk_promo_gives($c);
    $s   = 'Use ' . strtoupper($c->get_code()) . ' for ' . lcfirst($big);
    $min = (float) $c->get_minimum_amount();
    if ($small !== 'the whole order' && $small !== 'anywhere in Bangladesh') $s .= ' (' . $small . ')';
    $whole = dk_promo_kind($c) !== 'delivery' && $small === 'the whole order';
    $s .= $min ? ($whole ? ' orders of ' : ' on orders of ') . dk_tk_admin($min) . ' or more' : '';
    $end = dk_promo_ends($c);
    $s .= $end ? ', till ' . wp_date('j M', $end) : '';
    return $s . '.';
}

/* ────────────────────────────── Used and given ────────────────────────────── */

// Per code: [orders, discount given (free delivery: the delivery charge it saved), last used].
function dk_promo_stats() {
    $st = get_transient('dk_promo_stats');
    if (is_array($st)) return $st;
    $st  = array();
    $ids = wc_get_orders(array('limit' => -1, 'type' => 'shop_order', 'status' => dk_sales_statuses(), 'return' => 'ids'));
    foreach ($ids as $id) {
        $o = wc_get_order($id);
        if (!$o) continue;
        $codes = $o->get_items('coupon');
        if (!$codes) continue;
        $was = 0;
        foreach ($o->get_shipping_methods() as $sm) $was += (float) $sm->get_meta('_dk_was');
        $ts = $o->get_date_created() ? $o->get_date_created()->getTimestamp() : 0;
        foreach ($codes as $ci) {
            $code = wc_format_coupon_code($ci->get_code());
            $code = function_exists('mb_strtolower') ? mb_strtolower($code) : strtolower($code);
            if (!isset($st[$code])) $st[$code] = array(0, 0.0, 0);
            $st[$code][0]++;
            $st[$code][1] += (float) $ci->get_discount() + $was;
            $was = 0; // one free delivery per order
            $st[$code][2] = max($st[$code][2], $ts);
        }
    }
    set_transient('dk_promo_stats', $st, DAY_IN_SECONDS);
    return $st;
}

foreach (array('woocommerce_new_order', 'woocommerce_update_order', 'woocommerce_order_status_changed', 'woocommerce_delete_order', 'woocommerce_trash_order') as $dk_hook) {
    add_action($dk_hook, function () { delete_transient('dk_promo_stats'); });
}

function dk_promo_stat_line($c) {
    $code = function_exists('mb_strtolower') ? mb_strtolower($c->get_code()) : strtolower($c->get_code());
    $st   = dk_promo_stats()[$code] ?? null;
    if (!$st || !$st[0]) return 'Not used yet';
    $day = dk_ord_day(new WC_DateTime('@' . $st[2]));
    return '<b>' . (int) $st[0] . '</b> used · <b>' . esc_html(dk_tk_admin($st[1])) . '</b> given · last used ' . esc_html($day === 'Today' || $day === 'Yesterday' ? strtolower($day) : $day);
}

/* ────────────────────────────── At checkout ────────────────────────────── */

// Free delivery: every delivery rate ৳0 while such a code is applied (WooCommerce's own "free shipping" flag
// needs a Free shipping method in each zone; this shop has flat charges only).
add_filter('woocommerce_package_rates', 'dk_promo_free_rates', 20, 2);
function dk_promo_free_rates($rates, $package) {
    if (!WC()->cart) return $rates;
    $free = false;
    foreach (WC()->cart->get_coupons() as $c) {
        if ($c->get_free_shipping()) { $free = true; break; }
    }
    if (!$free) return $rates;
    foreach ($rates as $rate) {
        $cost = (float) $rate->get_cost();
        if ($cost <= 0) continue;
        $rate->add_meta_data('_dk_was', $cost);
        $rate->set_cost(0);
        $rate->set_taxes(array_map(function () { return 0; }, (array) $rate->get_taxes()));
    }
    return $rates;
}

// Only for one customer, by phone: WooCommerce can only limit by email, so check the phone at checkout.
add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
    if (!WC()->cart) return;
    $phone = preg_replace('/\D/', '', (string) ($data['billing_phone'] ?? ''));
    if (strpos($phone, '880') === 0) $phone = substr($phone, 2);
    foreach (WC()->cart->get_coupons() as $code => $c) {
        $only = (string) $c->get_meta('_dk_only');
        if ($only !== '' && $only !== $phone) {
            WC()->cart->remove_coupon($code);
            $errors->add('dk_promo', sprintf('Promo code %s is for one customer and doesn’t match this phone number. We took it off.', strtoupper($code)));
        }
    }
}, 10, 2);

// Plain words for the two messages customers will meet most.
add_filter('woocommerce_coupon_error', function ($msg, $err, $c) {
    $code = $c && $c->get_code() ? strtoupper($c->get_code()) : 'That code';
    if ((int) $err === WC_Coupon::E_WC_COUPON_NOT_EXIST) return sprintf('%s isn’t a promo code we have. Check the spelling.', $code);
    if ((int) $err === WC_Coupon::E_WC_COUPON_EXPIRED)   return sprintf('%s has ended.', $code);
    return $msg;
}, 10, 3);

// The same check in the bag when we already know who it is (logged in with a phone).
add_filter('woocommerce_coupon_is_valid', function ($valid, $c) {
    $only = (string) $c->get_meta('_dk_only');
    if (!$valid || $only === '' || !is_user_logged_in() || !WC()->customer) return $valid;
    $phone = preg_replace('/\D/', '', (string) WC()->customer->get_billing_phone());
    if (strpos($phone, '880') === 0) $phone = substr($phone, 2);
    if ($phone !== '' && $phone !== $only) {
        throw new Exception(esc_html(sprintf('Promo code %s is for another customer.', strtoupper($c->get_code()))));
    }
    return $valid;
}, 10, 2);

/* ────────────────────────────── Menu ────────────────────────────── */

add_action('admin_menu', function () {
    if (dk_admin_trimmed()) {
        $hook = add_menu_page('Promo codes', 'Promo codes', 'edit_shop_coupons', 'dk-promos', 'dk_promos_page', 'dashicons-tickets-alt', 6);
    } else {
        $hook = add_submenu_page('dk-home', 'Promo codes', 'Promo codes', 'edit_shop_coupons', 'dk-promos', 'dk_promos_page');
    }
    add_action('load-' . $hook, 'dk_promos_load');
}, 12);

/* ────────────────────────────── Saving ────────────────────────────── */

function dk_promo_url($args = array()) {
    return dk_admin_page_url('dk-promos', $args);
}

function dk_promos_load() {
    if (!current_user_can('edit_shop_coupons')) wp_die('Sorry, you can’t change promo codes.');
    // The form's script, also when a save fails and the form is shown again with her words.
    add_action('admin_enqueue_scripts', function () {
        wp_enqueue_script('dk-admin', get_stylesheet_directory_uri() . '/assets/admin.js', array('jquery'), filemtime(get_stylesheet_directory() . '/assets/admin.js'), true);
    }, 20);

    // On / Off from the list.
    if (isset($_GET['dk_turn'])) { // phpcs:ignore
        check_admin_referer('dk_promo_turn');
        $id = (int) ($_GET['id'] ?? 0); // phpcs:ignore
        if ($id && get_post_type($id) === 'shop_coupon' && current_user_can('edit_post', $id)) {
            wp_update_post(array('ID' => $id, 'post_status' => $_GET['dk_turn'] === 'on' ? 'publish' : 'draft')); // phpcs:ignore
        }
        wp_safe_redirect(dk_promo_url(array('msg' => $_GET['dk_turn'] === 'on' ? 'on' : 'off', 'code' => strtoupper(get_the_title($id))))); // phpcs:ignore
        exit;
    }

    // Delete.
    if (isset($_GET['dk_delete'])) { // phpcs:ignore
        check_admin_referer('dk_promo_delete');
        $id   = (int) $_GET['dk_delete']; // phpcs:ignore
        $code = strtoupper(get_the_title($id));
        if (get_post_type($id) === 'shop_coupon' && current_user_can('delete_post', $id)) wp_trash_post($id);
        wp_safe_redirect(dk_promo_url(array('msg' => 'deleted', 'code' => $code)));
        exit;
    }

    if (isset($_POST['dk_promo'])) { // phpcs:ignore
        check_admin_referer('dk_promo_save');
        $res = dk_promo_save(wp_unslash($_POST['dk_promo']), isset($_POST['dk_keep_off'])); // phpcs:ignore
        if (is_wp_error($res)) {
            $GLOBALS['dk_promo_error'] = $res->get_error_message();
            $GLOBALS['dk_promo_post']  = wp_unslash($_POST['dk_promo']); // phpcs:ignore
            return;
        }
        wp_safe_redirect(dk_promo_url(array('msg' => isset($_POST['dk_keep_off']) ? 'saved-off' : 'saved', 'code' => $res)));
        exit;
    }

}

// Saves a code from the form. Returns the code, or a WP_Error with words for her.
function dk_promo_save($in, $keep_off) {
    $id   = (int) ($in['id'] ?? 0);
    $code = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($in['code'] ?? '')));
    if ($code === '') return new WP_Error('dk', 'Type a code, or tap “Make one up”.');
    if (strlen($code) > 30) return new WP_Error('dk', 'That code is long. Keep it under 30 letters so it’s easy to type.');
    $other = wc_get_coupon_id_by_code($code, $id);
    if (!$other) {
        $draft = get_posts(array('post_type' => 'shop_coupon', 'post_status' => array('draft', 'pending', 'future'), 'title' => $code, 'fields' => 'ids', 'posts_per_page' => 1, 'post__not_in' => $id ? array($id) : array()));
        $other = $draft ? (int) $draft[0] : 0;
    }
    if ($other) return new WP_Error('dk', $code . ' is already a promo code. Pick another, or edit that one.');

    $kind = in_array($in['kind'] ?? '', array('percent', 'fixed', 'delivery'), true) ? $in['kind'] : 'percent';
    $amt  = (float) preg_replace('/[^\d.]/', '', (string) ($in['amount'] ?? ''));
    if ($kind !== 'delivery' && $amt <= 0) return new WP_Error('dk', 'How much off? Type the ' . ($kind === 'percent' ? '%' : '৳') . ' amount.');
    if ($kind === 'percent' && $amt > 100) return new WP_Error('dk', 'A % off can’t be more than 100.');

    $c = new WC_Coupon($id ?: 0);
    $c->set_code($code);
    $c->set_discount_type($kind === 'percent' ? 'percent' : 'fixed_cart');
    $c->set_amount($kind === 'delivery' ? 0 : $amt);
    $c->set_free_shipping($kind === 'delivery');
    $c->set_individual_use(true);
    $c->update_meta_data('_dk_kind', $kind);

    $on   = in_array($in['on'] ?? '', array('all', 'cat', 'products'), true) ? $in['on'] : 'all';
    $cats = $on === 'cat' && !empty($in['cat']) ? array((int) $in['cat']) : array();
    $pids = $on === 'products' ? array_values(array_filter(array_map('intval', (array) ($in['products'] ?? array())))) : array();
    if ($kind !== 'delivery' && $on === 'cat' && !$cats) return new WP_Error('dk', 'Pick the category.');
    if ($kind !== 'delivery' && $on === 'products' && !$pids) return new WP_Error('dk', 'Tick at least one piece.');
    $c->set_product_categories($kind === 'delivery' ? array() : $cats);
    $c->set_product_ids($kind === 'delivery' ? array() : $pids);

    $min = (float) preg_replace('/[^\d.]/', '', (string) ($in['min'] ?? ''));
    $c->set_minimum_amount($min ?: '');
    $end = trim((string) ($in['ends'] ?? ''));
    if ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
        $ts = (new DateTimeImmutable($end . ' 23:59:59', wp_timezone()))->getTimestamp();
        $c->set_date_expires($ts);
    } else {
        $c->set_date_expires(null);
    }
    $limit = (int) ($in['limit'] ?? 0);
    $c->set_usage_limit($limit > 0 ? $limit : 0);
    $c->set_usage_limit_per_user(($in['each'] ?? 'once') === 'once' ? 1 : 0);

    $only = trim((string) ($in['only'] ?? ''));
    $c->delete_meta_data('_dk_only');
    $c->set_email_restrictions(array());
    if ($only !== '') {
        if (strpos($only, '@') !== false) {
            if (!is_email($only)) return new WP_Error('dk', 'That email doesn’t look right.');
            $c->set_email_restrictions(array(sanitize_email($only)));
        } else {
            $d = preg_replace('/\D/', '', $only);
            if (strpos($d, '880') === 0) $d = substr($d, 2);
            if (!preg_match('/^01[3-9]\d{8}$/', $d)) return new WP_Error('dk', 'That phone number doesn’t look right. Like 01812-345678.');
            $c->update_meta_data('_dk_only', $d);
        }
    }
    $c->set_description('Made in Daam Koto · Promo codes');
    $c->save();
    wp_update_post(array('ID' => $c->get_id(), 'post_status' => $keep_off ? 'draft' : 'publish'));
    return $code;
}

/* ────────────────────────────── The page ────────────────────────────── */

function dk_promos_page() {
    if (isset($_GET['edit'])) { // phpcs:ignore
        dk_promo_form($_GET['edit'] === 'new' ? 0 : (int) $_GET['edit']); // phpcs:ignore
        return;
    }
    dk_promos_list();
}

function dk_promo_tag($big, $small, $code, $class = '') {
    return '<div class="dk-pc-tag ' . esc_attr($class) . '"><span class="dk-pc-hole" aria-hidden="true"></span><b class="dk-pc-tcode">' . esc_html($code) . '</b><em class="dk-pc-tbig">' . esc_html($big) . '</em><small class="dk-pc-tsmall">' . esc_html($small) . '</small></div>';
}

function dk_promos_msg() {
    $m = sanitize_key($_GET['msg'] ?? ''); // phpcs:ignore
    $c = sanitize_text_field(wp_unslash($_GET['code'] ?? '')); // phpcs:ignore
    $w = array(
        'saved'     => $c . ' is saved and on. Customers can use it now.',
        'saved-off' => $c . ' is saved and off. Turn it on when you’re ready.',
        'on'        => $c . ' is on.',
        'off'       => $c . ' is off. Customers can’t use it.',
        'deleted'   => $c . ' is deleted.',
    );
    if (isset($w[$m])) echo '<p class="dk-adm-msg" role="status">' . esc_html($w[$m]) . '</p>';
}

/* ── The list ── */

function dk_promos_list() {
    $tab = sanitize_key($_GET['tab'] ?? 'running'); // phpcs:ignore
    $ids = get_posts(array('post_type' => 'shop_coupon', 'post_status' => array('publish', 'draft'), 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids'));
    $running = $ended = array();
    foreach ($ids as $id) {
        $c = new WC_Coupon($id);
        if (dk_promo_ended($c)) $ended[] = $c; else $running[] = $c;
    }
    usort($running, function ($a, $b) {
        $on = (get_post_status($b->get_id()) === 'publish') <=> (get_post_status($a->get_id()) === 'publish');
        return $on ?: $b->get_id() <=> $a->get_id();
    });
    $list = $tab === 'ended' ? $ended : $running;
    $on_n = count(array_filter($running, function ($c) { return get_post_status($c->get_id()) === 'publish'; }));
    $lead = $running
        ? (count($running) === 1 ? '1 code' : count($running) . ' codes') . ', ' . $on_n . ' on. Customers type them in the bag or at checkout.'
        : 'No promo codes yet. Make one for Eid, a Facebook post, or a customer who came back.';
    ?>
    <div class="wrap dk-adm dk-adm-promopage">
        <?php dk_admin_tabs('promos'); ?>
        <div class="dk-adm-headrow">
            <div>
                <h1 class="dk-adm-title">Promo codes</h1>
                <p class="dk-adm-lead"><?php echo esc_html($lead); ?></p>
            </div>
            <a class="dk-adm-btn is-amber" href="<?php echo esc_url(dk_promo_url(array('edit' => 'new'))); ?>">+ New promo code</a>
        </div>
        <?php dk_promos_msg(); ?>
        <nav class="dk-adm-otabs" aria-label="Promo codes">
            <a href="<?php echo esc_url(dk_promo_url()); ?>"<?php echo $tab !== 'ended' ? ' aria-current="page"' : ''; ?>>Running <b><?php echo (int) count($running); ?></b></a>
            <a href="<?php echo esc_url(dk_promo_url(array('tab' => 'ended'))); ?>"<?php echo $tab === 'ended' ? ' aria-current="page"' : ''; ?>>Ended <b><?php echo (int) count($ended); ?></b></a>
        </nav>
        <?php if (!$list) : ?>
            <div class="dk-adm-card"><p class="dk-adm-empty"><?php echo $tab === 'ended' ? 'No ended codes. Codes land here after their end date, or when their uses run out.' : 'Nothing running. Tap “+ New promo code” to make one.'; ?></p></div>
        <?php else : ?>
            <div class="dk-pc-grid">
                <?php foreach ($list as $c) :
                    list($big, $small) = dk_promo_gives($c);
                    $on    = get_post_status($c->get_id()) === 'publish';
                    $ended = dk_promo_ended($c);
                    $code  = strtoupper($c->get_code());
                    $edit  = dk_promo_url(array('edit' => $c->get_id())); ?>
                    <div class="dk-pc-card<?php echo $ended ? ' is-ended' : ($on ? '' : ' is-off'); ?>">
                        <a href="<?php echo esc_url($edit); ?>" aria-label="<?php echo esc_attr('Edit ' . $code); ?>"><?php echo dk_promo_tag($big, $small, $code); // phpcs:ignore ?></a>
                        <div class="dk-pc-body">
                            <ul><?php foreach (dk_promo_rules($c) as $r) echo '<li>' . esc_html($r) . '</li>'; ?></ul>
                            <p class="dk-pc-stats"><?php echo wp_kses_post(dk_promo_stat_line($c)); ?></p>
                            <div class="dk-pc-acts">
                                <?php if ($ended) : ?>
                                    <span class="dk-adm-chip is-off">Ended</span>
                                <?php else : ?>
                                    <a class="dk-pc-sw<?php echo $on ? ' is-on' : ''; ?>" href="<?php echo esc_url(wp_nonce_url(dk_promo_url(array('dk_turn' => $on ? 'off' : 'on', 'id' => $c->get_id())), 'dk_promo_turn')); ?>" role="switch" aria-checked="<?php echo $on ? 'true' : 'false'; ?>" title="<?php echo esc_attr($on ? 'Turn off' : 'Turn on'); ?>"><i aria-hidden="true"></i><?php echo $on ? 'On' : 'Off'; ?></a>
                                <?php endif; ?>
                                <a class="dk-adm-link" href="<?php echo esc_url($edit); ?>">Edit</a>
                                <button type="button" class="dk-adm-link dk-pc-copy" data-dk-copy="<?php echo esc_attr($code); ?>" data-dk-copied="Copied"><span>Copy code</span></button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/* ── New / edit ── */

function dk_promo_form($id) {
    $c = $id ? new WC_Coupon($id) : null;
    if ($id && (!$c->get_id() || get_post_type($id) !== 'shop_coupon')) { $c = null; $id = 0; }
    $only = $c ? dk_promo_only($c) : '';
    $d = array(
        'id'       => $id,
        'code'     => $c ? strtoupper($c->get_code()) : '',
        'kind'     => $c ? dk_promo_kind($c) : 'percent',
        'amount'   => $c && dk_promo_kind($c) !== 'delivery' ? dk_promo_num($c->get_amount()) : '',
        'on'       => $c && $c->get_product_categories() ? 'cat' : ($c && $c->get_product_ids() ? 'products' : 'all'),
        'cat'      => $c && $c->get_product_categories() ? (int) $c->get_product_categories()[0] : 0,
        'products' => $c ? $c->get_product_ids() : array(),
        'min'      => $c && (float) $c->get_minimum_amount() ? dk_promo_num($c->get_minimum_amount()) : '',
        'ends'     => $c && dk_promo_ends($c) ? wp_date('Y-m-d', dk_promo_ends($c)) : '',
        'limit'    => $c && $c->get_usage_limit() ? (int) $c->get_usage_limit() : '',
        'each'     => !$c || (int) $c->get_usage_limit_per_user() === 1 ? 'once' : 'any',
        'only'     => $only,
    );
    if (!empty($GLOBALS['dk_promo_post'])) $d = array_merge($d, array_map(function ($v) { return is_array($v) ? array_map('intval', $v) : sanitize_text_field($v); }, (array) $GLOBALS['dk_promo_post']));
    $cats = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array((int) get_option('default_product_cat'))));
    $prods = get_posts(array('post_type' => 'product', 'post_status' => array('publish', 'draft', 'private'), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'tax_query' => array(array('taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => 'dk-demo', 'operator' => 'NOT IN')))); // phpcs:ignore
    $state = $c ? (dk_promo_ended($c) ? 'Ended' : (get_post_status($id) === 'publish' ? 'On' : 'Off')) : 'New';
    $n = 'dk_promo';
    ?>
    <div class="wrap dk-adm dk-adm-promopage">
        <?php dk_admin_tabs('promos'); ?>
        <p class="dk-adm-crumb"><a href="<?php echo esc_url(dk_promo_url()); ?>">Promo codes</a> · <?php echo esc_html($state); ?></p>
        <h1 class="dk-adm-title"><?php echo $c ? esc_html('Edit ' . $d['code']) : 'New promo code'; ?></h1>
        <?php if (!empty($GLOBALS['dk_promo_error'])) : ?><p class="dk-adm-msg is-error" role="alert"><?php echo esc_html($GLOBALS['dk_promo_error']); ?></p><?php endif; ?>

        <form method="post" action="<?php echo esc_url(dk_promo_url(array('edit' => $id ?: 'new'))); ?>" class="dk-adm-cols dk-pc-form" id="dkPromoForm">
            <?php wp_nonce_field('dk_promo_save'); ?>
            <input type="hidden" name="<?php echo $n; ?>[id]" value="<?php echo (int) $id; ?>" />
            <div>
                <section class="dk-adm-sec">
                    <h2>The code</h2>
                    <label class="dk-adm-l" for="dkPcCode">Code customers type</label>
                    <div class="dk-pc-coderow">
                        <input class="dk-adm-in dk-pc-code" id="dkPcCode" name="<?php echo $n; ?>[code]" value="<?php echo esc_attr($d['code']); ?>" maxlength="30" autocomplete="off" spellcheck="false" placeholder="EID10" required />
                        <button type="button" class="dk-adm-btn is-ghost" id="dkPcMake">Make one up</button>
                    </div>
                    <p class="dk-adm-hint">Capital letters and numbers. Short and easy to say on Facebook: EID10, WELCOME.<?php if ($c && dk_promo_stat_line($c) !== 'Not used yet') : ?> <small>Already used: changing it means the old code stops working.</small><?php endif; ?></p>
                </section>

                <section class="dk-adm-sec">
                    <h2>What it gives</h2>
                    <div class="dk-pc-kinds" role="radiogroup" aria-label="What it gives">
                        <?php foreach (array('percent' => array('% off', 'e.g. 10% off the order'), 'fixed' => array('৳ off', 'e.g. ৳200 off the order'), 'delivery' => array('Free delivery', 'no ৳70 / ৳150 charge')) as $k => $w) : ?>
                            <label><input type="radio" name="<?php echo $n; ?>[kind]" value="<?php echo esc_attr($k); ?>"<?php checked($d['kind'], $k); ?> /><b><?php echo esc_html($w[0]); ?></b><small><?php echo esc_html($w[1]); ?></small></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="dk-pc-amtrow" data-dk-show="percent fixed">
                        <label class="dk-adm-l" for="dkPcAmt">How much</label>
                        <div class="dk-pc-amt"><span class="dk-pc-pre" data-dk-show="fixed">৳</span><input class="dk-adm-in" id="dkPcAmt" name="<?php echo $n; ?>[amount]" value="<?php echo esc_attr($d['amount']); ?>" inputmode="decimal" placeholder="10" /><span class="dk-pc-post" data-dk-show="percent">% off</span><span class="dk-pc-post" data-dk-show="fixed">off</span></div>
                        <label class="dk-adm-l" for="dkPcOn">On</label>
                        <select class="dk-adm-in" id="dkPcOn" name="<?php echo $n; ?>[on]">
                            <option value="all"<?php selected($d['on'], 'all'); ?>>The whole order</option>
                            <option value="cat"<?php selected($d['on'], 'cat'); ?>>One category</option>
                            <option value="products"<?php selected($d['on'], 'products'); ?>>Some pieces</option>
                        </select>
                        <div class="dk-pc-scope" data-dk-on="cat">
                            <select class="dk-adm-in" name="<?php echo $n; ?>[cat]" aria-label="Category">
                                <?php foreach ($cats as $t) : ?><option value="<?php echo (int) $t->term_id; ?>"<?php selected((int) $d['cat'], (int) $t->term_id); ?>><?php echo esc_html(($t->parent ? '— ' : '') . html_entity_decode($t->name, ENT_QUOTES, 'UTF-8')); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="dk-pc-scope dk-pc-pieces" data-dk-on="products">
                            <?php foreach ($prods as $pid) : $p = wc_get_product($pid); if (!$p) continue; ?>
                                <label class="dk-adm-tick"><input type="checkbox" name="<?php echo $n; ?>[products][]" value="<?php echo (int) $pid; ?>"<?php checked(in_array((int) $pid, array_map('intval', (array) $d['products']), true)); ?> /><?php echo esc_html($p->get_name()); ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <section class="dk-adm-sec">
                    <h2>Rules <small>all optional</small></h2>
                    <div class="dk-pc-rules">
                        <label class="dk-adm-l" for="dkPcMin">Order must be at least</label>
                        <span class="dk-adm-money"><input class="dk-adm-in" id="dkPcMin" name="<?php echo $n; ?>[min]" value="<?php echo esc_attr($d['min']); ?>" inputmode="numeric" placeholder="Any amount" /></span>
                        <label class="dk-adm-l" for="dkPcEnds">Ends on <small>(last day it works)</small></label>
                        <input class="dk-adm-in" type="date" id="dkPcEnds" name="<?php echo $n; ?>[ends]" value="<?php echo esc_attr($d['ends']); ?>" min="<?php echo esc_attr(wp_date('Y-m-d')); ?>" />
                        <label class="dk-adm-l" for="dkPcLimit">How many times in total</label>
                        <input class="dk-adm-in" id="dkPcLimit" name="<?php echo $n; ?>[limit]" value="<?php echo esc_attr($d['limit']); ?>" inputmode="numeric" placeholder="No limit" />
                        <label class="dk-adm-l" for="dkPcEach">Each customer</label>
                        <select class="dk-adm-in" id="dkPcEach" name="<?php echo $n; ?>[each]">
                            <option value="once"<?php selected($d['each'], 'once'); ?>>Once</option>
                            <option value="any"<?php selected($d['each'], 'any'); ?>>Any number of times</option>
                        </select>
                        <label class="dk-adm-l" for="dkPcOnly">Only for one customer</label>
                        <input class="dk-adm-in" id="dkPcOnly" name="<?php echo $n; ?>[only]" value="<?php echo esc_attr($d['only']); ?>" placeholder="Phone or email (empty = everyone)" />
                    </div>
                </section>
            </div>

            <div>
                <section class="dk-adm-sec dk-pc-preview" aria-live="polite">
                    <h2>How it looks</h2>
                    <?php echo dk_promo_tag('', '', $d['code'] ?: 'CODE', 'is-big'); // phpcs:ignore ?>
                    <p class="dk-adm-l dk-pc-baglab">In the bag</p>
                    <div class="dk-pc-bag">
                        <div><span>Pieces</span><b id="dkPcPieces"></b></div>
                        <div class="is-promo"><span id="dkPcPromoName">Promo</span><b id="dkPcOff"></b></div>
                        <div><span>Delivery</span><b id="dkPcDel"></b></div>
                        <div class="is-total"><span>Total</span><b id="dkPcTotal"></b></div>
                    </div>
                    <p class="dk-pc-say">Post it as: <b id="dkPcSay"></b> <button type="button" class="dk-adm-link" id="dkPcSayCopy" data-dk-copy="" data-dk-copied="Copied"><span>Copy</span></button></p>
                </section>
                <div class="dk-pc-save">
                    <button class="dk-adm-btn is-amber" type="submit"><?php echo $c && get_post_status($id) === 'publish' ? 'Save' : 'Save and turn on'; ?></button>
                    <button class="dk-adm-btn is-ghost" type="submit" name="dk_keep_off" value="1"><?php echo $c && get_post_status($id) === 'publish' ? 'Save and turn off' : 'Save, keep off'; ?></button>
                    <?php if ($c) : ?>
                        <a class="dk-adm-cancel" href="<?php echo esc_url(wp_nonce_url(dk_promo_url(array('dk_delete' => $id)), 'dk_promo_delete')); ?>" data-dk-confirm="<?php echo esc_attr('Delete ' . $d['code'] . '? Customers can’t use it any more. Past orders keep their discount.'); ?>">Delete this code</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    <?php
}
