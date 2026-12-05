<?php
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
    if (!dk_is_shop_page() && !is_product()) return;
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
    <!-- ANNOUNCEMENT BAR (every page) -->
    <div class="dk-announcement-bar">
        Delivery across Bangladesh: ৳70 inside Chittagong city, ৳150 elsewhere
    </div>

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
        <div class="dk-logo-cart"><?php echo dk_cart_icon(); ?></div>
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
        <?php echo dk_cart_icon(); ?>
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
    </nav>
    <?php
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
   DAAM KOTO — CUSTOM CART  [shortcode: dk_cart]
   Put [dk_cart] as the ONLY content of the Cart page.
============================================================ */
add_shortcode('dk_cart', 'dk_custom_cart');
function dk_custom_cart() {
    if (!function_exists('WC') || is_null(WC()->cart)) return '';
    ob_start();
    $cart  = WC()->cart;
    $items = $cart->get_cart();
    ?>
    <div class="dk-cart-page">

        <!-- HERO -->
        <div class="dk-cart-hero">
            <div class="dk-cart-hero-inner">
                <div class="dk-cart-breadcrumb">
                    <a href="<?php echo home_url(); ?>">Home</a>
                    <span>·</span>
                    <span>Cart</span>
                </div>
                <h1 class="dk-cart-hero-title">Your <em>Cart</em></h1>
                <p class="dk-cart-hero-sub"><?php echo $cart->get_cart_contents_count(); ?> item<?php echo $cart->get_cart_contents_count() === 1 ? '' : 's'; ?> in your bag</p>
            </div>
        </div>

        <?php if (empty($items)) : ?>
        <!-- EMPTY -->
        <div class="dk-cart-empty">
            <div class="dk-cart-empty-icon">
                <svg viewBox="0 0 24 24" fill="none" width="48" height="48"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4H6z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.2"/><path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/></svg>
            </div>
            <div class="dk-cart-empty-title">Your cart is empty</div>
            <p class="dk-cart-empty-text">Looks like you haven't added anything yet. Explore the collection and find something you love.</p>
            <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-cart-empty-btn">Browse the Collection</a>
        </div>

        <?php else : ?>
        <!-- CART GRID -->
        <div class="dk-cart-layout">

            <!-- LEFT: ITEMS -->
            <div class="dk-cart-items" id="dkCartItems">
                <?php foreach ($items as $key => $item) :
                    $product = $item['data'];
                    if (!$product || !$product->exists() || $item['quantity'] <= 0) continue;

                    $permalink = $product->is_visible() ? $product->get_permalink($item) : '';
                    $thumb     = $product->get_image('woocommerce_thumbnail');

                    // Always show the clean PARENT name, never "Name - XXL"
                    $parent_id = $product->is_type('variation') ? $product->get_parent_id() : $item['product_id'];
                    $parent    = wc_get_product($parent_id);
                    $name      = $parent ? $parent->get_name() : $product->get_name();

                    $subtotal  = WC()->cart->get_product_subtotal($product, $item['quantity']);

                    // Build size meta uniformly (e.g. "Size: XXL")
                    $meta = '';
                    if (!empty($item['variation']) && is_array($item['variation'])) {
                        $parts = array();
                        foreach ($item['variation'] as $attr_key => $attr_val) {
                            if ($attr_val === '') continue;
                            $taxonomy = str_replace('attribute_', '', $attr_key);
                            $label    = wc_attribute_label($taxonomy);
                            if (taxonomy_exists($taxonomy)) {
                                $term = get_term_by('slug', $attr_val, $taxonomy);
                                if ($term && !is_wp_error($term)) $attr_val = $term->name;
                            }
                            $parts[] = esc_html($label) . ': ' . esc_html($attr_val);
                        }
                        $meta = implode(' · ', $parts);
                    }
                ?>
                <div class="dk-cart-card" data-key="<?php echo esc_attr($key); ?>">
                    <div class="dk-cart-card-img">
                        <?php if ($permalink) : ?><a href="<?php echo esc_url($permalink); ?>"><?php echo $thumb; ?></a><?php else : echo $thumb; endif; ?>
                    </div>
                    <div class="dk-cart-card-body">
                        <div class="dk-cart-card-top">
                            <div>
                                <?php if ($permalink) : ?>
                                <a href="<?php echo esc_url($permalink); ?>" class="dk-cart-card-name"><?php echo esc_html($name); ?></a>
                                <?php else : ?>
                                <span class="dk-cart-card-name"><?php echo esc_html($name); ?></span>
                                <?php endif; ?>
                                <?php if ($meta) : ?>
                                <div class="dk-cart-card-meta"><?php echo wp_kses_post($meta); ?></div>
                                <?php endif; ?>
                            </div>
                            <button class="dk-cart-remove" data-key="<?php echo esc_attr($key); ?>" aria-label="Remove">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none"><line x1="6" y1="6" x2="18" y2="18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="18" y1="6" x2="6" y2="18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                            </button>
                        </div>
                        <div class="dk-cart-card-bottom">
                            <div class="dk-cart-qty" data-key="<?php echo esc_attr($key); ?>">
                                <button class="dk-cart-qty-btn dk-cart-minus" data-key="<?php echo esc_attr($key); ?>">&minus;</button>
                                <input type="number" class="dk-cart-qty-input" value="<?php echo esc_attr($item['quantity']); ?>" min="0" data-key="<?php echo esc_attr($key); ?>" readonly />
                                <button class="dk-cart-qty-btn dk-cart-plus" data-key="<?php echo esc_attr($key); ?>">+</button>
                            </div>
                            <div class="dk-cart-card-price"><?php echo $subtotal; ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-cart-continue">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Continue shopping
                </a>
            </div>

            <!-- RIGHT: SUMMARY -->
            <div class="dk-cart-summary">
                <div class="dk-cart-summary-card">
                    <div class="dk-cart-summary-title">Order Summary</div>

                    <div class="dk-cart-summary-row">
                        <span>Subtotal</span>
                        <span id="dkCartSubtotal"><?php echo wc_price($cart->get_subtotal()); ?></span>
                    </div>

                    <!-- Coupon toggle -->
                    <div class="dk-cart-coupon">
                        <button class="dk-cart-coupon-toggle" id="dkCouponToggle" type="button">
                            <span>Have a promo code?</span>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <div class="dk-cart-coupon-body" id="dkCouponBody">
                            <form class="dk-coupon-form" method="post">
                                <input type="text" name="coupon_code" class="dk-coupon-input" placeholder="Enter code" id="dkCouponInput" />
                                <button type="submit" class="dk-coupon-apply" name="apply_coupon" value="1">Apply</button>
                            </form>
                        </div>
                    </div>

                    <div class="dk-cart-summary-divider"></div>

                    <div class="dk-cart-summary-row dk-cart-summary-total">
                        <span>Total</span>
                        <span id="dkCartTotal"><?php echo wc_price($cart->get_total('')); ?></span>
                    </div>
                    <div class="dk-cart-summary-note">Shipping calculated at checkout</div>

                    <a href="<?php echo wc_get_checkout_url(); ?>" class="dk-cart-checkout-btn">
                        Proceed to Checkout
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>

                    <div class="dk-cart-trust">
                        <div class="dk-cart-trust-item"><span>✦</span> Delivery ৳70 inside Chittagong city, ৳150 elsewhere</div>
                        <div class="dk-cart-trust-item"><span>✦</span> bKash, Nagad & Cash on Delivery</div>
                        <div class="dk-cart-trust-item"><span>✦</span> Easy 3-day exchange policy</div>
                    </div>
                </div>
            </div>

        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/* ============================================================
   CART AJAX — update qty / remove without full reload
============================================================ */
add_action('wp_ajax_dk_update_cart', 'dk_update_cart_ajax');
add_action('wp_ajax_nopriv_dk_update_cart', 'dk_update_cart_ajax');
function dk_update_cart_ajax() {
    check_ajax_referer('dk_cart_nonce', 'nonce');
    $key = isset($_POST['key']) ? sanitize_text_field($_POST['key']) : '';
    $qty = isset($_POST['qty']) ? intval($_POST['qty']) : 1;
    if (!$key) wp_send_json_error();

    if ($qty <= 0) {
        WC()->cart->remove_cart_item($key);
    } else {
        WC()->cart->set_quantity($key, $qty, true);
    }
    WC()->cart->calculate_totals();

    $item     = WC()->cart->get_cart_item($key);
    $subtotal = '';
    if ($item) {
        $subtotal = WC()->cart->get_product_subtotal($item['data'], $item['quantity']);
    }

    wp_send_json_success(array(
        'count'      => WC()->cart->get_cart_contents_count(),
        'subtotal'   => wc_price(WC()->cart->get_subtotal()),
        'total'      => wc_price(WC()->cart->get_total('')),
        'item_sub'   => $subtotal,
        'removed'    => ($qty <= 0),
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

// "S–XXL": first and last size that has a variation, in the order set in
// Products → Attributes → Size (get_variation_attributes() ignores that order).
function dk_size_range($product) {
    if (!$product || !$product->is_type('variable')) return '';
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
function dk_sp_card($product) {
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

    return '<li><a class="dk-sp-card' . ($is_out ? ' is-out' : '') . '" href="' . esc_url($product->get_permalink()) . '">'
        . '<span class="dk-sp-img">' . $img . $badge . '</span>'
        . '<span class="dk-sp-name">' . esc_html($name) . '</span>'
        . '<span class="dk-sp-pricerow">' . $price . '</span>'
        . ($meta ? '<span class="dk-sp-meta">' . esc_html($meta) . '</span>' : '')
        . '</a></li>';
}
