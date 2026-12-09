<?php
// Day 12: stock per size, and her admin (Dashboard, Add a product, My products). See the files' headers.
require_once get_stylesheet_directory() . '/inc/shop-settings.php';
require_once get_stylesheet_directory() . '/inc/stock.php';
require_once get_stylesheet_directory() . '/inc/shop-admin.php';
require_once get_stylesheet_directory() . '/inc/shop-orders.php';
require_once get_stylesheet_directory() . '/inc/shop-customers.php';
require_once get_stylesheet_directory() . '/inc/shop-promos.php';
require_once get_stylesheet_directory() . '/inc/shop-cats.php';

// Enqueue parent and child theme styles
function astra_child_enqueue_styles() {
    wp_enqueue_style(
        'astra-parent-style',
        get_template_directory_uri() . '/style.css'
    );
    // Version = file modification time: browsers and LiteSpeed cache the file,
    // and get the new one as soon as it changes.
    wp_enqueue_style(
        'astra-child-style',
        get_stylesheet_directory_uri() . '/style.css',
        array('astra-parent-style'),
        filemtime(get_stylesheet_directory() . '/style.css')
    );
    // Google Fonts
    wp_enqueue_style(
        'dk-fonts',
        // Tiro Bangla: Bengali glyphs (Playfair and DM Sans have none), so "দাম কতো?" looks the same on every device.
        'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&family=Tiro+Bangla&display=swap',
        array(),
        null
    );
}
add_action('wp_enqueue_scripts', 'astra_child_enqueue_styles');

// Site-wide polish (assets/site.css): header, eyebrow labels, footer. After style.css.
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style(
        'dk-site',
        get_stylesheet_directory_uri() . '/assets/site.css',
        array('astra-child-style'),
        filemtime(get_stylesheet_directory() . '/assets/site.css')
    );
});

// Shop, category, tag and product-search pages (assets/shop.css), Day 4.
// The product page reuses its cards (.dk-sp-card) for "More like this".
add_action('wp_enqueue_scripts', function() {
    if (!dk_is_shop_page() && !is_product() && !is_page('wishlist')) return;
    wp_enqueue_style(
        'dk-shop',
        get_stylesheet_directory_uri() . '/assets/shop.css',
        array('dk-site'),
        filemtime(get_stylesheet_directory() . '/assets/shop.css')
    );
});

// Single product (assets/product.css), Day 5.
add_action('wp_enqueue_scripts', function() {
    if (!is_product()) return;
    wp_enqueue_style(
        'dk-product',
        get_stylesheet_directory_uri() . '/assets/product.css',
        array('dk-shop'),
        filemtime(get_stylesheet_directory() . '/assets/product.css')
    );
});

// Homepage styles (assets/home.css), after the main stylesheet.
add_action('wp_enqueue_scripts', function() {
    if (!is_front_page()) return;
    wp_enqueue_style(
        'dk-home',
        get_stylesheet_directory_uri() . '/assets/home.css',
        array('astra-child-style'),
        filemtime(get_stylesheet_directory() . '/assets/home.css')
    );
});

// Remove Astra page title on front page
add_filter('astra_the_title', function($title) {
    if (is_front_page()) return '';
    return $title;
});

// Remove Astra breadcrumbs on the shop pages (archive-product.php prints its own)
add_filter('astra_breadcrumbs_enabled', function($enabled) {
    if (is_shop() || is_product_taxonomy() || is_front_page()) return false;
    return $enabled;
});

// Remove Astra footer credits
add_filter('astra_footer_credits', function() {
    return '';
});

// Remove WordPress generator meta tag
remove_action('wp_head', 'wp_generator');

// Add the Logo Bar at the very top of the site (above Astra's navbar)
// URL of a brand file in assets/brand/ (logo, wordmark, sewing machine, site icon).
function dk_brand_url( $file ) {
    return get_stylesheet_directory_uri() . '/assets/brand/' . $file;
}

add_action( 'astra_header_before', 'dk_add_logo_bar' );
function dk_add_logo_bar() {
    // Desktop header, top to bottom: announcement bar, logo row (logo centred,
    // bag at the far right), then Astra's menu row. Phones use dk_mobile_header().
    ?>
    <!-- ANNOUNCEMENT BAR (every page): her Shop settings (inc/shop-settings.php), or the closed message -->
    <?php dk_announcement_bar(); ?>

    <!-- LOGO BAR -->
    <div class="dk-logo-bar">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dk-logo-link">
            <?php
            // A logo set in Appearance → Customize → Site Identity wins; otherwise the
            // brand logo shipped with the theme (sewing machine + দাম কতো?).
            $custom_logo_id = get_theme_mod( 'custom_logo' );
            if ( $custom_logo_id ) {
                echo wp_get_attachment_image( $custom_logo_id, 'full', false, array( 'class' => 'dk-logo-img' ) );
            } else {
                ?>
                <img class="dk-logo-img" src="<?php echo esc_url( dk_brand_url( 'logo-cream-amber.png' ) ); ?>"
                     width="297" height="240" alt="Daam Koto? (দাম কতো?)" />
            <?php } ?>
        </a>
        <div class="dk-logo-search"><?php echo dk_search_button(true); ?></div>
        <div class="dk-logo-cart"><?php echo dk_wishlist_icon() . dk_account_icon() . dk_cart_icon(); ?></div>
    </div>
    <?php
}

// Remove WooCommerce default breadcrumb (we use our own)
add_filter('woocommerce_breadcrumb_defaults', function($defaults) {
    return array_merge($defaults, array('wrap_before' => '', 'wrap_after' => ''));
});

function dk_enqueue_scripts() {
    wp_enqueue_script(
        'dk-main',
        get_stylesheet_directory_uri() . '/assets/slider.js',
        array('jquery'),
        filemtime(get_stylesheet_directory() . '/assets/slider.js'),
        true  // Load in footer
    );
    // Wishlist + live search (Day 11). The nonce only for logged-in pages (never cached).
    wp_localize_script('dk-main', 'dkSite', array(
        'ajaxUrl'   => admin_url('admin-ajax.php'),
        'loggedIn'  => is_user_logged_in(),
        'wlNonce'   => is_user_logged_in() ? wp_create_nonce('dk_wl') : '',
        'searchUrl' => rest_url('dk/v1/search'),
    ));
}
add_action('wp_enqueue_scripts', 'dk_enqueue_scripts');

// Inject custom mobile header on all pages (below the admin bar, above content)
add_action('wp_body_open', 'dk_mobile_header');
function dk_mobile_header() {
    if (is_admin()) return;
    ?>
    <div class="dk-mobile-header">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dk-mobile-logo">
        <img class="dk-mobile-logo-img" src="<?php echo esc_url( dk_brand_url( 'logo-cream-amber.png' ) ); ?>"
             width="297" height="240" alt="Daam Koto? (দাম কতো?)" />
    </a>
    <div class="dk-mobile-header-right">
        <?php echo dk_search_button() . dk_wishlist_icon() . dk_account_icon() . dk_cart_icon(); ?>
        <button class="dk-burger" id="dkBurger" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
    </div>
</div>
    <nav class="dk-mobile-nav" id="dkMobileNav">
        <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>">Shop</a>
        <a href="#">Sale</a>
        <a href="<?php echo esc_url(get_permalink(get_page_by_path('contact-us'))); ?>">Contact Us</a>
        <a href="<?php echo esc_url(get_permalink(get_page_by_path('about-us'))); ?>">About Us</a>
        <?php if ($dk_track = dk_track_url()) : ?><a href="<?php echo esc_url($dk_track); ?>">Track your order</a><?php endif; ?>
        <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>"><?php echo is_user_logged_in() ? 'My account' : 'Log in / Sign up'; ?></a>
    </nav>
    <?php
}

// Account icon (Day 10): Log in / sign up when logged out, My account when logged in.
function dk_account_icon() {
    $title = is_user_logged_in() ? 'My account' : 'Log in or sign up';
    ob_start(); ?>
    <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" class="dk-cart-icon dk-acct-icon" title="<?php echo esc_attr($title); ?>" aria-label="<?php echo esc_attr($title); ?>">
        <svg viewBox="0 0 24 24" fill="none" width="20" height="20" aria-hidden="true">
            <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.5"/>
            <path d="M4 21c1.2-4 4.4-6 8-6s6.8 2 8 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </a>
    <?php
    return ob_get_clean();
}

// Cart icon HTML with live count
function dk_cart_icon() {
    $count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    $url   = wc_get_cart_url();
    ob_start(); ?>
    <a href="<?php echo esc_url($url); ?>" class="dk-cart-icon" title="Cart">
        <svg viewBox="0 0 24 24" fill="none" width="20" height="20">
            <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4H6z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
            <line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.5"/>
            <path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
        <span class="dk-cart-count<?php echo $count > 0 ? ' has-items' : ''; ?>"><?php echo $count; ?></span>
    </a>
    <?php
    return ob_get_clean();
}

// Add cart icon to end of primary desktop menu
// The desktop bag icon lives in the logo row (dk_add_logo_bar), not in the menu,
// so the menu stays centred. The mobile header has its own (dk_mobile_header).





/* ============================================================
   DAAM KOTO — CART  [shortcode: dk_cart]  (Day 6)
   The Cart page holds ONLY the [dk_cart] shortcode. Styles: assets/cart.css
   (.dk-ca-*). JS: slider.js "CART PAGE" (live qty/remove via dk_update_cart).
   Delivery is set by the district at checkout (two shipping zones), so the
   cart states it instead of asking: "৳70 in Chittagong district, ৳150
   elsewhere", and the total reads "৳X + delivery".
============================================================ */
add_shortcode('dk_cart', 'dk_custom_cart');

// Cart total without delivery (delivery isn't known until the district is entered).
function dk_cart_total_before_delivery() {
    $c = WC()->cart;
    return max(0, (float) $c->get_total('edit') - (float) $c->get_shipping_total() - (float) $c->get_shipping_tax());
}

// "৳2,840" — same format as the shop and product pages.
function dk_tk($n) {
    return '৳' . number_format((float) $n, 0);
}

// The payment methods switched on (WooCommerce → Settings → Payments).
function dk_enabled_payment_titles() {
    $out = array();
    if (function_exists('WC') && WC()->payment_gateways()) {
        foreach (WC()->payment_gateways()->payment_gateways() as $g) {
            if ($g->enabled === 'yes') $out[] = wp_strip_all_tags($g->get_title());
        }
    }
    return $out;
}

function dk_custom_cart() {
    if (!function_exists('WC') || is_null(WC()->cart)) return '';
    $cart  = WC()->cart;
    $cart->calculate_totals();
    $items = $cart->get_cart();
    $count = $cart->get_cart_contents_count();
    $shop  = get_permalink(wc_get_page_id('shop'));
    ob_start();
    ?>
    <div class="dk-ca">
        <header class="dk-ca-head">
            <nav class="dk-ca-crumbs" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span><span>Cart</span></nav>
            <div class="dk-ca-titlerow">
                <h1 class="dk-ca-title">Your cart</h1>
                <?php if ($count) : ?><p class="dk-ca-count" id="dkCartCount"><?php echo esc_html($count === 1 ? '1 piece' : $count . ' pieces'); ?></p><?php endif; ?>
            </div>
        </header>

        <?php wc_print_notices(); /* promo code applied / errors */ ?>

        <?php if (empty($items)) : ?>
        <div class="dk-ca-empty">
            <p>Your cart is empty. New pieces arrive every week.</p>
            <a href="<?php echo esc_url($shop); ?>">Shop the collection</a>
        </div>

        <?php else : ?>
        <div class="dk-ca-main">
            <div>
                <ul class="dk-ca-items" id="dkCartItems">
                <?php foreach ($items as $key => $item) :
                    $product = $item['data'];
                    if (!$product || !$product->exists() || $item['quantity'] <= 0) continue;
                    $link   = $product->is_visible() ? $product->get_permalink($item) : '';
                    $parent = wc_get_product($product->is_type('variation') ? $product->get_parent_id() : $item['product_id']);
                    $name   = $parent ? $parent->get_name() : $product->get_name(); // never "Name - XXL"
                    $meta   = dk_line_meta(isset($item['variation']) ? $item['variation'] : array(),
                        isset($item['dk_body']) ? $item['dk_body'] : '', isset($item['dk_pant']) ? $item['dk_pant'] : '');
                ?>
                    <li class="dk-ca-item" data-key="<?php echo esc_attr($key); ?>">
                        <a class="dk-ca-thumb" href="<?php echo esc_url($link ?: '#'); ?>" tabindex="-1" aria-hidden="true"><?php echo $product->get_image('woocommerce_thumbnail'); ?></a>
                        <a class="dk-ca-name" href="<?php echo esc_url($link ?: '#'); ?>"><?php echo esc_html($name); ?></a>
                        <span class="dk-ca-meta"><?php echo esc_html(implode(' · ', $meta)); ?></span>
                        <span class="dk-ca-price" data-role="line"><?php echo esc_html(dk_tk($item['line_subtotal'])); ?></span>
                        <div class="dk-ca-controls">
                            <div class="dk-ca-qty">
                                <button type="button" class="dk-ca-minus" aria-label="One less">&minus;</button>
                                <input type="number" value="<?php echo esc_attr($item['quantity']); ?>" min="1" readonly aria-label="Quantity" />
                                <button type="button" class="dk-ca-plus" aria-label="One more">+</button>
                            </div>
                            <button type="button" class="dk-ca-remove">Remove</button>
                        </div>
                    </li>
                <?php endforeach; ?>
                </ul>
                <a class="dk-ca-continue" href="<?php echo esc_url($shop); ?>">Continue shopping</a>
            </div>

            <aside class="dk-ca-summary" aria-label="Order summary">
                <h2 class="dk-ca-h2">Order summary</h2>
                <div class="dk-ca-row"><span>Subtotal</span><b id="dkCartSubtotal"><?php echo esc_html(dk_tk($cart->get_subtotal())); ?></b></div>

                <?php foreach ($cart->get_coupons() as $code => $coupon) : ?>
                <div class="dk-ca-row dk-ca-applied"><span>Promo <?php echo esc_html(strtoupper($code)); ?> <a href="<?php echo esc_url(wp_nonce_url(add_query_arg('remove_coupon', rawurlencode($code), wc_get_cart_url()), 'woocommerce-cart')); ?>">Remove</a></span><b>−<?php echo esc_html(dk_tk($cart->get_coupon_discount_amount($code, $cart->display_cart_ex_tax))); ?></b></div>
                <?php endforeach; ?>

                <div class="dk-ca-row"><span>Delivery</span><b>Set at checkout</b></div>
                <p class="dk-ca-note"><?php echo esc_html(dk_delivery_text('cart')); ?></p>

                <button type="button" class="dk-ca-coupon-toggle" id="dkCouponToggle" aria-expanded="false" aria-controls="dkCouponForm">Have a promo code?</button>
                <form class="dk-ca-coupon-form" id="dkCouponForm" method="post" action="<?php echo esc_url(wc_get_cart_url()); ?>">
                    <input type="text" name="coupon_code" placeholder="Promo code" aria-label="Promo code" />
                    <button type="submit" name="apply_coupon" value="1">Apply</button>
                    <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
                </form>

                <div class="dk-ca-total"><span>Total</span><b><span id="dkCartTotal"><?php echo esc_html(dk_tk(dk_cart_total_before_delivery())); ?></span><small> + delivery</small></b></div>

                <a class="dk-ca-checkout" href="<?php echo esc_url(wc_get_checkout_url()); ?>">Checkout</a>

                <dl class="dk-ca-facts">
                    <?php if ($pay = dk_enabled_payment_titles()) : ?><dt>Payment</dt><dd><?php echo esc_html(implode(' or ', $pay)); ?></dd><?php endif; ?>
                    <dt>Exchange</dt><dd><?php echo esc_html(dk_exchange()); ?><?php
                        $ret = get_page_by_path('return-exchange-policy');
                        if ($ret && $ret->post_status === 'publish') echo ' · <a href="' . esc_url(get_permalink($ret)) . '">Exchange policy</a>'; ?></dd>
                </dl>
            </aside>
        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/* ============================================================
   CART AJAX — qty / remove without a reload (slider.js "CART PAGE")
============================================================ */
add_action('wp_ajax_dk_update_cart', 'dk_update_cart_ajax');
add_action('wp_ajax_nopriv_dk_update_cart', 'dk_update_cart_ajax');
function dk_update_cart_ajax() {
    check_ajax_referer('dk_cart_nonce', 'nonce');
    $key = isset($_POST['key']) ? sanitize_text_field(wp_unslash($_POST['key'])) : '';
    $qty = isset($_POST['qty']) ? intval($_POST['qty']) : 1;
    if (!$key || !WC()->cart->get_cart_item($key)) wp_send_json_error();

    if ($qty <= 0) {
        WC()->cart->remove_cart_item($key);
    } else {
        WC()->cart->set_quantity($key, $qty, true);
    }
    WC()->cart->calculate_totals();

    $item  = WC()->cart->get_cart_item($key);
    $count = WC()->cart->get_cart_contents_count();
    wp_send_json_success(array(
        'count'      => $count,
        'count_text' => $count === 1 ? '1 piece' : $count . ' pieces',
        'subtotal'   => dk_tk(WC()->cart->get_subtotal()),
        'total'      => dk_tk(dk_cart_total_before_delivery()),
        'line'       => $item ? dk_tk($item['line_subtotal']) : '',
        'removed'    => !$item,
        'cart_empty' => WC()->cart->is_empty(),
    ));
}

/* Pass ajax url + nonce to JS */
add_action('wp_enqueue_scripts', function() {
    wp_localize_script('dk-main', 'dkCart', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('dk_cart_nonce'),
    ));
}, 20);


/* ============================================================
   SHOP PAGES (Day 4): helpers for archive-product.php and the
   homepage's New arrivals. Styles in assets/shop.css.
============================================================ */

// True on the shop, product categories/tags and product search (all use archive-product.php).
function dk_is_shop_page() {
    return is_shop() || is_product_taxonomy() || (is_search() && get_query_var('post_type') === 'product');
}

// 12 products a page (4 rows of 3 on tablets, 3 rows of 4 on desktop).
add_filter('loop_shop_per_page', function() {
    return 12;
}, 30);

// "32–54" (Body size, Day 9) or "S–XXL": first and last size, in the order set in
// Products → Attributes (get_variation_attributes() ignores that order).
function dk_size_range($product) {
    if (!$product) return '';
    $picks = dk_pick_terms($product->get_id());
    if (!empty($picks['body'])) {
        $first = reset($picks['body'])->name;
        $last  = end($picks['body'])->name;
        return ($first === $last) ? $first : $first . '–' . $last;
    }
    if (!$product->is_type('variable')) return '';
    $attributes = $product->get_variation_attributes();
    if (empty($attributes['pa_size'])) return '';
    $ordered = wc_get_product_terms($product->get_id(), 'pa_size', array('fields' => 'slugs'));
    $sizes   = array_values(array_intersect($ordered, $attributes['pa_size']));
    if (!$sizes) return '';
    $first = strtoupper($sizes[0]);
    $last  = strtoupper(end($sizes));
    return ($first === $last) ? $first : $first . '–' . $last;
}

// A link on the shop pages: $base plus the given query args.
function dk_sp_url($base, $args) {
    return add_query_arg(array_map('rawurlencode', array_filter($args, 'strlen')), $base);
}

// Published products in a category, its subcategories included (term->count only has direct ones).
function dk_sp_cat_count($term_id) {
    static $cache = array();
    if (!isset($cache[$term_id])) {
        $q = new WP_Query(array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'tax_query'      => array(array('taxonomy' => 'product_cat', 'terms' => $term_id, 'include_children' => true)),
        ));
        $cache[$term_id] = (int) $q->found_posts;
    }
    return $cache[$term_id];
}

// The three price tags under "দাম কতো?": label, count (in the current category and size,
// whatever the price filter), link (toggles the band) and whether it is on. Empty bands hide.
function dk_sp_price_bands($term, $keep) {
    global $wpdb;
    $bands = array(
        array('label' => 'Under ৳1,000',  'min' => '',     'max' => '999'),
        array('label' => '৳1,000–2,000',  'min' => '1000', 'max' => '2000'),
        array('label' => 'Over ৳2,000',   'min' => '2001', 'max' => ''),
    );

    $tax = array();
    if ($term) {
        $tax[] = array('taxonomy' => $term->taxonomy, 'terms' => $term->term_id, 'include_children' => true);
    }
    if (!empty($keep['filter_pa_size'])) {
        $tax[] = array('taxonomy' => 'pa_size', 'field' => 'slug', 'terms' => $keep['filter_pa_size']);
    }
    $ids = get_posts(array(
        'post_type'   => 'product',
        'post_status' => 'publish',
        'numberposts' => -1,
        'fields'      => 'ids',
        'tax_query'   => $tax,
        's'           => isset($keep['s']) ? $keep['s'] : '',
    ));
    $rows = array();
    if ($ids) {
        $in   = implode(',', array_map('intval', $ids));
        $rows = $wpdb->get_results("SELECT min_price, max_price FROM {$wpdb->prefix}wc_product_meta_lookup WHERE product_id IN ($in)");
    }

    $base = $term ? get_term_link($term) : get_permalink(wc_get_page_id('shop'));
    $out  = array();
    foreach ($bands as $b) {
        $lo = $b['min'] === '' ? 0 : (float) $b['min'];
        $hi = $b['max'] === '' ? PHP_INT_MAX : (float) $b['max'];
        $n  = 0;
        foreach ($rows as $r) {
            if ((float) $r->max_price >= $lo && (float) $r->min_price <= $hi) $n++;
        }
        $on = (isset($keep['min_price']) ? $keep['min_price'] : '') === $b['min']
           && (isset($keep['max_price']) ? $keep['max_price'] : '') === $b['max']
           && (isset($keep['min_price']) || isset($keep['max_price']));
        if (!$n && !$on) continue;

        $args = $keep;
        unset($args['min_price'], $args['max_price']);
        if (!$on) {
            if ($b['min'] !== '') $args['min_price'] = $b['min'];
            if ($b['max'] !== '') $args['max_price'] = $b['max'];
        }
        $out[] = array('label' => $b['label'], 'count' => $n, 'on' => $on, 'url' => dk_sp_url($base, $args));
    }
    return $out;
}

// One product card on the shop pages. Returns escaped HTML.
// $remove: the wishlist page's card, with ✕ instead of the heart (Day 11).
function dk_sp_card($product, $remove = false) {
    $name = $product->get_name();
    $tk   = function ($n) { return '৳' . number_format((float) $n, 0); };

    if ($product->is_type('variable')) {
        $reg = (float) $product->get_variation_regular_price('min');
        $now = (float) $product->get_variation_price('min');
        $max = (float) $product->get_variation_price('max');
    } else {
        $reg = (float) $product->get_regular_price();
        $now = (float) $product->get_price();
        $max = $now;
    }
    $on_sale = $product->is_on_sale() && $reg > $now;
    $created = $product->get_date_created();
    $is_new  = $created && (time() - $created->getTimestamp()) < 30 * DAY_IN_SECONDS;
    $is_out  = !$product->is_in_stock();

    // The most specific category (a subcategory if it has one).
    $cat  = '';
    $cats = get_the_terms($product->get_id(), 'product_cat');
    if ($cats && !is_wp_error($cats)) {
        foreach ($cats as $c) {
            if ((int) $c->term_id === (int) get_option('default_product_cat')) continue;
            if (!$cat || $c->parent) $cat = html_entity_decode($c->name, ENT_QUOTES, 'UTF-8');
        }
    }
    $meta = implode(' · ', array_filter(array($cat, dk_size_range($product))));

    $img = $product->get_image_id()
        ? wp_get_attachment_image($product->get_image_id(), 'woocommerce_single', false, array(
            'alt'     => $name,
            'loading' => 'lazy',
            'sizes'   => '(max-width: 760px) 50vw, (max-width: 1100px) 33vw, 25vw',
        ))
        : '';

    if ($is_out) {
        $badge = '<span class="dk-sp-out">Sold out</span>';
    } elseif ($on_sale) {
        $badge = '<span class="dk-sp-badge is-off">' . esc_html($tk($reg - $now)) . ' off</span>';
    } elseif ($is_new) {
        $badge = '<span class="dk-sp-badge">New</span>';
    } else {
        $badge = '';
    }

    $price = ($max > $now ? '<span class="dk-sp-from">From</span>' : '')
        . '<span class="dk-sp-now">' . esc_html($tk($now)) . '</span>'
        . ($on_sale ? '<span class="dk-sp-was">' . esc_html($tk($reg)) . '</span>' : '');

    return '<li>' . dk_wl_button($product, $remove)
        . '<a class="dk-sp-card' . ($is_out ? ' is-out' : '') . '" href="' . esc_url($product->get_permalink()) . '">'
        . '<span class="dk-sp-img">' . $img . $badge . '</span>'
        . '<span class="dk-sp-name">' . esc_html($name) . '</span>'
        . '<span class="dk-sp-pricerow">' . $price . '</span>'
        . ($meta ? '<span class="dk-sp-meta">' . esc_html($meta) . '</span>' : '')
        . '</a></li>';
}


/* ============================================================
   PRODUCT OPTIONS (Day 9)
   Price options are variations: Set (Full set / Single top), Length (Short / Long),
   Sleeve inner. Body size (pa_body, 32–54) and Pant size (pa_pant, S–XL) are plain
   attributes, NOT used for variations: one row of prices per product instead of 60.
   The shopper picks them on the product page (single-product.php); they ride with the
   cart item (dk_body / dk_pant) and are saved on the order line as "Body size" and
   "Pant size" (shown in wp-admin, emails, thank-you). A variation's "Comes with a pant"
   box decides whether the pant row shows. Size guide numbers: Product data → Size guide;
   each pant size's waist: Products → Attributes → Pant size → the term's description.
   Products themselves: scripts/day09-products.php.
============================================================ */

// The product's body and pant sizes, in the order set in Products → Attributes.
function dk_pick_terms($product_id) {
    $out = array();
    foreach (array('body' => 'pa_body', 'pant' => 'pa_pant') as $pick => $tax) {
        if (!taxonomy_exists($tax)) continue;
        $terms = wc_get_product_terms($product_id, $tax, array('fields' => 'all'));
        if ($terms && !is_wp_error($terms)) $out[$pick] = array_values($terms);
    }
    return $out;
}

// Does this pick of the product come with a pant? A simple product with pant sizes always does.
function dk_needs_pant($variation_id) {
    return $variation_id ? get_post_meta($variation_id, '_dk_has_pant', true) === 'yes' : true;
}

// The picked term's name, or '' when the posted value isn't one of the product's sizes.
function dk_posted_pick($pick, $terms) {
    $val = isset($_REQUEST['dk_' . $pick]) ? sanitize_title(wp_unslash($_REQUEST['dk_' . $pick])) : '';
    foreach ($terms as $t) {
        if ($val !== '' && $t->slug === $val) return $t->name;
    }
    return '';
}

// "Full set", "With sleeve inner", "Size L", then "Body 38", "Pant M": the cart, checkout
// and thank-you lines.
function dk_line_meta($variation, $body = '', $pant = '') {
    $out = array();
    foreach ((array) $variation as $attr_key => $val) {
        if ($val === '' || $val === null) continue;
        $tax  = str_replace('attribute_', '', $attr_key);
        $name = $val;
        if (taxonomy_exists($tax)) {
            $t = get_term_by('slug', $val, $tax);
            if ($t && !is_wp_error($t)) $name = $t->name;
        }
        if ($tax === 'pa_option' && $val === 'standard') continue; // "One price" (Day 12): nothing to say
        $out[] = ($tax === 'pa_size') ? 'Size ' . strtoupper($name) : $name;
    }
    if ($body !== '') $out[] = 'Body ' . $body;
    if ($pant !== '') $out[] = 'Pant ' . $pant;
    return $out;
}

// No adding to the cart without the sizes (the page's button already waits for them).
add_filter('woocommerce_add_to_cart_validation', function ($passed, $product_id, $qty, $variation_id = 0, $variations = array(), $item_data = array()) {
    if (!$passed) return $passed;
    foreach (dk_pick_terms($product_id) as $pick => $terms) {
        if ($pick === 'pant' && !dk_needs_pant($variation_id)) continue;
        if (!empty($item_data['dk_' . $pick])) continue; // "Order again" brings the sizes along
        if (dk_posted_pick($pick, $terms) === '') {
            wc_add_notice($pick === 'body' ? 'Pick your body size.' : 'Pick your pant size.', 'error');
            return false;
        }
    }
    return $passed;
}, 10, 6);

// "Order again" (My account, delivered orders): the same body and pant sizes.
add_filter('woocommerce_order_again_cart_item_data', function ($data, $item) {
    if ($v = $item->get_meta('Body size')) $data['dk_body'] = $v;
    if ($v = $item->get_meta('Pant size')) $data['dk_pant'] = $v;
    return $data;
}, 10, 2);

// The picks ride with the cart item (a different size is a different line).
add_filter('woocommerce_add_cart_item_data', function ($data, $product_id, $variation_id) {
    foreach (dk_pick_terms($product_id) as $pick => $terms) {
        if ($pick === 'pant' && !dk_needs_pant($variation_id)) continue;
        $name = dk_posted_pick($pick, $terms);
        if ($name !== '') $data['dk_' . $pick] = $name;
    }
    return $data;
}, 10, 3);

// WooCommerce's own lists (mini cart, anything not rewritten by the theme).
add_filter('woocommerce_get_item_data', function ($data, $item) {
    if (!empty($item['dk_body'])) $data[] = array('key' => 'Body size', 'value' => $item['dk_body']);
    if (!empty($item['dk_pant'])) $data[] = array('key' => 'Pant size', 'value' => $item['dk_pant']);
    return $data;
}, 10, 2);

// On the order line: wp-admin, the emails and the thank-you page read these.
add_action('woocommerce_checkout_create_order_line_item', function ($item, $key, $values) {
    if (!empty($values['dk_body'])) $item->add_meta_data('Body size', $values['dk_body'], true);
    if (!empty($values['dk_pant'])) $item->add_meta_data('Pant size', $values['dk_pant'], true);
}, 10, 3);

// slider.js shows the pant row only for variations that come with a pant.
add_filter('woocommerce_available_variation', function ($data, $product, $variation) {
    $data['dk_pant'] = $variation->get_meta('_dk_has_pant') === 'yes';
    return $data;
}, 10, 3);

// wp-admin → Variations: a "Comes with a pant" box next to Enabled / Virtual.
add_action('woocommerce_variation_options', function ($loop, $variation_data, $variation) {
    $on = get_post_meta($variation->ID, '_dk_has_pant', true) === 'yes';
    printf(
        '<label class="tips" data-tip="%s">Comes with a pant <input type="checkbox" class="checkbox" name="dk_has_pant[%d]"%s /></label>',
        esc_attr('Shows the Pant size row on the product page'),
        (int) $loop,
        checked($on, true, false)
    );
}, 10, 3);
add_action('woocommerce_save_product_variation', function ($variation_id, $i) {
    update_post_meta($variation_id, '_dk_has_pant', isset($_POST['dk_has_pant'][$i]) ? 'yes' : 'no'); // phpcs:ignore
}, 10, 2);

// wp-admin → Product data → "Size guide" tab (the General tab is hidden on variable products).
add_filter('woocommerce_product_data_tabs', function ($tabs) {
    $tabs['dk_size_guide'] = array('label' => 'Size guide', 'target' => 'dk_size_guide_data', 'class' => array(), 'priority' => 65);
    return $tabs;
});
add_action('woocommerce_product_data_panels', function () {
    echo '<div id="dk_size_guide_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
    woocommerce_wp_text_input(array('id' => '_dk_sg_sleeve', 'label' => 'Sleeve (inches)', 'placeholder' => '21'));
    woocommerce_wp_text_input(array('id' => '_dk_sg_length', 'label' => 'Top length (inches)', 'placeholder' => '38, or Short 30 · Long 34'));
    woocommerce_wp_text_input(array('id' => '_dk_sg_pant_length', 'label' => 'Pant length (inches)', 'placeholder' => '39'));
    echo '<p class="form-field"><span class="description">Chest comes from the Body sizes in the Attributes tab. Each pant size&#8217;s waist: Products &rarr; Attributes &rarr; Pant size. Empty fields show a dash.</span></p>';
    echo '</div></div>';
});
add_action('woocommerce_admin_process_product_object', function ($product) {
    foreach (array('_dk_sg_sleeve', '_dk_sg_length', '_dk_sg_pant_length') as $k) {
        if (isset($_POST[$k])) $product->update_meta_data($k, sanitize_text_field(wp_unslash($_POST[$k]))); // phpcs:ignore
    }
});


/* ============================================================
   ACCOUNTS + ORDER TRACKING (Day 10)
   My account page: page-my-account.php wraps [woocommerce_my_account] in .dk-ac
   (assets/account.css); its parts are theme overrides in woocommerce/myaccount/
   (form-login, my-account, navigation, dashboard, orders, view-order, my-address).
   Sign up: name, phone, email, password; past guest orders with that email join the
   account. Guest checkout stays, with a "Create an account" tick.
   Order status "On the way" (wc-shipped) between Processing and Completed, with its
   email (WooCommerce → Settings → Emails → Order on the way). The stitched road
   (Order placed → On the way → Delivered) is dk_order_road(). Track your order:
   page-track-order.php (order number + phone, no login). Settings and the Track page:
   scripts/day10-accounts.php.
============================================================ */

// Styles: My account and Track your order.
add_action('wp_enqueue_scripts', function () {
    if (!is_account_page() && !is_page('track-order')) return;
    wp_enqueue_style(
        'dk-account',
        get_stylesheet_directory_uri() . '/assets/account.css',
        array('dk-site'),
        filemtime(get_stylesheet_directory() . '/assets/account.css')
    );
});

// The Track your order page, or '' when it doesn't exist. With an order: its number filled in.
function dk_track_url($order = null) {
    $p = get_page_by_path('track-order');
    if (!$p || $p->post_status !== 'publish') return '';
    $url = get_permalink($p);
    return $order ? add_query_arg('order', $order->get_order_number(), $url) : $url;
}

// ── Menu: Overview · Orders · Address · Details · Log out (no Downloads, nothing to download).
add_filter('woocommerce_account_menu_items', function ($items) {
    $out = array();
    $names = array(
        'dashboard'       => 'Overview',
        'orders'          => 'Orders',
        'wishlist'        => 'Wishlist',
        'edit-address'    => 'Address',
        'edit-account'    => 'Details',
        'customer-logout' => 'Log out',
    );
    if (dk_wishlist_url()) $items['wishlist'] = 'Wishlist'; // a page of its own (Day 11), not an endpoint
    foreach ($names as $key => $label) {
        if (isset($items[$key])) $out[$key] = $label;
    }
    // Anything a plugin adds (e.g. a wishlist) goes before Log out.
    foreach ($items as $key => $label) {
        if (!isset($out[$key]) && $key !== 'downloads' && $key !== 'payment-methods') {
            $logout = isset($out['customer-logout']) ? $out['customer-logout'] : null;
            unset($out['customer-logout']);
            $out[$key] = $label;
            if ($logout) $out['customer-logout'] = $logout;
        }
    }
    return $out;
}, 20);

// Log out without the "Are you sure?" page.
add_action('template_redirect', function () {
    if (is_account_page() && isset($GLOBALS['wp']->query_vars['customer-logout'])) {
        wp_safe_redirect(str_replace('&amp;', '&', wp_logout_url(wc_get_page_permalink('myaccount'))));
        exit;
    }
});

add_filter('woocommerce_my_account_edit_address_title', function () { return 'Delivery address'; });

// ── Sign up: full name and phone besides email and password (form-login.php).
// Only the My account form: checkout makes accounts from its own fields.
add_action('woocommerce_register_post', function ($username, $email, $errors) {
    if (!isset($_POST['register'])) return; // phpcs:ignore WordPress.Security.NonceVerification
    $name  = isset($_POST['dk_name']) ? trim(sanitize_text_field(wp_unslash($_POST['dk_name']))) : ''; // phpcs:ignore
    $phone = isset($_POST['dk_phone']) ? dk_bd_phone(wp_unslash($_POST['dk_phone'])) : ''; // phpcs:ignore
    $pass  = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : ''; // phpcs:ignore
    if ($name === '') $errors->add('dk_name', 'Enter your full name.');
    if (!preg_match('/^01[3-9]\d{8}$/', $phone)) $errors->add('dk_phone', 'Enter a Bangladeshi mobile number, like 01712345678.');
    if (strlen($pass) < 8) $errors->add('dk_password', 'Use a password of at least 8 characters.');
}, 10, 3);

add_action('woocommerce_created_customer', function ($customer_id) {
    // phpcs:disable WordPress.Security.NonceVerification
    if (isset($_POST['register'], $_POST['dk_name'])) {
        $name     = trim(sanitize_text_field(wp_unslash($_POST['dk_name'])));
        $phone    = isset($_POST['dk_phone']) ? dk_bd_phone(wp_unslash($_POST['dk_phone'])) : '';
        $customer = new WC_Customer($customer_id);
        $customer->set_first_name($name);
        $customer->set_display_name($name);
        $customer->set_billing_first_name($name);
        $customer->set_billing_phone($phone);
        $customer->set_billing_email($customer->get_email());
        $customer->set_billing_country('BD');
        $customer->save();
    }
    // phpcs:enable
    // Orders placed as a guest with the same email now show in the account.
    if (function_exists('wc_update_new_customer_past_orders')) {
        wc_update_new_customer_past_orders($customer_id);
    }
});

// Passwords: at least 8 characters (checked above); WooCommerce's meter only blocks very weak ones.
add_filter('woocommerce_min_password_strength', function () { return 1; });

// Words on the account pages and the checkout's account box.
add_filter('gettext', function ($t, $text, $domain) {
    if ($domain !== 'woocommerce') return $t;
    switch ($text) {
        case 'Create an account?':                     return 'Create an account: see your orders and check out faster next time';
        case 'Create account password':                return 'Choose a password';
        case 'Lost your password? Please enter your username or email address. You will receive a link to create a new password via email.':
            return 'Enter the email you signed up with. We’ll send you a link to choose a new password.';
        case 'Username or email':                      return 'Email';
        case 'Reset password':                         return 'Send the link';
        case 'Display name':                           return 'Your name';
        case 'Password change (leave blank to leave unchanged)': return 'Change password';
        case 'Current password (leave blank to leave unchanged)': return 'Current password';
        case 'New password (leave blank to leave unchanged)':     return 'New password';
        case 'Confirm new password':                   return 'New password again';
        // "Completed" means delivered here: WooCommerce's completed-order email, in those words.
        case 'Your order from {site_title} is on its way!': return 'Your order #{order_number} has been delivered';
        case 'Good things are heading your way!':      return 'Delivered. Thank you!';
        case 'We have finished processing your order.': return 'Your order has been delivered. We hope you love it.';
    }
    return $t;
}, 10, 3);

// My account → Details: one "Full name" (account.css hides last and display name), saved as both.
add_filter('woocommerce_save_account_details_required_fields', function ($fields) {
    unset($fields['account_last_name'], $fields['account_display_name']);
    return $fields;
});
add_action('woocommerce_save_account_details', function ($user_id) {
    $name = isset($_POST['account_first_name']) ? trim(sanitize_text_field(wp_unslash($_POST['account_first_name']))) : ''; // phpcs:ignore
    if ($name !== '') {
        wp_update_user(array('ID' => $user_id, 'display_name' => $name, 'last_name' => ''));
    }
});
add_filter('gettext', function ($t, $text, $domain) {
    if ($domain === 'woocommerce' && $text === 'First name' && function_exists('is_account_page') && is_account_page()) return 'Full name';
    return $t;
}, 10, 3);

// My account → Address: the checkout's fields only (Full name, Phone, District, Address).
// woocommerce_billing_fields: both the form and its check on saving read it. The email is the
// account's own (Details).
add_filter('woocommerce_billing_fields', function ($fields) {
    if (!function_exists('is_account_page') || !is_account_page()) return $fields;
    foreach (array('billing_last_name', 'billing_company', 'billing_address_2', 'billing_city', 'billing_postcode', 'billing_email') as $k) {
        unset($fields[$k]);
    }
    if (isset($fields['billing_first_name'])) $fields['billing_first_name']['label'] = 'Full name';
    if (isset($fields['billing_phone'])) {
        $fields['billing_phone']['required']    = true;
        $fields['billing_phone']['label']       = 'Phone';
        $fields['billing_phone']['placeholder'] = '01XXXXXXXXX';
    }
    return $fields;
}, 20);
add_action('woocommerce_after_save_address_validation', function ($user_id, $load_address, $address, $customer) {
    if ($load_address !== 'billing' || !$customer) return;
    $phone = dk_bd_phone($customer->get_billing_phone());
    if (!preg_match('/^01[3-9]\d{8}$/', $phone)) {
        wc_add_notice('Enter a Bangladeshi mobile number, like 01712345678.', 'error');
    } else {
        $customer->set_billing_phone($phone); // saved as 01XXXXXXXXX
    }
}, 10, 4);

// ── Order status "On the way": Processing → On the way → Completed (delivered).
add_filter('woocommerce_register_shop_order_post_statuses', function ($statuses) {
    $statuses['wc-shipped'] = array(
        'label'                     => 'On the way',
        'public'                    => false,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        /* translators: %s: number of orders */
        'label_count'               => _n_noop('On the way <span class="count">(%s)</span>', 'On the way <span class="count">(%s)</span>'),
    );
    return $statuses;
});
add_filter('wc_order_statuses', function ($statuses) {
    $out = array();
    foreach ($statuses as $key => $label) {
        $out[$key] = $label;
        if ($key === 'wc-processing') $out['wc-shipped'] = 'On the way';
    }
    return $out;
});
// Counted like Processing: in reports, and paid when the payment was taken.
add_filter('woocommerce_order_is_paid_statuses', function ($s) { $s[] = 'shipped'; return $s; });
add_filter('woocommerce_reports_order_statuses', function ($s) {
    if (is_array($s) && in_array('processing', $s, true)) $s[] = 'shipped';
    return $s;
});
// When it left: the road's date.
add_action('woocommerce_order_status_shipped', function ($order_id, $order) {
    if ($order && !$order->get_meta('_dk_shipped_at')) {
        $order->update_meta_data('_dk_shipped_at', time());
        $order->save_meta_data();
    }
}, 10, 2);

// Orders list in wp-admin: "Change status to On the way" (bulk), a button per row, a colour.
foreach (array('bulk_actions-edit-shop_order', 'bulk_actions-woocommerce_page_wc-orders') as $dk_hook) {
    add_filter($dk_hook, function ($actions) {
        $out = array();
        foreach ($actions as $key => $label) {
            $out[$key] = $label;
            if ($key === 'mark_processing') $out['mark_shipped'] = 'Change status to On the way';
        }
        if (!isset($out['mark_shipped'])) $out['mark_shipped'] = 'Change status to On the way';
        return $out;
    }, 20);
}
add_filter('woocommerce_admin_order_actions', function ($actions, $order) {
    $mark = function ($status) use ($order) {
        return wp_nonce_url(admin_url('admin-ajax.php?action=woocommerce_mark_order_status&status=' . $status . '&order_id=' . $order->get_id()), 'woocommerce-mark-order-status');
    };
    if ($order->has_status(array('pending', 'on-hold', 'processing'))) {
        $actions = array('shipped' => array('url' => $mark('shipped'), 'name' => 'On the way', 'action' => 'shipped')) + $actions;
    }
    if ($order->has_status('shipped')) {
        $actions['complete'] = array('url' => $mark('completed'), 'name' => 'Delivered (complete)', 'action' => 'complete');
    }
    return $actions;
}, 10, 2);
add_action('admin_head', function () {
    echo '<style>.order-status.status-shipped{background:#f3e3c3;color:#7a4b06}'
        . '.wc-action-button-shipped::after{font-family:dashicons!important;content:"\f319"!important}</style>';
});

// The "On the way" email to the customer (WooCommerce → Settings → Emails).
add_filter('woocommerce_email_actions', function ($actions) {
    $actions[] = 'woocommerce_order_status_shipped';
    return $actions;
});
add_filter('woocommerce_email_classes', function ($emails) {
    if (!class_exists('DK_Email_On_The_Way')) {
        class DK_Email_On_The_Way extends WC_Email {
            public function __construct() {
                $this->id             = 'dk_on_the_way';
                $this->customer_email = true;
                $this->title          = 'Order on the way';
                $this->description    = 'Sent to the customer when an order is set to "On the way".';
                $this->template_html  = 'emails/customer-on-the-way.php';
                $this->template_plain = 'emails/plain/customer-on-the-way.php';
                $this->template_base  = get_stylesheet_directory() . '/woocommerce/';
                $this->placeholders   = array('{order_date}' => '', '{order_number}' => '');
                add_action('woocommerce_order_status_shipped_notification', array($this, 'trigger'), 10, 2);
                parent::__construct();
            }
            public function get_default_subject() { return 'Your order #{order_number} is on the way'; }
            public function get_default_heading() { return 'Your order is on the way'; }
            public function get_default_additional_content() { return ''; }
            public function trigger($order_id, $order = false) {
                $this->setup_locale();
                if ($order_id && !is_a($order, 'WC_Order')) $order = wc_get_order($order_id);
                if (is_a($order, 'WC_Order')) {
                    $this->object                         = $order;
                    $this->recipient                      = $order->get_billing_email();
                    $this->placeholders['{order_date}']   = wc_format_datetime($order->get_date_created());
                    $this->placeholders['{order_number}'] = $order->get_order_number();
                }
                if ($this->is_enabled() && $this->get_recipient()) {
                    $this->send($this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments());
                }
                $this->restore_locale();
            }
            private function args($plain) {
                return array(
                    'order'              => $this->object,
                    'email_heading'      => $this->get_heading(),
                    'additional_content' => $this->get_additional_content(),
                    'sent_to_admin'      => false,
                    'plain_text'         => $plain,
                    'email'              => $this,
                );
            }
            public function get_content_html() { return wc_get_template_html($this->template_html, $this->args(false), '', $this->template_base); }
            public function get_content_plain() { return wc_get_template_html($this->template_plain, $this->args(true), '', $this->template_base); }
        }
    }
    $emails['DK_Email_On_The_Way'] = new DK_Email_On_The_Way();
    return $emails;
});

// ── The stitched road. Step 1 placed, 2 on the way, 3 delivered; 0 = cancelled, refunded or failed.
function dk_order_step($order) {
    switch ($order->get_status()) {
        case 'shipped':   return 2;
        case 'completed': return 3;
        case 'cancelled':
        case 'refunded':
        case 'failed':    return 0;
    }
    return 1;
}

// Where the order is, in words: [eyebrow, one line].
function dk_order_words($order) {
    $d = function ($dt, $f = 'j F') { return $dt ? wc_format_datetime($dt, $f) : ''; };
    switch (dk_order_step($order)) {
        case 0:
            $names = array('cancelled' => 'Cancelled', 'refunded' => 'Refunded', 'failed' => 'Payment failed');
            return array($names[$order->get_status()] ?? 'Cancelled', 'This order won’t be delivered. Questions? Message us with its number.');
        case 2:
            $at = $order->get_meta('_dk_shipped_at');
            return array('On the way', $at ? 'Handed to the courier on ' . wp_date('j F', (int) $at) . '.' : 'With the courier.');
        case 3:
            return array('Delivered', 'Delivered on ' . $d($order->get_date_completed() ?: $order->get_date_modified()) . '. Thank you!');
    }
    return array('Getting it ready', 'We’re packing your order. It goes to the courier next.');
}

function dk_order_road($order) {
    $step = dk_order_step($order);
    if (!$step) return '';
    $short = function ($dt) { return $dt ? wc_format_datetime($dt, 'j M') : ''; };
    $at    = $order->get_meta('_dk_shipped_at');
    $stops = array(
        array('Order placed', $step > 1 ? $short($order->get_date_created()) : 'We’re getting it ready'),
        array('On the way', $step === 2 ? ($at ? 'With the courier, ' . wp_date('j M', (int) $at) : 'With the courier') : ($step > 2 && $at ? wp_date('j M', (int) $at) : '')),
        array('Delivered', $step === 3 ? $short($order->get_date_completed() ?: $order->get_date_modified()) : ''),
    );
    $out = '<div class="dk-ac-road" data-step="' . $step . '" role="list" aria-label="Order progress">';
    foreach ($stops as $i => $s) {
        $n     = $i + 1;
        $class = $n < $step || $step === 3 ? 'done' : ($n === $step ? 'now' : '');
        $out  .= '<div class="dk-ac-stop ' . $class . '" role="listitem"' . ($n === $step ? ' aria-current="step"' : '') . '><b>' . esc_html($s[0]) . '</b>' . esc_html($s[1]) . '</div>';
    }
    return $out . '</div>';
}

// The order card: status, number tag, road, the pieces. Overview and Track your order.
function dk_order_card($order, $link = '') {
    list($eyebrow, $line) = dk_order_words($order);
    $items = array();
    $thumbs = '';
    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        $parent  = ($product && $product->is_type('variation')) ? wc_get_product($product->get_parent_id()) : $product;
        $meta    = dk_line_meta(($product && $product->is_type('variation')) ? $product->get_variation_attributes() : array(),
            (string) $item->get_meta('Body size'), (string) $item->get_meta('Pant size'));
        $items[] = ($parent ? $parent->get_name() : $item->get_name()) . ($meta ? ' · ' . implode(' · ', $meta) : '') . ($item->get_quantity() > 1 ? ' × ' . $item->get_quantity() : '');
        if (count($items) <= 3) $thumbs .= $product ? $product->get_image('thumbnail') : '';
    }
    ob_start(); ?>
    <div class="dk-ac-card dk-ac-ordercard">
        <div class="dk-ac-cardhead">
            <div>
                <div class="dk-ac-eyebrow<?php echo dk_order_step($order) ? '' : ' is-off'; ?>"><?php echo esc_html($eyebrow); ?></div>
                <p class="dk-ac-meta"><?php echo esc_html($line); ?></p>
            </div>
            <span class="dk-ac-tag"><small>Order</small><b>#<?php echo esc_html($order->get_order_number()); ?></b></span>
        </div>
        <?php echo dk_order_road($order); // escaped inside ?>
        <div class="dk-ac-items">
            <span class="dk-ac-thumbs"><?php echo $thumbs; // phpcs:ignore ?></span>
            <span class="dk-ac-lines"><?php echo implode('<br>', array_map('esc_html', $items)); ?></span>
            <?php if ($link) : ?><a class="dk-ac-link" href="<?php echo esc_url($link); ?>">View order</a><?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/* ============================================================
   WISHLIST + LIVE SEARCH (Day 11)
   Wishlist: a heart on every card (dk_sp_card, the home page's New arrivals) and on the
   product page. The list is the cookie dk_wl ("12.34.56", newest first, 60 at most), so
   it works without an account; logged in, it is also the user meta _dk_wishlist: kept in
   step on every change (admin-ajax dk_wl_save), merged on log in and sign up, cleared from
   the browser on log out. Page: /wishlist/ (page-wishlist.php, never cached), also in the
   My account menu. Header: a heart with the count (filled in by slider.js).
   Search: the box in the header opens #dkSearch (printed in the footer); results come from
   /wp-json/dk/v1/search?q= as you type; Enter or "See all" goes to the shop's own results
   page (?s=…&post_type=product). JS: slider.js, WISHLIST and SEARCH.
============================================================ */

function dk_heart_svg($size = 20) {
    return '<svg viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
}

// The heart (or, on the wishlist page, the ✕) for one product.
function dk_wl_button($product, $remove = false, $class = '') {
    if (!$product) return '';
    $id   = (int) $product->get_id();
    $name = $product->get_name();
    if ($remove) {
        return '<button type="button" class="dk-wl-btn is-remove" data-wl="' . $id . '" aria-label="' . esc_attr('Remove ' . $name . ' from your wishlist') . '" title="Remove">'
            . '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></button>';
    }
    return '<button type="button" class="dk-wl-btn' . ($class ? ' ' . esc_attr($class) : '') . '" data-wl="' . $id . '" aria-pressed="false" aria-label="' . esc_attr('Save ' . $name . ' to your wishlist') . '" title="Save to wishlist">'
        . dk_heart_svg($class && strpos($class, 'is-big') !== false ? 22 : 18)
        . (strpos($class, 'is-wide') !== false ? '<span>Save for later</span>' : '')
        . '</button>';
}

function dk_wishlist_url() {
    $p = get_page_by_path('wishlist');
    return ($p && $p->post_status === 'publish') ? get_permalink($p) : '';
}

// Header heart; the count is filled in by slider.js from the cookie (pages may be cached).
function dk_wishlist_icon() {
    $url = dk_wishlist_url();
    if (!$url) return '';
    return '<a href="' . esc_url($url) . '" class="dk-cart-icon dk-wl-icon" title="Wishlist" aria-label="Wishlist">'
        . dk_heart_svg(20) . '<span class="dk-cart-count dk-wl-count" hidden>0</span></a>';
}

// Header search: a box on desktop ($wide), an icon on phones. Opens #dkSearch.
function dk_search_button($wide = false) {
    $icon = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
    if ($wide) {
        return '<button type="button" class="dk-searchbtn" data-dk-search-open aria-haspopup="dialog">' . $icon . '<span>Search kurtis, sets…</span></button>';
    }
    return '<button type="button" class="dk-cart-icon dk-search-icon" data-dk-search-open aria-haspopup="dialog" aria-label="Search" title="Search">' . $icon . '</button>';
}

// ── The list
function dk_wl_clean($ids) {
    $out = array();
    foreach ((array) $ids as $id) {
        $id = absint($id);
        if ($id && !in_array($id, $out, true)) $out[] = $id;
    }
    return array_slice($out, 0, 60);
}

function dk_wl_from_cookie() {
    if (empty($_COOKIE['dk_wl'])) return array();
    return dk_wl_clean(explode('.', sanitize_text_field(wp_unslash($_COOKIE['dk_wl']))));
}

function dk_wl_get() {
    if (is_user_logged_in()) {
        return dk_wl_clean(get_user_meta(get_current_user_id(), '_dk_wishlist', true) ?: array());
    }
    return dk_wl_from_cookie();
}

function dk_wl_set_cookie($ids) {
    $value = implode('.', $ids);
    $_COOKIE['dk_wl'] = $value;
    if (headers_sent()) return;
    setcookie('dk_wl', $value, array(
        'expires'  => $value === '' ? time() - HOUR_IN_SECONDS : time() + YEAR_IN_SECONDS,
        'path'     => '/',
        'secure'   => is_ssl(),
        'httponly' => false, // slider.js reads and writes it
        'samesite' => 'Lax',
    ));
}

// Log in: this browser's hearts join the account's (the account's first).
add_action('wp_login', function ($login, $user) {
    $ids = dk_wl_clean(array_merge(dk_wl_from_cookie(), get_user_meta($user->ID, '_dk_wishlist', true) ?: array()));
    update_user_meta($user->ID, '_dk_wishlist', $ids);
    dk_wl_set_cookie($ids);
}, 10, 2);

// Sign up (My account or checkout): the hearts saved so far become the account's.
add_action('woocommerce_created_customer', function ($customer_id) {
    $ids = dk_wl_from_cookie();
    if ($ids) update_user_meta($customer_id, '_dk_wishlist', $ids);
});

// Logged in: the browser follows the account (another phone may have changed it).
add_action('template_redirect', function () {
    if (!is_user_logged_in()) return;
    $ids = dk_wl_get();
    if (implode('.', $ids) !== implode('.', dk_wl_from_cookie())) dk_wl_set_cookie($ids);
});

// Log out: the hearts stay with the account, not on this browser.
add_action('wp_logout', function () { dk_wl_set_cookie(array()); });

// slider.js: save a change to the account.
add_action('wp_ajax_dk_wl_save', function () {
    check_ajax_referer('dk_wl', 'nonce');
    $ids = dk_wl_clean(explode('.', sanitize_text_field(wp_unslash($_POST['ids'] ?? ''))));
    update_user_meta(get_current_user_id(), '_dk_wishlist', $ids);
    dk_wl_set_cookie($ids);
    wp_send_json_success(array('count' => count($ids)));
});

// My account menu → Wishlist: the page, not an account endpoint.
add_filter('woocommerce_get_endpoint_url', function ($url, $endpoint) {
    return ($endpoint === 'wishlist' && ($w = dk_wishlist_url())) ? $w : $url;
}, 10, 2);

// The wishlist page differs per visitor: never cached (LiteSpeed, and any other page cache).
add_action('template_redirect', function () {
    if (!is_page('wishlist')) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    do_action('litespeed_control_set_nocache', 'Daam Koto wishlist: per visitor');
    nocache_headers();
}, 1);

// ── Search
// The most specific category name and "From ৳1,050": shared by the search results.
function dk_product_cat_name($product) {
    $cat  = '';
    $cats = get_the_terms($product->get_id(), 'product_cat');
    if ($cats && !is_wp_error($cats)) {
        foreach ($cats as $c) {
            if ((int) $c->term_id === (int) get_option('default_product_cat')) continue;
            if (!$cat || $c->parent) $cat = html_entity_decode($c->name, ENT_QUOTES, 'UTF-8');
        }
    }
    return $cat;
}

function dk_price_text($product) {
    if ($product->is_type('variable')) {
        $now = (float) $product->get_variation_price('min');
        $max = (float) $product->get_variation_price('max');
    } else {
        $now = $max = (float) $product->get_price();
    }
    return ($max > $now ? 'From ' : '') . '৳' . number_format($now, 0);
}

function dk_search_item($product) {
    $img = $product->get_image_id() ? wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail') : wc_placeholder_img_src('woocommerce_thumbnail');
    return array(
        'id'    => $product->get_id(),
        'name'  => html_entity_decode($product->get_name(), ENT_QUOTES, 'UTF-8'),
        'url'   => $product->get_permalink(),
        'img'   => $img ?: '',
        'cat'   => dk_product_cat_name($product),
        'price' => dk_price_text($product),
        'out'   => !$product->is_in_stock(),
    );
}

add_action('rest_api_init', function () {
    register_rest_route('dk/v1', '/search', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'args'                => array('q' => array('type' => 'string', 'required' => true)),
        'callback'            => function (WP_REST_Request $r) {
            $q   = mb_substr(trim(sanitize_text_field((string) $r->get_param('q'))), 0, 60);
            $out = array('q' => $q, 'total' => 0, 'products' => array(), 'cats' => array(), 'all' => '');
            if (mb_strlen($q) < 2) return $out;

            $query = new WP_Query(array(
                'post_type'      => 'product',
                'post_status'    => 'publish',
                's'              => $q,
                'posts_per_page' => 6,
                'fields'         => 'ids',
                'tax_query'      => array(array( // phpcs:ignore WordPress.DB.SlowDBQuery
                    'taxonomy' => 'product_visibility',
                    'field'    => 'name',
                    'terms'    => array('exclude-from-search'),
                    'operator' => 'NOT IN',
                )),
            ));
            foreach ($query->posts as $id) {
                if ($p = wc_get_product($id)) $out['products'][] = dk_search_item($p);
            }
            $out['total'] = (int) $query->found_posts;
            $out['all']   = add_query_arg(array('s' => $q, 'post_type' => 'product'), home_url('/'));

            $terms = get_terms(array(
                'taxonomy'   => 'product_cat',
                'name__like' => $q,
                'hide_empty' => true,
                'number'     => 4,
                'exclude'    => array((int) get_option('default_product_cat')),
            ));
            if (!is_wp_error($terms)) {
                foreach ($terms as $t) {
                    $out['cats'][] = array('name' => html_entity_decode($t->name, ENT_QUOTES, 'UTF-8'), 'url' => get_term_link($t), 'count' => (int) $t->count);
                }
            }
            return $out;
        },
    ));
});

// The search panel, once per page. With nothing typed: the categories, and the newest pieces.
add_action('wp_footer', function () {
    $cats = get_terms(array(
        'taxonomy'   => 'product_cat',
        'parent'     => 0,
        'hide_empty' => true,
        'exclude'    => array((int) get_option('default_product_cat')),
    ));
    $new = wc_get_products(array('limit' => 4, 'orderby' => 'date', 'order' => 'DESC', 'status' => 'publish', 'visibility' => 'catalog'));
    $shop = get_permalink(wc_get_page_id('shop'));
    ?>
    <div class="dk-so" id="dkSearch" hidden role="dialog" aria-modal="true" aria-label="Search the shop">
        <div class="dk-so-panel">
            <form class="dk-so-bar" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                <label class="screen-reader-text" for="dkSearchInput">Search</label>
                <input type="search" id="dkSearchInput" name="s" placeholder="Search kurtis, sets…" autocomplete="off" spellcheck="false" enterkeyhint="search" aria-controls="dkSearchList" aria-autocomplete="list" />
                <input type="hidden" name="post_type" value="product" />
                <button type="button" class="dk-so-close" data-dk-search-close aria-label="Close search">Esc</button>
            </form>
            <div class="dk-so-body">
                <div class="dk-so-side">
                    <p class="dk-so-h">Categories</p>
                    <div class="dk-so-cats" id="dkSearchCats">
                        <?php if (!is_wp_error($cats)) : foreach ($cats as $c) : ?>
                            <a href="<?php echo esc_url(get_term_link($c)); ?>"><b><?php echo esc_html(html_entity_decode($c->name, ENT_QUOTES, 'UTF-8')); ?></b> · <?php echo (int) $c->count; ?></a>
                        <?php endforeach; endif; ?>
                        <a href="<?php echo esc_url(add_query_arg('orderby', 'date', $shop)); ?>"><b>New arrivals</b></a>
                    </div>
                </div>
                <div class="dk-so-res">
                    <p class="dk-so-h" id="dkSearchCount" aria-live="polite">Just in</p>
                    <div class="dk-so-list" id="dkSearchList" role="listbox" aria-label="Results">
                        <?php foreach ($new as $p) : $i = dk_search_item($p); ?>
                            <a class="dk-so-item" role="option" href="<?php echo esc_url($i['url']); ?>">
                                <img src="<?php echo esc_url($i['img']); ?>" alt="" loading="lazy" width="48" height="62" />
                                <span class="dk-so-name"><?php echo esc_html($i['name']); ?><small><?php echo esc_html($i['cat']); ?></small></span>
                                <span class="dk-so-price"><?php echo esc_html($i['price']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <a class="dk-so-all" id="dkSearchAll" href="<?php echo esc_url($shop); ?>">See everything</a>
                </div>
            </div>
        </div>
    </div>
    <?php
}, 5);

/* ============================================================
   CART + CHECKOUT (Day 6)
   Classic checkout: the Checkout page holds [woocommerce_checkout];
   page-checkout.php wraps it in .dk-co (assets/checkout.css).
   Delivery: two shipping zones (scripts/day06-checkout-settings.php):
   Chittagong district (BD-10) ৳70, rest of Bangladesh ৳150. The district
   field decides it; WooCommerce recalculates when it changes.
============================================================ */

add_action('wp_enqueue_scripts', function() {
    if (is_cart()) {
        wp_enqueue_style('dk-cart', get_stylesheet_directory_uri() . '/assets/cart.css', array('dk-site'), filemtime(get_stylesheet_directory() . '/assets/cart.css'));
    }
    if (is_checkout()) { // the thank-you page too: page-checkout.php wraps both
        wp_enqueue_style('dk-checkout', get_stylesheet_directory_uri() . '/assets/checkout.css', array('dk-site'), filemtime(get_stylesheet_directory() . '/assets/checkout.css'));
    }
    if (is_page('about-us')) {
        wp_enqueue_style('dk-about', get_stylesheet_directory_uri() . '/assets/about.css', array('dk-site'), filemtime(get_stylesheet_directory() . '/assets/about.css'));
    }
    if (is_page(array_keys(dk_policy_pages()))) {
        wp_enqueue_style('dk-policy', get_stylesheet_directory_uri() . '/assets/policy.css', array('dk-site'), filemtime(get_stylesheet_directory() . '/assets/policy.css'));
    }
    if (is_page('contact-us')) {
        wp_enqueue_style('dk-contact', get_stylesheet_directory_uri() . '/assets/contact.css', array('dk-site'), filemtime(get_stylesheet_directory() . '/assets/contact.css'));
    }
    if (is_wc_endpoint_url('order-received')) {
        wp_enqueue_style('dk-thankyou', get_stylesheet_directory_uri() . '/assets/thankyou.css', array('dk-checkout'), filemtime(get_stylesheet_directory() . '/assets/thankyou.css'));
    }
});

// Fields: Full name, Phone, Email, District, Address (with the area); Note for delivery.
add_filter('woocommerce_checkout_fields', 'dk_checkout_fields', 20);
function dk_checkout_fields($fields) {
    $b = &$fields['billing'];
    unset($b['billing_last_name'], $b['billing_company'], $b['billing_address_2'], $b['billing_postcode'], $b['billing_city']);

    $b['billing_country']['priority'] = 1; // Bangladesh only: hidden by checkout.css

    $b['billing_first_name'] = array_merge($b['billing_first_name'], array(
        'label' => 'Full name', 'class' => array('form-row-wide'), 'priority' => 10, 'autocomplete' => 'name',
    ));
    $b['billing_phone'] = array_merge($b['billing_phone'], array(
        'label' => 'Phone', 'required' => true, 'class' => array('form-row-first'), 'priority' => 20,
        'placeholder' => '01XXXXXXXXX', 'description' => '',
    ));
    $b['billing_email'] = array_merge($b['billing_email'], array(
        'label' => 'Email', 'required' => true, 'class' => array('form-row-last'), 'priority' => 30,
        'description' => 'For the order confirmation',
    ));
    $b['billing_state'] = array_merge($b['billing_state'], array(
        'label' => 'District', 'class' => array('form-row-wide', 'address-field', 'update_totals_on_change'), 'priority' => 40,
    ));
    $b['billing_address_1'] = array_merge($b['billing_address_1'], array(
        'label' => 'Address', 'class' => array('form-row-wide', 'address-field'), 'priority' => 60,
        'placeholder' => 'House, road, area (e.g. Panchlaish)',
    ));

    if (isset($fields['order']['order_comments'])) {
        $fields['order']['order_comments']['label']       = 'Note for delivery';
        $fields['order']['order_comments']['placeholder'] = 'e.g. call before coming';
    }
    return $fields;
}

// WooCommerce's address script (address-i18n.js) re-sorts and relabels the address fields from
// its country defaults (address 50, city 70, state 80, phone 100, "Street address"), whatever the
// checkout filter says. So the order, labels and placeholders are set there too.
function dk_address_field_setup() {
    return array(
        // 'class' too: the script also resets each field's width from these.
        'first_name' => array('priority' => 10, 'label' => 'Full name', 'class' => array('form-row-wide')),
        'phone'      => array('priority' => 20, 'label' => 'Phone', 'placeholder' => '01XXXXXXXXX', 'class' => array('form-row-first')),
        'country'    => array('priority' => 35),
        'state'      => array('priority' => 40, 'label' => 'District', 'class' => array('form-row-wide', 'address-field', 'update_totals_on_change')),
        'address_1'  => array('priority' => 60, 'label' => 'Address', 'placeholder' => 'House, road, area (e.g. Panchlaish)', 'class' => array('form-row-wide', 'address-field')),
        // No separate area field: the area goes in Address (one field fewer; the courier still gets it).
        'city'       => array('required' => false, 'hidden' => true),
    );
}
add_filter('woocommerce_default_address_fields', function($fields) {
    foreach (dk_address_field_setup() as $key => $set) {
        if (isset($fields[$key])) $fields[$key] = array_merge($fields[$key], $set);
    }
    return $fields;
}, 20);
add_filter('woocommerce_get_country_locale', function($locale) {
    $bd = isset($locale['BD']) ? $locale['BD'] : array();
    foreach (dk_address_field_setup() as $key => $set) {
        $bd[$key] = array_merge(isset($bd[$key]) ? $bd[$key] : array(), $set);
    }
    $bd['state']['required']    = true;
    $bd['postcode']['required'] = false;
    $bd['postcode']['hidden']   = true;
    $locale['BD'] = $bd;
    return $locale;
}, 20);

// WooCommerce's taka symbol is "&#2547;&nbsp;": the space is part of the symbol. "৳850", like the shop.
add_filter('woocommerce_currency_symbol', function($symbol, $currency) {
    return $currency === 'BDT' ? '&#2547;' : $symbol;
}, 10, 2);

// Phone: a Bangladeshi mobile number. Accepts Bengali digits, spaces, dashes, +88; saves 01XXXXXXXXX.
function dk_bd_phone($raw) {
    $raw = strtr((string) $raw, array('০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9'));
    $d   = preg_replace('/\D+/', '', $raw);
    if (strpos($d, '880') === 0) $d = substr($d, 2);
    return $d;
}
add_filter('woocommerce_checkout_posted_data', function($data) {
    if (isset($data['billing_phone'])) $data['billing_phone'] = dk_bd_phone($data['billing_phone']);
    return $data;
});
add_action('woocommerce_after_checkout_validation', function($data, $errors) {
    if (!empty($data['billing_phone']) && !preg_match('/^01[3-9]\d{8}$/', $data['billing_phone'])) {
        $errors->add('billing_phone_validation', 'Enter a Bangladeshi mobile number, like 01712345678.', array('id' => 'billing_phone'));
    }
}, 10, 2);

// Words: "Delivery details", "Delivery", "promo code".
add_filter('gettext', function($t, $text, $domain) {
    if ($domain !== 'woocommerce') return $t;
    switch ($text) {
        case 'Billing details':
        case 'Billing &amp; Shipping':           return 'Delivery details';
        case 'Have a coupon?':                    return 'Have a promo code?';
        case 'Click here to enter your code':     return 'Enter it here';
        case 'If you have a coupon code, please apply it below.': return '';
        case 'Coupon code':                       return 'Promo code';
        case 'Apply coupon':                      return 'Apply';
    }
    return $t;
}, 10, 3);
add_filter('woocommerce_shipping_package_name', function() { return 'Delivery'; });

// A single delivery rate prints as "Chittagong district ৳70" (no colon, no radio).
add_filter('woocommerce_cart_shipping_method_full_label', function($label, $method) {
    return '<span class="dk-co-rate">' . esc_html($method->get_label()) . '</span> ' . wc_price($method->cost + $method->get_shipping_tax());
}, 10, 2);

// Order lines on the checkout: photo, the parent name, "Full set · Body 38 · Pant M · Qty 1".
add_filter('woocommerce_cart_item_name', function($name, $item, $key) {
    if (!is_checkout() || is_wc_endpoint_url()) return $name;
    $product = $item['data'];
    $parent  = wc_get_product($product->is_type('variation') ? $product->get_parent_id() : $item['product_id']);
    $meta    = dk_line_meta(isset($item['variation']) ? $item['variation'] : array(),
        isset($item['dk_body']) ? $item['dk_body'] : '', isset($item['dk_pant']) ? $item['dk_pant'] : '');
    $meta[]  = 'Qty ' . (int) $item['quantity'];
    return '<span class="dk-co-thumb">' . $product->get_image('thumbnail') . '</span>'
        . '<span class="dk-co-line">' . esc_html($parent ? $parent->get_name() : $product->get_name())
        . '<small>' . esc_html(implode(' · ', $meta)) . '</small></span>';
}, 10, 3);

// Terms: one line instead of a required checkbox + the long privacy paragraph.
add_filter('woocommerce_checkout_show_terms', '__return_false');
add_action('init', function() {
    remove_action('woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', 20);
    remove_action('woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30);
});
add_action('woocommerce_review_order_before_submit', function() {
    $terms   = wc_get_page_id('terms');
    $privacy = (int) get_option('wp_page_for_privacy_policy');
    $links   = array();
    if ($terms > 0)   $links[] = '<a href="' . esc_url(get_permalink($terms)) . '" target="_blank">Terms &amp; conditions</a>';
    if ($privacy > 0) $links[] = '<a href="' . esc_url(get_permalink($privacy)) . '" target="_blank">Privacy policy</a>';
    if ($links) echo '<p class="dk-co-agree">By placing the order you agree to our ' . implode(' and ', $links) . '.</p>';
});

// The loader (assets/brand/machine-loader.svg) shows in WooCommerce's overlay while the checkout
// recalculates. Preloaded there, so the first overlay isn't blank while the file arrives.
add_action('wp_head', function() {
    if (!function_exists('is_checkout') || !is_checkout() || is_wc_endpoint_url('order-received')) return;
    echo '<link rel="preload" href="' . esc_url(get_stylesheet_directory_uri() . '/assets/brand/machine-loader.svg') . '" as="image" type="image/svg+xml">' . "\n";
}, 5);


/* ============================================================
   THANK-YOU PAGE (order received), Day 6 v11. Styles: assets/thankyou.css
   WooCommerce's own checkout/thankyou.php is kept (no template override). Around it:
   - woocommerce_before_thankyou prints the top: "Thank you, {name}", the email line, the order tag;
   - WooCommerce's "Thank you. Your order has been received." line and the overview strip are hidden
     (thankyou.css), the order table + addresses and the COD instructions are unhooked;
   - woocommerce_thankyou prints "What happens next", the address card and "Your order".
   Both hooks only run when WooCommerce has checked the order key, so nobody sees an order by guessing.
============================================================ */


function dk_ty_money($order, $amount) {
    return wc_price($amount, array('currency' => $order->get_currency()));
}

add_filter('woocommerce_thankyou_order_received_text', function($text, $order) {
    return $order ? '' : $text; // our heading says it; without an order WooCommerce's line stays
}, 10, 2);

add_action('woocommerce_before_thankyou', function($order_id) {
    remove_action('woocommerce_thankyou', 'woocommerce_order_details_table', 10);
    $gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
    if (isset($gateways['cod'])) { // its instructions repeat "What happens next"
        remove_action('woocommerce_thankyou_cod', array($gateways['cod'], 'thankyou_page'));
    }

    $order = wc_get_order($order_id);
    if (!$order) return;
    $name  = trim($order->get_billing_first_name());
    $first = $name !== '' ? strtok($name, ' ') : '';
    $email = $order->get_billing_email();
    ?>
    <div class="dk-ty-top">
        <div>
            <?php if ($order->has_status('failed')) : ?>
                <h1 class="dk-co-title">The payment didn't go through</h1>
            <?php else : ?>
                <h1 class="dk-co-title">Thank you<?php echo $first !== '' ? ', ' . esc_html($first) : ''; ?></h1>
                <p class="dk-ty-sub">Your order is in.<?php if ($email) : ?> A copy is on its way to <span class="dk-ty-email"><?php echo esc_html($email); ?></span>.<?php endif; ?></p>
            <?php endif; ?>
        </div>
        <div class="dk-ty-tag"><span>Order</span><strong>#<?php echo esc_html($order->get_order_number()); ?></strong></div>
    </div>
    <?php
}, 5);

add_action('woocommerce_thankyou', 'dk_thankyou_body', 10);
function dk_thankyou_body($order_id) {
    $order = wc_get_order($order_id);
    if (!$order || $order->has_status('failed')) return;

    $state    = $order->get_billing_state();
    $states   = WC()->countries->get_states($order->get_billing_country() ?: 'BD');
    $district = ($state && isset($states[$state])) ? $states[$state] : $state;
    $local    = ($state === 'BD-10'); // Chittagong district zone

    $total = dk_ty_money($order, $order->get_total());
    // COD first: COD orders go straight to "Processing", which WooCommerce's is_paid() counts as paid.
    // "Paid" only when a gateway really took the money (date_paid is set by payment_complete()).
    if ($order->get_payment_method() === 'cod') {
        $pay = array('Pay ' . $total . ' in cash on arrival', 'Keep the exact amount ready if you can.');
    } elseif ($order->get_date_paid()) {
        $pay = array('Paid with ' . esc_html($order->get_payment_method_title()), 'Nothing to pay on arrival.');
    } else {
        $pay = array('Payment: ' . esc_html($order->get_payment_method_title()), '');
    }

    $dd    = dk_delivery();
    $steps = array(
        array('We get your order ready', 'Packed and handed to delivery.'),
        $local ? array('Delivery in ' . esc_html($dd['local']['days']) . ' days', 'Chittagong district. ' . esc_html($dd['rest']['days']) . ' days elsewhere in Bangladesh.')
               : array('Delivery in ' . esc_html($dd['rest']['days']) . ' days', $district ? 'To ' . esc_html($district) . '.' : 'Anywhere in Bangladesh.'),
        $pay,
    );

    $c       = dk_contact();
    $address = array_filter(array($order->get_billing_address_1(), $district));
    ?>
    <div class="dk-ty">
        <div class="dk-ty-main">
            <h2 class="dk-ty-h">What happens next</h2>
            <ol class="dk-ty-steps">
                <?php foreach ($steps as $i => $st) : ?>
                    <li><span class="dk-ty-num"><?php echo (int) $i + 1; ?></span>
                        <span><?php echo wp_kses_post($st[0]); ?><?php if ($st[1] !== '') : ?><small><?php echo wp_kses_post($st[1]); ?></small><?php endif; ?></span></li>
                <?php endforeach; ?>
            </ol>

            <div class="dk-ty-card dk-ty-addr">
                <span class="dk-ty-label">Delivering to</span>
                <?php echo esc_html($order->get_billing_first_name()); ?>
                <?php if ($order->get_billing_phone()) : ?><span class="dk-ty-soft"><?php echo esc_html($order->get_billing_phone()); ?></span><?php endif; ?>
                <?php if ($address) : ?><span class="dk-ty-soft"><?php echo esc_html(implode(', ', $address)); ?></span><?php endif; ?>
                <?php if ($order->get_customer_note()) : ?><span class="dk-ty-note">Note: <?php echo esc_html($order->get_customer_note()); ?></span><?php endif; ?>
            </div>

            <div class="dk-ty-actions">
                <a class="dk-ty-btn" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Continue shopping</a>
                <span class="dk-ty-help"><?php if ($dk_track = dk_track_url($order)) : ?><a href="<?php echo esc_url($dk_track); ?>">Track this order</a> any time. <?php endif; ?>Questions? <a href="<?php echo esc_url($c['tel']); ?>">Call</a> or <a href="<?php echo esc_url($c['whatsapp']); ?>" target="_blank" rel="noopener">WhatsApp</a> us</span>
            </div>
        </div>

        <aside class="dk-ty-card dk-ty-order" aria-label="Your order">
            <h2 class="dk-ty-h">Your order</h2>
            <ul class="dk-ty-items">
                <?php foreach ($order->get_items() as $item) :
                    $product = $item->get_product();
                    $parent  = ($product && $product->is_type('variation')) ? wc_get_product($product->get_parent_id()) : $product;
                    $meta    = dk_line_meta(($product && $product->is_type('variation')) ? $product->get_variation_attributes() : array(),
                        (string) $item->get_meta('Body size'), (string) $item->get_meta('Pant size'));
                    $meta[]  = 'Qty ' . (int) $item->get_quantity();
                    $link   = ($parent && $parent->is_visible()) ? $parent->get_permalink() : '';
                    ?>
                    <li>
                        <span class="dk-ty-thumb"><?php echo $product ? $product->get_image('thumbnail') : wc_placeholder_img('thumbnail'); ?></span>
                        <span class="dk-ty-line">
                            <?php if ($link) : ?><a href="<?php echo esc_url($link); ?>"><?php endif; ?><?php echo esc_html($parent ? $parent->get_name() : $item->get_name()); ?><?php if ($link) : ?></a><?php endif; ?>
                            <small><?php echo esc_html(implode(' · ', $meta)); ?></small>
                        </span>
                        <span class="dk-ty-price"><?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="dk-ty-row"><span>Subtotal</span><span><?php echo wp_kses_post(dk_ty_money($order, $order->get_subtotal())); ?></span></div>
            <?php if ($order->get_total_discount() > 0) : ?>
                <div class="dk-ty-row"><span>Promo<?php echo $order->get_coupon_codes() ? ' <em>' . esc_html(strtoupper(implode(', ', $order->get_coupon_codes()))) . '</em>' : ''; ?></span><span>−<?php echo wp_kses_post(dk_ty_money($order, $order->get_total_discount())); ?></span></div>
            <?php endif; ?>
            <?php foreach ($order->get_fees() as $fee) : ?>
                <div class="dk-ty-row"><span><?php echo esc_html($fee->get_name()); ?></span><span><?php echo wp_kses_post(dk_ty_money($order, $fee->get_total())); ?></span></div>
            <?php endforeach; ?>
            <?php if ($order->get_shipping_method()) : ?>
                <div class="dk-ty-row"><span>Delivery</span><span><small><?php echo esc_html($order->get_shipping_method()); ?></small> <?php echo (float) $order->get_shipping_total() > 0 ? wp_kses_post(dk_ty_money($order, $order->get_shipping_total())) : 'Free'; ?></span></div>
            <?php endif; ?>
            <?php if ($order->get_payment_method_title()) : ?>
                <div class="dk-ty-row"><span>Payment</span><span><?php echo esc_html($order->get_payment_method_title()); ?></span></div>
            <?php endif; ?>
            <div class="dk-ty-row dk-ty-total"><span>Total</span><span><?php echo wp_kses_post($total); ?></span></div>
            <?php if ($order->get_date_created()) : ?>
                <p class="dk-ty-date"><?php echo esc_html(wc_format_datetime($order->get_date_created(), 'j F Y')); ?></p>
            <?php endif; ?>
        </aside>
    </div>
    <?php
}


/* ============================================================
   CONTACT DETAILS, in one place (Day 7). Used by the Contact page, the footer, the thank-you page, the
   policies, Track your order and the invoice. Since Day 13 they come from her Shop settings
   (inc/shop-settings.php, option dk_shop); the defaults there are the PLACEHOLDERS until she saves:
   the phone (also WhatsApp), email, studio, hours. Facebook and Instagram are real.
============================================================ */
if (!defined('DK_SHOP_PHONE')) define('DK_SHOP_PHONE', '01700000000'); // PLACEHOLDER, default only

function dk_contact() {
    $s      = dk_shop();
    $phone  = preg_replace('/\D/', '', (string) $s['phone']);
    $wa     = (int) $s['wa_same'] || !$s['whatsapp'] ? $phone : preg_replace('/\D/', '', (string) $s['whatsapp']);
    $studio = (string) $s['studio'];
    return array(
        'phone'     => dk_phone_nice($phone),
        'tel'       => 'tel:+88' . $phone,
        'wa'        => dk_phone_nice($wa),
        'whatsapp'  => 'https://wa.me/88' . $wa . '?text=' . rawurlencode('Hi Daam Koto, I have a question about '),
        'email'     => (string) $s['email'],
        'studio'    => $studio,
        'hours'     => (string) $s['hours'],
        'map'       => $studio !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($studio . ', Bangladesh') : '',
        'facebook'  => (string) $s['facebook'],
        'instagram' => (string) $s['instagram'],
        'messenger' => (string) $s['messenger'],
        'business'  => (string) $s['business'],
    );
}


/* ============================================================
   POLICY PAGES (Day 8): one template, page-policy.php, for the four policies, picked by slug.
   The pages keep WordPress's default template, so the client edits their text in the editor as usual.
   Text: scripts/day08-policies.php. Styles: assets/policy.css.
============================================================ */
function dk_policy_pages() {
    return array( // slug => label in the side menu
        'delivery-policy'        => 'Delivery',
        'return-exchange-policy' => 'Return and exchange',
        'privacy-policy'         => 'Privacy',
        'terms-conditions'       => 'Terms and conditions',
    );
}

add_filter('template_include', function ($template) {
    if (is_page(array_keys(dk_policy_pages()))) {
        $policy = locate_template('page-policy.php');
        if ($policy) return $policy;
    }
    return $template;
}, 99);
