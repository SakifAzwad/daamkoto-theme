<?php
/**
 * Daam Koto — her Shop settings (Day 13, part 4). Loaded by functions.php before the other inc/ files that
 * use it (dk_contact() reads it).
 *
 * The words and numbers customers see across the shop, kept in one option, dk_shop (dk_shop()), plus
 * WooCommerce's own settings where they live there:
 *   Taking orders       open / closed, message while closed, open again on (opens by itself that day).
 *                       Closed: the bar shows the message, the product page shows it instead of "Add to bag",
 *                       add to cart and checkout refuse. Her admin screens say so at the top.
 *   Announcement bar    on/off, text (left empty: the delivery line), what tapping it opens.
 *   Contact             phone, WhatsApp (same as phone), email, hours, studio (left empty: hidden), Facebook,
 *                       Instagram, Messenger → dk_contact() (Contact page, footer, thank-you, policies,
 *                       Track your order, invoices).
 *   Delivery charges    the two zones' flat-rate costs (saved into WooCommerce's zones) + days per zone →
 *                       dk_delivery() for every sentence that mentions them.
 *   Exchange            days + condition → dk_exchange().
 *   Invoices and emails business name (invoice), new order emails go to (WooCommerce's New / Cancelled / Failed
 *                       order recipients), emails to customers are signed (woocommerce_email_from_name).
 *   Stock               "Running low" at N left or fewer (Dashboard).
 * Policy pages stay her own text: the page says so under Delivery and Exchange with a "Change it" link, and
 * after a change the saved message links to the page again.
 */

defined('ABSPATH') || exit;

/* ────────────────────────────── Reading ────────────────────────────── */

function dk_shop_defaults() {
    return array(
        'open'       => 1,
        'closed_msg' => 'We’re taking a short break. Orders open again soon.',
        'reopen'     => '',
        'ann_on'     => 1,
        'ann_text'   => '',
        'ann_link'   => 'none',
        'phone'      => defined('DK_SHOP_PHONE') ? DK_SHOP_PHONE : '01700000000', // PLACEHOLDER until she saves
        'wa_same'    => 1,
        'whatsapp'   => '',
        'email'      => 'hello@daamkoto.com',      // PLACEHOLDER
        'hours'      => 'Sat–Thu, 10am – 8pm',     // PLACEHOLDER
        'studio'     => 'GEC Circle, Chittagong',  // PLACEHOLDER
        'facebook'   => 'https://www.facebook.com/daamkoto001/',
        'instagram'  => 'https://www.instagram.com/daamkotoofficial/',
        'messenger'  => 'https://m.me/daamkoto001',
        'days_local' => '1–3',
        'days_rest'  => '3–7',
        'ex_days'    => 3,
        'ex_cond'    => 'unworn, unwashed, tags on',
        'business'   => 'Daam Koto',
        'low_at'     => 2,
        'saved_at'   => 0,
    );
}

function dk_shop($key = null) {
    static $s = null;
    if ($s === null || $key === '__reset') {
        $saved = get_option('dk_shop', array());
        $s = array_merge(dk_shop_defaults(), is_array($saved) ? $saved : array());
        if ($key === '__reset') return $s;
    }
    return $key === null ? $s : ($s[$key] ?? null);
}

// Open for orders? Closed with an "open again" date opens by itself from that day.
function dk_shop_open() {
    if ((int) dk_shop('open')) return true;
    $re = (string) dk_shop('reopen');
    return $re !== '' && wp_date('Y-m-d') >= $re;
}

// 01812345678 → 01812-345678
function dk_phone_nice($digits) {
    $d = preg_replace('/\D/', '', (string) $digits);
    return strlen($d) === 11 ? substr($d, 0, 5) . '-' . substr($d, 5) : $d;
}

/* ── Delivery: the zones are the truth for the charge ── */

// [ 'local' => [zone, method], 'rest' => [zone, method] ]: the Chittagong district zone (state BD-10) and the
// Bangladesh zone (country BD), each with its first enabled flat rate.
function dk_delivery_zones() {
    $out = array('local' => null, 'rest' => null);
    if (!class_exists('WC_Shipping_Zones')) return $out;
    foreach (WC_Shipping_Zones::get_zones('admin') as $z) {
        $zone = new WC_Shipping_Zone($z['id']);
        $kind = null;
        foreach ($zone->get_zone_locations() as $loc) {
            if ($loc->type === 'state' && $loc->code === 'BD:BD-10') $kind = 'local';
            elseif ($loc->type === 'country' && $loc->code === 'BD' && $kind === null) $kind = 'rest';
        }
        if (!$kind || $out[$kind]) continue;
        foreach ($zone->get_shipping_methods(true) as $m) {
            if ($m->id === 'flat_rate') { $out[$kind] = array($zone, $m); break; }
        }
    }
    return $out;
}

function dk_delivery() {
    static $d = null;
    if ($d !== null) return $d;
    $z = dk_delivery_zones();
    $cost = function ($pair, $fallback) {
        if (!$pair) return $fallback;
        $c = $pair[1]->get_option('cost');
        return is_numeric($c) ? (float) $c : $fallback;
    };
    $d = array(
        'local' => array('cost' => $cost($z['local'], 70), 'days' => (string) dk_shop('days_local')),
        'rest'  => array('cost' => $cost($z['rest'], 150), 'days' => (string) dk_shop('days_rest')),
    );
    return $d;
}

function dk_tk_plain($n) {
    return '৳' . number_format((float) $n, 0);
}

// The sentences: one place for every page that mentions delivery.
function dk_delivery_text($style = 'short') {
    $d = dk_delivery();
    $l = dk_tk_plain($d['local']['cost']);
    $r = dk_tk_plain($d['rest']['cost']);
    switch ($style) {
        case 'bar':   return 'Delivery across Bangladesh: ' . $l . ' in Chittagong district, ' . $r . ' elsewhere';
        case 'cart':  return $l . ' in Chittagong district, ' . $r . ' anywhere else in Bangladesh, from the district you enter.';
        case 'about': return $l . ' delivery in Chittagong district, ' . $r . ' anywhere else in Bangladesh. Pay when it arrives.';
        case 'days':  return $d['local']['days'] . ' days in Chittagong district, ' . $d['rest']['days'] . ' days anywhere in Bangladesh.';
        case 'contact': return $l . ' in Chittagong district, ' . $d['local']['days'] . ' days. ' . $r . ' elsewhere, ' . $d['rest']['days'] . ' days.';
    }
    return $l . ' in Chittagong district, ' . $r . ' elsewhere';
}

// Product page: "<b>৳70</b> in Chittagong district (1–3 days), <b>৳150</b> elsewhere (3–7 days)".
function dk_delivery_html() {
    $d = dk_delivery();
    return '<b>' . esc_html(dk_tk_plain($d['local']['cost'])) . '</b> in Chittagong district <span class="nowrap">(' . esc_html($d['local']['days']) . ' days)</span>, <b>'
         . esc_html(dk_tk_plain($d['rest']['cost'])) . '</b> elsewhere <span class="nowrap">(' . esc_html($d['rest']['days']) . ' days)</span>';
}

/* ── Exchange ── */

function dk_exchange($style = 'short') {
    $n = (int) dk_shop('ex_days');
    $days = $n === 1 ? '1 day' : $n . ' days';
    $cond = trim((string) dk_shop('ex_cond'));
    if ($style === 'full') return 'Within ' . $days . ($cond !== '' ? ', ' . $cond : '');
    if ($style === 'home') return 'Exchange within ' . $days . '.';
    return 'Within ' . $days;
}

/* ────────────────────────────── The shop side ────────────────────────────── */

// The announcement bar (top of every page). Closed for orders: the closed message instead.
function dk_announcement_bar() {
    if (!dk_shop_open()) {
        echo '<div class="dk-announcement-bar is-closed" role="status">' . esc_html(dk_shop('closed_msg')) . '</div>';
        return;
    }
    if (!(int) dk_shop('ann_on')) return;
    $text = trim((string) dk_shop('ann_text'));
    if ($text === '') $text = dk_delivery_text('bar');
    $url = dk_ann_url((string) dk_shop('ann_link'));
    echo '<div class="dk-announcement-bar">' . ($url ? '<a href="' . esc_url($url) . '">' . esc_html($text) . '</a>' : esc_html($text)) . '</div>';
}

function dk_ann_url($link) {
    if ($link === 'shop') return wc_get_page_permalink('shop');
    if (strpos($link, 'cat:') === 0) {
        $t = get_term((int) substr($link, 4), 'product_cat');
        return $t && !is_wp_error($t) ? get_term_link($t) : '';
    }
    if (strpos($link, 'product:') === 0) {
        $id = (int) substr($link, 8);
        return get_post_status($id) === 'publish' ? get_permalink($id) : '';
    }
    return '';
}

// Closed: nothing goes into the bag, checkout refuses.
add_filter('woocommerce_add_to_cart_validation', function ($ok) {
    if ($ok && !dk_shop_open()) {
        wc_add_notice(dk_shop('closed_msg'), 'error');
        return false;
    }
    return $ok;
}, 5);
add_action('woocommerce_checkout_process', function () {
    if (!dk_shop_open()) wc_add_notice(dk_shop('closed_msg'), 'error');
});
add_action('woocommerce_before_checkout_form', function () {
    if (!dk_shop_open()) wc_print_notice(dk_shop('closed_msg'), 'notice');
}, 1);

// Running low (Dashboard) at N left or fewer.
function dk_low_at() {
    return max(1, (int) dk_shop('low_at'));
}

// Her emails: the name customers see them from.
function dk_email_from_name() {
    return (string) get_option('woocommerce_email_from_name', get_bloginfo('name'));
}

function dk_order_email_to() {
    $s = get_option('woocommerce_new_order_settings', array());
    return is_array($s) && !empty($s['recipient']) ? $s['recipient'] : get_option('admin_email');
}

/* ────────────────────────────── Menu ────────────────────────────── */

add_action('admin_menu', function () {
    if (dk_admin_trimmed()) {
        $hook = add_menu_page('Shop settings', 'Shop settings', 'manage_woocommerce', 'dk-settings', 'dk_settings_page', 'dashicons-store', 7);
    } else {
        $hook = add_submenu_page('dk-home', 'Shop settings', 'Shop settings', 'manage_woocommerce', 'dk-settings', 'dk_settings_page');
    }
    add_action('load-' . $hook, 'dk_settings_load');
}, 13);

/* ────────────────────────────── Saving ────────────────────────────── */

function dk_settings_load() {
    if (!current_user_can('manage_woocommerce')) wp_die('Sorry, you can’t change the shop settings.');
    // The form's script, also when a save fails and the form is shown again with her words.
    add_action('admin_enqueue_scripts', function () {
        wp_enqueue_script('dk-admin', get_stylesheet_directory_uri() . '/assets/admin.js', array('jquery'), filemtime(get_stylesheet_directory() . '/assets/admin.js'), true);
    }, 20);

    // "Open it" from the closed line at the top of her screens.
    if (isset($_GET['dk_open_now'])) { // phpcs:ignore
        check_admin_referer('dk_open_now');
        $s = dk_shop();
        $s['open'] = 1;
        $s['reopen'] = '';
        update_option('dk_shop', $s, true);
        wp_safe_redirect(dk_admin_page_url('dk-settings', array('msg' => 'opened')));
        exit;
    }

    if (isset($_POST['dk_shop'])) { // phpcs:ignore
        check_admin_referer('dk_shop_save');
        $res = dk_settings_save(wp_unslash($_POST['dk_shop'])); // phpcs:ignore
        if (is_wp_error($res)) {
            $GLOBALS['dk_shop_error'] = $res->get_error_message();
            $GLOBALS['dk_shop_post']  = wp_unslash($_POST['dk_shop']); // phpcs:ignore
            return;
        }
        wp_safe_redirect(dk_admin_page_url('dk-settings', array('msg' => 'saved', 'remind' => implode(',', $res))));
        exit;
    }

}

function dk_url_or_empty($v, $host) {
    $v = trim((string) $v);
    if ($v === '') return '';
    if (!preg_match('#^https?://#i', $v)) $v = 'https://' . ltrim($v, '/');
    $h = wp_parse_url($v, PHP_URL_HOST);
    if (!$h || stripos($h, $host) === false) return new WP_Error('dk', 'That ' . ucfirst(strtok($host, '.')) . ' link doesn’t look right: it should be on ' . $host . '.');
    return esc_url_raw($v);
}

// A Bangladeshi mobile number, or words for her. dk_bd_phone() (functions.php, checkout) does the cleaning:
// Bengali digits, spaces, dashes, +88.
function dk_st_phone($v, $label) {
    $d = dk_bd_phone($v);
    if (!preg_match('/^01[3-9]\d{8}$/', $d)) return new WP_Error('dk', $label . ' doesn’t look like a Bangladeshi mobile number (like 01812-345678).');
    return $d;
}

// Saves the form. Returns the policy pages to remind her about (delivery, exchange), or a WP_Error.
function dk_settings_save($in) {
    $old = dk_shop();
    $s   = $old;

    $s['open']       = empty($in['open']) ? 0 : 1;
    $s['closed_msg'] = trim(sanitize_text_field($in['closed_msg'] ?? '')) ?: dk_shop_defaults()['closed_msg'];
    $re = trim((string) ($in['reopen'] ?? ''));
    $s['reopen']     = $s['open'] ? '' : (preg_match('/^\d{4}-\d{2}-\d{2}$/', $re) ? $re : '');

    $s['ann_on']   = empty($in['ann_on']) ? 0 : 1;
    $s['ann_text'] = trim(sanitize_text_field($in['ann_text'] ?? ''));
    $link = (string) ($in['ann_link'] ?? 'none');
    $s['ann_link'] = preg_match('/^(none|shop|cat:\d+|product:\d+)$/', $link) ? $link : 'none';

    $p = dk_st_phone($in['phone'] ?? '', 'The phone');
    if (is_wp_error($p)) return $p;
    $s['phone']   = $p;
    $s['wa_same'] = empty($in['wa_same']) ? 0 : 1;
    if ($s['wa_same']) {
        $s['whatsapp'] = '';
    } else {
        $w = dk_st_phone($in['whatsapp'] ?? '', 'The WhatsApp number');
        if (is_wp_error($w)) return $w;
        $s['whatsapp'] = $w;
    }
    $email = trim((string) ($in['email'] ?? ''));
    if ($email !== '' && !is_email($email)) return new WP_Error('dk', 'The email for customers doesn’t look right.');
    $s['email']  = sanitize_email($email);
    $s['hours']  = trim(sanitize_text_field($in['hours'] ?? ''));
    $s['studio'] = trim(sanitize_text_field($in['studio'] ?? ''));
    foreach (array('facebook' => 'facebook.com', 'instagram' => 'instagram.com', 'messenger' => 'm.me') as $k => $host) {
        $u = dk_url_or_empty($in[$k] ?? '', $host);
        if (is_wp_error($u)) return $u;
        $s[$k] = $u;
    }

    // Delivery: charges into WooCommerce's zones, days here.
    $costs = array();
    foreach (array('local', 'rest') as $k) {
        $raw = preg_replace('/[^\d]/', '', (string) ($in['cost_' . $k] ?? ''));
        if ($raw === '') return new WP_Error('dk', 'Type the delivery charge for ' . ($k === 'local' ? 'Chittagong district' : 'the rest of Bangladesh') . ' (0 for free).');
        $costs[$k] = (int) $raw;
        $days = trim(str_replace('-', '–', sanitize_text_field($in['days_' . $k] ?? '')));
        if ($days === '') return new WP_Error('dk', 'How many days does delivery take ' . ($k === 'local' ? 'in Chittagong district' : 'to the rest of Bangladesh') . '? Like 1–3.');
        $s['days_' . $k] = $days;
    }
    $before = dk_delivery();
    $zones  = dk_delivery_zones();
    foreach ($costs as $k => $c) {
        if (!$zones[$k]) continue;
        $m = $zones[$k][1];
        if ((string) $m->get_option('cost') === (string) $c) continue;
        $m->init_instance_settings();
        $settings = $m->instance_settings;
        $settings['cost'] = (string) $c;
        update_option($m->get_instance_option_key(), $settings, 'yes');
    }
    WC_Cache_Helper::get_transient_version('shipping', true);

    $ex = (int) ($in['ex_days'] ?? 0);
    if ($ex < 1 || $ex > 60) return new WP_Error('dk', 'Exchange days: a number from 1 to 60.');
    $s['ex_days'] = $ex;
    $s['ex_cond'] = trim(sanitize_text_field($in['ex_cond'] ?? ''));

    $s['business'] = trim(sanitize_text_field($in['business'] ?? '')) ?: 'Daam Koto';
    $to = trim((string) ($in['order_email'] ?? ''));
    if (!is_email($to)) return new WP_Error('dk', 'New order emails need a working email address.');
    foreach (array('woocommerce_new_order_settings', 'woocommerce_cancelled_order_settings', 'woocommerce_failed_order_settings') as $opt) {
        $o = get_option($opt, array());
        $o = is_array($o) ? $o : array();
        $o['recipient'] = sanitize_email($to);
        update_option($opt, $o);
    }
    $from = trim(sanitize_text_field($in['from_name'] ?? ''));
    if ($from !== '') update_option('woocommerce_email_from_name', $from);

    $s['low_at']   = max(1, min(50, (int) ($in['low_at'] ?? 2)));
    unset($s['tiktok']); // a TikTok link was in v5 for one day (removed 10 Dec)
    $s['saved_at'] = time();
    update_option('dk_shop', $s, true);
    dk_shop('__reset');

    $remind = array();
    if ($costs['local'] != $before['local']['cost'] || $costs['rest'] != $before['rest']['cost'] || $s['days_local'] !== $old['days_local'] || $s['days_rest'] !== $old['days_rest']) $remind[] = 'delivery';
    if ($s['ex_days'] !== (int) $old['ex_days'] || $s['ex_cond'] !== $old['ex_cond']) $remind[] = 'exchange';
    return $remind;
}

/* ────────────────────────────── The page ────────────────────────────── */

function dk_settings_page() {
    $s = dk_shop();
    if (!empty($GLOBALS['dk_shop_post'])) {
        $p = (array) $GLOBALS['dk_shop_post'];
        foreach (array('open', 'ann_on', 'wa_same') as $b) $p[$b] = empty($p[$b]) ? 0 : 1;
        $s = array_merge($s, array_map('sanitize_text_field', $p));
    }
    $d     = dk_delivery();
    $cost_local = $GLOBALS['dk_shop_post']['cost_local'] ?? $d['local']['cost'];
    $cost_rest  = $GLOBALS['dk_shop_post']['cost_rest'] ?? $d['rest']['cost'];
    $to    = $GLOBALS['dk_shop_post']['order_email'] ?? dk_order_email_to();
    $from  = $GLOBALS['dk_shop_post']['from_name'] ?? dk_email_from_name();
    $zones = dk_delivery_zones();
    $cats  = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array((int) get_option('default_product_cat'))));
    $prods = get_posts(array('post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'tax_query' => array(array('taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => 'dk-demo', 'operator' => 'NOT IN')))); // phpcs:ignore
    $n     = 'dk_shop';
    $remind = array_filter(explode(',', sanitize_text_field(wp_unslash($_GET['remind'] ?? '')))); // phpcs:ignore
    $pages = array('delivery' => array('delivery-policy', 'Delivery policy'), 'exchange' => array('return-exchange-policy', 'Return and exchange policy'));
    $phone_shown = dk_phone_nice($s['phone']);
    ?>
    <div class="wrap dk-adm dk-adm-settingspage">
        <?php dk_admin_tabs('settings'); ?>
        <h1 class="dk-adm-title">Shop settings</h1>
        <p class="dk-adm-lead">The words and numbers customers see across the shop. Change them here, they change everywhere.</p>
        <?php if (!empty($GLOBALS['dk_shop_error'])) : ?><p class="dk-adm-msg is-error" role="alert"><?php echo esc_html($GLOBALS['dk_shop_error']); ?> Nothing was saved.</p><?php endif; ?>
        <?php if (($_GET['msg'] ?? '') === 'saved') : // phpcs:ignore ?>
            <p class="dk-adm-msg" role="status">Saved. The shop shows the new details now.<?php
                foreach ($remind as $r) {
                    if (!isset($pages[$r])) continue;
                    $pg = get_page_by_path($pages[$r][0]);
                    if (!$pg) continue;
                    $edit = get_edit_post_link($pg->ID, 'raw');
                    echo ' <span class="dk-st-remind">Your ' . esc_html($pages[$r][1]) . ' page still has the old ' . ($r === 'delivery' ? 'delivery details' : 'exchange details') . '. <a href="' . esc_url($edit ?: get_permalink($pg)) . '">Change it now</a></span>';
                } ?></p>
        <?php elseif (($_GET['msg'] ?? '') === 'opened') : // phpcs:ignore ?>
            <p class="dk-adm-msg" role="status">The shop is open for orders again.</p>
        <?php endif; ?>

        <nav class="dk-st-jump" aria-label="Sections">
            <a href="#dkStTake">Taking orders</a><a href="#dkStAnn">Announcement bar</a><a href="#dkStContact">Contact</a><a href="#dkStDelivery">Delivery</a><a href="#dkStExchange">Exchange</a><a href="#dkStEmails">Invoices and emails</a><a href="#dkStStock">Stock</a>
        </nav>

        <form method="post" action="<?php echo esc_url(dk_admin_page_url('dk-settings')); ?>" class="dk-adm-cols dk-st-form" id="dkShopForm">
            <?php wp_nonce_field('dk_shop_save'); ?>
            <div>
                <section class="dk-adm-sec dk-st-take" id="dkStTake">
                    <h2>Taking orders <small>for Eid breaks and holidays</small></h2>
                    <label class="dk-adm-switch"><input type="checkbox" name="<?php echo $n; ?>[open]" value="1" id="dkStOpen"<?php checked((int) $s['open']); ?> /><i aria-hidden="true"></i>Open for orders</label>
                    <p class="dk-adm-hint dk-st-hint">Turn it off to take a break. Customers can still look at your products, but they can’t order. They see your message at the top of every page.</p>
                    <div class="dk-st-grid" data-dk-closed>
                        <div class="is-wide"><label class="dk-adm-l" for="dkStMsg">Message while closed</label><input class="dk-adm-in" id="dkStMsg" name="<?php echo $n; ?>[closed_msg]" value="<?php echo esc_attr($s['closed_msg']); ?>" maxlength="140" /></div>
                        <div><label class="dk-adm-l" for="dkStReopen">Open again on <small>(optional: the shop opens by itself on this day)</small></label><input class="dk-adm-in" type="date" id="dkStReopen" name="<?php echo $n; ?>[reopen]" value="<?php echo esc_attr($s['reopen']); ?>" min="<?php echo esc_attr(wp_date('Y-m-d')); ?>" /></div>
                    </div>
                </section>

                <section class="dk-adm-sec" id="dkStAnn">
                    <h2>Announcement bar <small>the strip at the very top</small></h2>
                    <label class="dk-adm-switch"><input type="checkbox" name="<?php echo $n; ?>[ann_on]" value="1" id="dkStAnnOn"<?php checked((int) $s['ann_on']); ?> /><i aria-hidden="true"></i>Show it</label>
                    <div data-dk-ann>
                        <label class="dk-adm-l dk-st-gap" for="dkStAnnText">What it says</label>
                        <input class="dk-adm-in" id="dkStAnnText" name="<?php echo $n; ?>[ann_text]" value="<?php echo esc_attr($s['ann_text']); ?>" maxlength="120" placeholder="<?php echo esc_attr(dk_delivery_text('bar')); ?>" />
                        <p class="dk-adm-hint">Keep it short. Leave it empty to show your delivery charges.</p>
                        <label class="dk-adm-l" for="dkStAnnLink">Tapping it opens <small>(optional)</small></label>
                        <select class="dk-adm-in" id="dkStAnnLink" name="<?php echo $n; ?>[ann_link]">
                            <option value="none"<?php selected($s['ann_link'], 'none'); ?>>Nothing</option>
                            <option value="shop"<?php selected($s['ann_link'], 'shop'); ?>>The shop</option>
                            <optgroup label="A category">
                                <?php foreach ($cats as $t) : ?><option value="cat:<?php echo (int) $t->term_id; ?>"<?php selected($s['ann_link'], 'cat:' . $t->term_id); ?>><?php echo esc_html(($t->parent ? '— ' : '') . html_entity_decode($t->name, ENT_QUOTES, 'UTF-8')); ?></option><?php endforeach; ?>
                            </optgroup>
                            <optgroup label="A product">
                                <?php foreach ($prods as $pid) : ?><option value="product:<?php echo (int) $pid; ?>"<?php selected($s['ann_link'], 'product:' . $pid); ?>><?php echo esc_html(get_the_title($pid)); ?></option><?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>
                </section>

                <section class="dk-adm-sec" id="dkStContact">
                    <h2>How customers reach you <small>Contact page, footer, thank-you, policies, invoices</small></h2>
                    <div class="dk-st-grid">
                        <div><label class="dk-adm-l" for="dkStPhone">Phone</label><input class="dk-adm-in" id="dkStPhone" name="<?php echo $n; ?>[phone]" value="<?php echo esc_attr($phone_shown); ?>" inputmode="tel" required /></div>
                        <div><label class="dk-adm-l" for="dkStWa">WhatsApp</label><input class="dk-adm-in" id="dkStWa" name="<?php echo $n; ?>[whatsapp]" value="<?php echo esc_attr($s['wa_same'] ? $phone_shown : dk_phone_nice($s['whatsapp'])); ?>" inputmode="tel" />
                            <label class="dk-adm-tick dk-st-same"><input type="checkbox" name="<?php echo $n; ?>[wa_same]" value="1" id="dkStWaSame"<?php checked((int) $s['wa_same']); ?> /> Same as the phone</label></div>
                        <div><label class="dk-adm-l" for="dkStEmail">Email for customers</label><input class="dk-adm-in" type="email" id="dkStEmail" name="<?php echo $n; ?>[email]" value="<?php echo esc_attr($s['email']); ?>" /></div>
                        <div><label class="dk-adm-l" for="dkStHours">Hours you answer</label><input class="dk-adm-in" id="dkStHours" name="<?php echo $n; ?>[hours]" value="<?php echo esc_attr($s['hours']); ?>" placeholder="Sat–Thu, 10am – 8pm" /></div>
                        <div class="is-wide"><label class="dk-adm-l" for="dkStStudio">Studio address <small>(leave empty to hide it)</small></label><input class="dk-adm-in" id="dkStStudio" name="<?php echo $n; ?>[studio]" value="<?php echo esc_attr($s['studio']); ?>" /></div>
                        <div><label class="dk-adm-l" for="dkStFb">Facebook page</label><input class="dk-adm-in" id="dkStFb" name="<?php echo $n; ?>[facebook]" value="<?php echo esc_attr(preg_replace('#^https?://(www\.)?#', '', rtrim($s['facebook'], '/'))); ?>" /></div>
                        <div><label class="dk-adm-l" for="dkStIg">Instagram</label><input class="dk-adm-in" id="dkStIg" name="<?php echo $n; ?>[instagram]" value="<?php echo esc_attr(preg_replace('#^https?://(www\.)?#', '', rtrim($s['instagram'], '/'))); ?>" /></div>
                        <div><label class="dk-adm-l" for="dkStMs">Messenger <small>(leave empty to hide it)</small></label><input class="dk-adm-in" id="dkStMs" name="<?php echo $n; ?>[messenger]" value="<?php echo esc_attr(preg_replace('#^https?://(www\.)?#', '', $s['messenger'])); ?>" placeholder="m.me/yourpage" /></div>
                    </div>
                </section>

                <section class="dk-adm-sec" id="dkStDelivery">
                    <h2>Delivery charges <small>customers pay the charge for their district</small></h2>
                    <?php foreach (array('local' => array('Chittagong district', 'Chattogram only'), 'rest' => array('Rest of Bangladesh', 'the other 63 districts')) as $k => $w) : ?>
                        <div class="dk-st-zone">
                            <div><b><?php echo esc_html($w[0]); ?></b><small><?php echo esc_html($w[1]); ?><?php if (!$zones[$k]) : ?> · <em class="dk-st-warn">no delivery zone found</em><?php endif; ?></small></div>
                            <span class="dk-adm-money"><input class="dk-adm-in" name="<?php echo $n; ?>[cost_<?php echo $k; ?>]" id="dkStCost_<?php echo $k; ?>" value="<?php echo esc_attr((string) round((float) ($k === 'local' ? $cost_local : $cost_rest))); ?>" inputmode="numeric" aria-label="<?php echo esc_attr($w[0] . ' charge'); ?>" /></span>
                            <div class="dk-st-days"><input class="dk-adm-in" name="<?php echo $n; ?>[days_<?php echo $k; ?>]" id="dkStDays_<?php echo $k; ?>" value="<?php echo esc_attr($s['days_' . $k]); ?>" aria-label="<?php echo esc_attr($w[0] . ' days'); ?>" /><span>days</span></div>
                        </div>
                    <?php endforeach; ?>
                    <p class="dk-adm-hint dk-st-after">The new charge is used at checkout and everywhere the shop mentions delivery.<?php echo dk_st_policy_note('delivery-policy', 'Delivery policy'); // phpcs:ignore ?></p>
                </section>

                <section class="dk-adm-sec" id="dkStExchange">
                    <h2>Exchange <small>home page, product pages, the bag</small></h2>
                    <div class="dk-st-grid">
                        <div><label class="dk-adm-l" for="dkStEx">Customers can ask within</label><div class="dk-st-days"><input class="dk-adm-in dk-st-num" id="dkStEx" name="<?php echo $n; ?>[ex_days]" value="<?php echo esc_attr((string) $s['ex_days']); ?>" inputmode="numeric" /><span>days of delivery</span></div></div>
                        <div><label class="dk-adm-l" for="dkStCond">Only if</label><input class="dk-adm-in" id="dkStCond" name="<?php echo $n; ?>[ex_cond]" value="<?php echo esc_attr($s['ex_cond']); ?>" placeholder="unworn, unwashed, tags on" /></div>
                    </div>
                    <?php if ($dk_note = dk_st_policy_note('return-exchange-policy', 'Return and exchange policy')) : ?><p class="dk-adm-hint dk-st-after"><?php echo trim($dk_note); // phpcs:ignore ?></p><?php endif; ?>
                </section>

                <section class="dk-adm-sec" id="dkStEmails">
                    <h2>Invoices and emails</h2>
                    <div class="dk-st-grid">
                        <div class="is-wide"><label class="dk-adm-l" for="dkStBiz">Business name <small>(as on your trade licence, printed on invoices)</small></label><input class="dk-adm-in" id="dkStBiz" name="<?php echo $n; ?>[business]" value="<?php echo esc_attr($s['business']); ?>" /></div>
                        <div><label class="dk-adm-l" for="dkStTo">New order emails go to</label><input class="dk-adm-in" type="email" id="dkStTo" name="<?php echo $n; ?>[order_email]" value="<?php echo esc_attr($to); ?>" required /></div>
                        <div><label class="dk-adm-l" for="dkStFrom">Emails to customers are signed</label><input class="dk-adm-in" id="dkStFrom" name="<?php echo $n; ?>[from_name]" value="<?php echo esc_attr($from); ?>" /></div>
                    </div>
                </section>

                <section class="dk-adm-sec" id="dkStStock">
                    <h2>Stock</h2>
                    <div class="dk-st-days dk-st-low"><label for="dkStLow">Show a piece under “Running low” at</label><input class="dk-adm-in dk-st-num" id="dkStLow" name="<?php echo $n; ?>[low_at]" value="<?php echo esc_attr((string) $s['low_at']); ?>" inputmode="numeric" /><span>left or fewer</span></div>
                </section>
            </div>

            <div>
                <section class="dk-adm-sec dk-st-prev" aria-label="Where it shows">
                    <h2>Where it shows</h2>
                    <p class="dk-adm-l">Top of every page</p>
                    <div class="dk-st-ann" id="dkPvAnn"></div>
                    <div class="dk-st-head"><span lang="bn">দাম কতো?</span></div>
                    <p class="dk-adm-l">Product page</p>
                    <div class="dk-st-dark"><b>Delivery</b><span id="dkPvDel"></span></div>
                    <p class="dk-adm-l">Home page, product page, bag</p>
                    <div class="dk-st-dark"><b>Exchange</b><span id="dkPvEx"></span></div>
                    <p class="dk-adm-l">Contact page and footer</p>
                    <div class="dk-st-dark dk-st-contact" id="dkPvContact"></div>
                </section>
                <div class="dk-st-save">
                    <button class="dk-adm-btn is-amber" type="submit">Save settings</button>
                    <?php if ($s['saved_at']) : ?><p class="dk-adm-hint">Last saved <?php echo esc_html(strtolower(dk_ord_day(new WC_DateTime('@' . (int) $s['saved_at']))) . ' at ' . wp_date('g:i a', (int) $s['saved_at'])); ?></p><?php endif; ?>
                </div>
            </div>
        </form>
        <div class="dk-adm-sticky dk-st-sticky"><button class="dk-adm-btn is-amber" type="submit" form="dkShopForm">Save settings</button></div>
    </div>
    <?php
}

// Under Delivery / Exchange: her policy page doesn't follow these boxes, so say so and link straight to it.
function dk_st_policy_note($slug, $name) {
    $pg = get_page_by_path($slug);
    if (!$pg || $pg->post_status !== 'publish') return '';
    $edit = get_edit_post_link($pg->ID, 'raw');
    return ' ' . esc_html('Your ' . $name . ' page doesn’t change by itself.') . ($edit ? ' <a href="' . esc_url($edit) . '">Change it</a>' : '');
}

// Every one of her screens: a line at the top while the shop is closed.
function dk_closed_line() {
    if (dk_shop_open()) return;
    $re = (string) dk_shop('reopen');
    echo '<p class="dk-adm-closed" role="status"><b>Your shop is closed for orders.</b> '
        . esc_html($re ? 'It opens again by itself on ' . wp_date('j M', strtotime($re)) . '.' : 'Customers can look but not order.')
        . ' <a href="' . esc_url(wp_nonce_url(dk_admin_page_url('dk-settings', array('dk_open_now' => 1)), 'dk_open_now')) . '">Open it now</a></p>';
}
