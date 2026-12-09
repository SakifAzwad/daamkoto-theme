<?php
/**
 * Daam Koto — stock per size (Day 12). Loaded by functions.php.
 *
 * What she physically has: tops in each body size, pants in each pant size. So stock is
 *   _dk_stock_on   'yes' | 'no'  (no = don't count: always available, e.g. made to order)
 *   _dk_stock_top  array( kind => array( body slug => qty ) )   kind: 'top', or e.g. 'short' / 'long'
 *   _dk_stock_pant array( pant slug => qty )
 * on the product, and on each variation
 *   _dk_top        the kind of top it uses ('top' when there is one kind)
 *   _dk_has_pant   'yes' when it comes with a pant (Day 9)
 * A "Full set · Body 38 · Pant M" order takes one 38 top and one M pant; "Single top · Body 38"
 * only the top. Taken when the order is placed (any of on-hold, processing, On the way, completed),
 * put back when it is cancelled, refunded or failed (order meta _dk_stock_taken).
 * WooCommerce's own stock counting stays off; the variations' In stock / Out of stock follow these
 * numbers, so sold-out options and products show as sold out everywhere.
 * Kinds of top on Day 9's products (no _dk_top yet): from Length (Short / Long) or Sleeve inner,
 * else one kind, "Top".
 */

defined('ABSPATH') || exit;

function dk_stock_on($product_id) {
    return get_post_meta($product_id, '_dk_stock_on', true) === 'yes';
}

function dk_stock_top($product_id) {
    $v = get_post_meta($product_id, '_dk_stock_top', true);
    return is_array($v) ? $v : array();
}

function dk_stock_pant($product_id) {
    $v = get_post_meta($product_id, '_dk_stock_pant', true);
    return is_array($v) ? $v : array();
}

// The variation's kind of top: its _dk_top, else read from Length / Sleeve inner, else 'top'.
function dk_variation_kind($variation) {
    if (!$variation) return 'top';
    $k = $variation->get_meta('_dk_top');
    if ($k !== '') return $k;
    $attrs = $variation->get_attributes();
    foreach (array('pa_length', 'pa_sleeve-inner') as $tax) {
        if (!empty($attrs[$tax])) return sanitize_title($attrs[$tax]);
    }
    return 'top';
}

// Kinds of top on a product: key => name, in order. Saved list first (her screen), else read.
function dk_stock_kinds($product) {
    $saved = $product->get_meta('_dk_tops');
    if (is_array($saved) && $saved) return $saved;
    $kinds = array();
    if ($product->is_type('variable')) {
        foreach ($product->get_children() as $cid) {
            $v = wc_get_product($cid);
            if (!$v) continue;
            $key = dk_variation_kind($v);
            if (isset($kinds[$key])) continue;
            $name = 'Top';
            foreach (array('pa_length', 'pa_sleeve-inner') as $tax) {
                $attrs = $v->get_attributes();
                if (!empty($attrs[$tax]) && sanitize_title($attrs[$tax]) === $key) {
                    $t = get_term_by('slug', $attrs[$tax], $tax);
                    $name = $t ? $t->name : $attrs[$tax];
                }
            }
            $kinds[$key] = $name;
        }
    }
    return $kinds ?: array('top' => 'Top');
}

// How many left: a top kind in a body size, or a pant size. null = not counted.
function dk_stock_left($product_id, $kind, $body = '', $pant = '') {
    if (!dk_stock_on($product_id)) return null;
    $out = array();
    if ($body !== '') {
        $top        = dk_stock_top($product_id);
        $out['top'] = isset($top[$kind][$body]) ? max(0, (int) $top[$kind][$body]) : 0;
    }
    if ($pant !== '') {
        $p           = dk_stock_pant($product_id);
        $out['pant'] = isset($p[$pant]) ? max(0, (int) $p[$pant]) : 0;
    }
    return $out;
}

// Each variation In stock / Out of stock from the numbers (any size of its top, and a pant if needed).
function dk_stock_sync($product_id) {
    $product = wc_get_product($product_id);
    if (!$product || !$product->is_type('variable')) return;
    $on   = dk_stock_on($product_id);
    $top  = dk_stock_top($product_id);
    $pant = dk_stock_pant($product_id);
    $any_pant = $pant && max(array_map('intval', $pant)) > 0;
    foreach ($product->get_children() as $cid) {
        $v = wc_get_product($cid);
        if (!$v) continue;
        $in = true;
        if ($on) {
            $kind = dk_variation_kind($v);
            $in   = !empty($top[$kind]) && max(array_map('intval', $top[$kind])) > 0;
            if ($in && $v->get_meta('_dk_has_pant') === 'yes') $in = $any_pant;
        }
        $status = $in ? 'instock' : 'outofstock';
        if ($v->get_stock_status() !== $status || $v->get_manage_stock()) {
            $v->set_manage_stock(false);
            $v->set_stock_status($status);
            $v->save();
        }
    }
    WC_Product_Variable::sync($product_id);
    wc_delete_product_transients($product_id);
}

// The order line's kind of top, body and pant slugs (saved at checkout; older orders: read back).
function dk_item_stock_keys($item) {
    $variation = $item->get_product();
    $kind = $item->get_meta('_dk_top');
    if ($kind === '') $kind = dk_variation_kind($variation);
    $body = $item->get_meta('_dk_body_slug');
    if ($body === '' && $item->get_meta('Body size') !== '') $body = sanitize_title($item->get_meta('Body size'));
    $pant = $item->get_meta('_dk_pant_slug');
    if ($pant === '' && $item->get_meta('Pant size') !== '') $pant = sanitize_title($item->get_meta('Pant size'));
    return array($kind, $body, $pant);
}

// Take ($sign -1) or put back (+1) an order's pieces.
function dk_stock_apply($order, $sign) {
    $touched = array();
    foreach ($order->get_items() as $item) {
        $pid = $item->get_product_id();
        if (!$pid || !dk_stock_on($pid)) continue;
        list($kind, $body, $pant) = dk_item_stock_keys($item);
        $qty = (int) $item->get_quantity() - (int) $order->get_qty_refunded_for_item($item->get_id());
        if ($qty <= 0) continue;
        if ($body !== '') {
            $top = dk_stock_top($pid);
            $top[$kind][$body] = max(0, (int) ($top[$kind][$body] ?? 0) + $sign * $qty);
            update_post_meta($pid, '_dk_stock_top', $top);
        }
        if ($pant !== '') {
            $p        = dk_stock_pant($pid);
            $p[$pant] = max(0, (int) ($p[$pant] ?? 0) + $sign * $qty);
            update_post_meta($pid, '_dk_stock_pant', $p);
        }
        $touched[$pid] = true;
    }
    foreach (array_keys($touched) as $pid) dk_stock_sync($pid);
    return array_keys($touched);
}

add_action('woocommerce_order_status_changed', function ($order_id, $from, $to, $order) {
    if (!$order) $order = wc_get_order($order_id);
    if (!$order) return;
    $taken = $order->get_meta('_dk_stock_taken') === 'yes';
    if (!$taken && in_array($to, array('on-hold', 'processing', 'shipped', 'completed'), true)) {
        if (dk_stock_apply($order, -1)) $order->add_order_note('Stock taken off (sizes).');
        $order->update_meta_data('_dk_stock_taken', 'yes');
        $order->save_meta_data();
    } elseif ($taken && in_array($to, array('cancelled', 'refunded', 'failed'), true)) {
        if (dk_stock_apply($order, 1)) $order->add_order_note('Stock put back (sizes).');
        $order->update_meta_data('_dk_stock_taken', 'no');
        $order->save_meta_data();
    }
}, 10, 4);

// The keys on the order line, so later edits to the product can't change what was taken.
add_action('woocommerce_checkout_create_order_line_item', function ($item, $key, $values) {
    $variation = !empty($values['variation_id']) ? wc_get_product($values['variation_id']) : null;
    $item->add_meta_data('_dk_top', dk_variation_kind($variation), true);
    if (!empty($values['dk_body'])) $item->add_meta_data('_dk_body_slug', sanitize_title($values['dk_body']), true);
    if (!empty($values['dk_pant'])) $item->add_meta_data('_dk_pant_slug', sanitize_title($values['dk_pant']), true);
}, 20, 3);

// No more in the cart than she has (this line plus the same size already in the cart).
add_filter('woocommerce_add_to_cart_validation', function ($passed, $product_id, $qty, $variation_id = 0) {
    if (!$passed || !dk_stock_on($product_id)) return $passed;
    $variation = $variation_id ? wc_get_product($variation_id) : null;
    $kind  = dk_variation_kind($variation);
    $picks = dk_pick_terms($product_id);
    $body  = !empty($picks['body']) ? sanitize_title(dk_posted_pick('body', $picks['body'])) : '';
    $pant  = (!empty($picks['pant']) && dk_needs_pant($variation_id)) ? sanitize_title(dk_posted_pick('pant', $picks['pant'])) : '';
    if ($body === '' && $pant === '') return $passed;
    $left = dk_stock_left($product_id, $kind, $body, $pant);
    $in_cart_top = 0;
    $in_cart_pant = 0;
    foreach (WC()->cart ? WC()->cart->get_cart() : array() as $ci) {
        if ((int) $ci['product_id'] !== (int) $product_id) continue;
        $cv = !empty($ci['variation_id']) ? wc_get_product($ci['variation_id']) : null;
        if ($body !== '' && dk_variation_kind($cv) === $kind && sanitize_title($ci['dk_body'] ?? '') === $body) $in_cart_top += (int) $ci['quantity'];
        if ($pant !== '' && sanitize_title($ci['dk_pant'] ?? '') === $pant) $in_cart_pant += (int) $ci['quantity'];
    }
    if ($body !== '' && $left['top'] < $qty + $in_cart_top) {
        wc_add_notice($left['top'] > $in_cart_top
            ? sprintf('Only %d left in body %s.', $left['top'] - $in_cart_top, strtoupper($body))
            : sprintf('Body %s is sold out.', strtoupper($body)), 'error');
        return false;
    }
    if ($pant !== '' && $left['pant'] < $qty + $in_cart_pant) {
        wc_add_notice($left['pant'] > $in_cart_pant
            ? sprintf('Only %d left in pant %s.', $left['pant'] - $in_cart_pant, strtoupper($pant))
            : sprintf('Pant %s is sold out.', strtoupper($pant)), 'error');
        return false;
    }
    return $passed;
}, 20, 4);

// Product page: each variation's kind of top (slider.js marks sold-out sizes with it).
add_filter('woocommerce_available_variation', function ($data, $product, $variation) {
    $data['dk_top'] = dk_variation_kind($variation);
    return $data;
}, 10, 3);

// Product page: the numbers slider.js needs (null when not counted).
function dk_stock_for_js($product_id) {
    if (!dk_stock_on($product_id)) return null;
    return array('top' => dk_stock_top($product_id), 'pant' => dk_stock_pant($product_id));
}
