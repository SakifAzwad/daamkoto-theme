<?php
/**
 * Daam Koto — Single product (Day 5).
 *
 * Crumbs → gallery | info (category, title, the paper price tag, short description,
 * sizes, qty + add to cart, delivery/payment/exchange, Details / Size guide /
 * Delivery & exchange / Reviews) → More like this. Phones: sticky buy bar.
 * Styles: assets/product.css (.dk-pp-*); the related cards reuse shop.css (.dk-sp-*).
 * JS: assets/slider.js, "PRODUCT PAGE" (ids dkMainImgEl, dkQtyInput, dkAtcBtn, …).
 *
 * Rules from past bugs: the form is class="cart dk-cart-form", NEVER variations_form
 * (WooCommerce hides that until its own JS runs). One size selector, one #dkVarMsg.
 * The footer comes from get_footer() only.
 */
get_header();

while (have_posts()) : the_post();
    $product = wc_get_product(get_the_ID());
    if (!$product) continue;
    $pid = $product->get_id();

    // ── Images
    $img_ids = array_values(array_filter(array_merge(array($product->get_image_id()), $product->get_gallery_image_ids())));

    // ── Category: the most specific one, and its top-level parent
    $sub = null;
    $cats = get_the_terms($pid, 'product_cat');
    if ($cats && !is_wp_error($cats)) {
        foreach ($cats as $c) {
            if ((int) $c->term_id === (int) get_option('default_product_cat')) continue;
            if (!$sub || $c->parent) $sub = $c;
        }
    }
    $top = $sub;
    while ($top && $top->parent) {
        $top = get_term($top->parent, 'product_cat');
    }
    $cat_name = function ($t) { return html_entity_decode($t->name, ENT_QUOTES, 'UTF-8'); };

    // ── Price (the tag). Variable products keep prices on the variations.
    $is_variable = $product->is_type('variable');
    if ($is_variable) {
        $now = (float) $product->get_variation_price('min');
        $max = (float) $product->get_variation_price('max');
        $reg = (float) $product->get_variation_regular_price('min');
    } else {
        $now = (float) $product->get_price();
        $max = $now;
        $reg = (float) $product->get_regular_price();
    }
    $on_sale = $product->is_on_sale() && $reg > $now;
    $tk = function ($n) { return '৳' . number_format((float) $n, 0); };

    // ── Sizes: in the order set in Products → Attributes → Size; sold-out sizes marked
    $variations = $is_variable ? $product->get_available_variations() : array();
    $attrs      = $is_variable ? $product->get_variation_attributes() : array();
    $sizes      = array();
    $attr_key   = '';
    if ($is_variable && $attrs && $variations) {
        $attr_name = isset($attrs['pa_size']) ? 'pa_size' : array_key_first($attrs);
        $attr_key  = 'attribute_' . sanitize_title($attr_name);
        $values    = $attrs[$attr_name];
        if (taxonomy_exists($attr_name)) {
            $terms  = wc_get_product_terms($pid, $attr_name, array('fields' => 'all'));
            $labels = array();
            foreach ($terms as $t) {
                if (in_array($t->slug, $values, true)) $labels[$t->slug] = $t->name;
            }
        } else {
            $labels = array_combine($values, $values);
        }
        foreach ($labels as $slug => $label) {
            $in = false;
            foreach ($variations as $v) {
                $va = isset($v['attributes'][$attr_key]) ? $v['attributes'][$attr_key] : '';
                if (($va === '' || $va === $slug) && $v['is_in_stock'] && $v['is_purchasable']) {
                    $in = true;
                    break;
                }
            }
            $sizes[] = array('slug' => $slug, 'label' => strtoupper($label), 'in' => $in);
        }
    }
    $has_sizes = (bool) $sizes;

    // ── Payment: the methods switched on in WooCommerce → Settings → Payments (today: Cash on
    // delivery; bKash from Day 9). Not get_available_payment_gateways(): with an empty cart COD
    // reports itself unavailable and the line vanished.
    $pay = array();
    foreach (WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array() as $g) {
        if ($g->enabled === 'yes') $pay[] = wp_strip_all_tags($g->get_title());
    }
    $page_url = function ($slug) {
        $p = get_page_by_path($slug);
        return ($p && $p->post_status === 'publish') ? get_permalink($p) : '';
    };

    // ── More like this: same subcategory, then the same top-level category
    $related = array();
    foreach (array_filter(array($sub, $top !== $sub ? $top : null)) as $t) {
        if (count($related) >= 4) break;
        foreach (wc_get_products(array(
            'status'   => 'publish',
            'limit'    => 8,
            'orderby'  => 'date',
            'order'    => 'DESC',
            'category' => array($t->slug),
            'exclude'  => array_merge(array($pid), array_keys($related)),
        )) as $rp) {
            if (count($related) >= 4) break;
            $related[$rp->get_id()] = $rp;
        }
    }
    // Details = the long description; hidden when it only repeats the short one.
    $details = trim(get_the_content());
    if ($details && trim(wp_strip_all_tags($details)) === trim(wp_strip_all_tags($product->get_short_description()))) {
        $details = '';
    }
?>

<main class="dk-pp">

    <?php woocommerce_output_all_notices(); /* "added to your cart", errors */ ?>

    <nav class="dk-pp-crumbs" aria-label="Breadcrumb">
        <a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span>
        <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>">Shop</a>
        <?php if ($top) : ?><span aria-hidden="true">·</span><a href="<?php echo esc_url(get_term_link($top)); ?>"><?php echo esc_html($cat_name($top)); ?></a><?php endif; ?>
        <?php if ($sub && $sub !== $top) : ?><span aria-hidden="true">·</span><a href="<?php echo esc_url(get_term_link($sub)); ?>"><?php echo esc_html($cat_name($sub)); ?></a><?php endif; ?>
    </nav>

    <div class="dk-pp-main">

        <!-- GALLERY -->
        <div class="dk-pp-gallery" id="dkGallery">
            <div class="dk-pp-photo" id="dkMainImgContainer">
                <?php if ($img_ids) :
                    echo wp_get_attachment_image($img_ids[0], 'large', false, array(
                        'id'            => 'dkMainImgEl',
                        'alt'           => $product->get_name(),
                        'fetchpriority' => 'high',
                        'sizes'         => '(max-width: 900px) 100vw, 55vw',
                    ));
                endif; ?>
                <span class="dk-pp-hint" id="dkZoomHint">Hover to zoom</span>
            </div>
            <?php if (count($img_ids) > 1) : ?>
            <div class="dk-pp-thumbs">
                <?php foreach ($img_ids as $i => $img_id) : ?>
                <button type="button" class="dk-pp-thumb<?php echo $i === 0 ? ' active' : ''; ?>" data-img="<?php echo esc_url(wp_get_attachment_image_url($img_id, 'large')); ?>" aria-label="Photo <?php echo $i + 1; ?>">
                    <?php echo wp_get_attachment_image($img_id, 'thumbnail', false, array('alt' => '')); ?>
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- INFO -->
        <div class="dk-pp-info">
            <?php if ($top) : ?>
            <div class="dk-pp-cat">
                <a href="<?php echo esc_url(get_term_link($top)); ?>"><?php echo esc_html($cat_name($top)); ?></a>
                <?php if ($sub && $sub !== $top) : ?><span aria-hidden="true">·</span><a href="<?php echo esc_url(get_term_link($sub)); ?>"><?php echo esc_html($cat_name($sub)); ?></a><?php endif; ?>
            </div>
            <?php endif; ?>

            <h1 class="dk-pp-title"><?php echo esc_html($product->get_name()); ?></h1>

            <!-- The price tag: দাম কতো? answered -->
            <div class="dk-pp-tag" aria-live="polite">
                <span>
                    <span class="dk-pp-tag-q" lang="bn" aria-hidden="true">দাম</span>
                    <span class="dk-pp-now"><?php if ($max > $now) : ?><span class="dk-pp-from" id="dkPriceFrom">From</span><?php endif; ?><span id="dkPriceNow"><?php echo esc_html($tk($now)); ?></span></span>
                </span>
                <span class="dk-pp-save" id="dkPriceSave"<?php echo $on_sale ? '' : ' hidden'; ?>>
                    <s id="dkPriceWas"><?php echo esc_html($tk($reg)); ?></s>
                    <b><span id="dkPriceOff"><?php echo esc_html($tk($reg - $now)); ?></span> off</b>
                </span>
            </div>

            <?php if ($product->get_short_description()) : ?>
            <div class="dk-pp-short"><?php echo apply_filters('woocommerce_short_description', $product->get_short_description()); // phpcs:ignore ?></div>
            <?php endif; ?>

            <!-- BUY -->
            <div class="dk-pp-buy" id="dkBuy">
            <?php if (!$product->is_in_stock()) : ?>
                <p class="dk-pp-soldout">Sold out. New pieces arrive every week.</p>

            <?php elseif ($has_sizes) : ?>
                <div class="dk-pp-sizehead">
                    <span class="dk-pp-label" id="dkSizeLabel">Size</span>
                    <a class="dk-pp-guide-link" href="#dkSizeGuide" data-dk-open="dkSizeGuide">Size guide</a>
                </div>
                <div class="dk-pp-sizes" role="group" aria-labelledby="dkSizeLabel" data-attr="<?php echo esc_attr($attr_key); ?>">
                    <?php foreach ($sizes as $s) : ?>
                    <button type="button" class="dk-pp-size<?php echo $s['in'] ? '' : ' is-out'; ?>" data-value="<?php echo esc_attr($s['slug']); ?>" data-label="<?php echo esc_attr($s['label']); ?>" aria-pressed="false"<?php echo $s['in'] ? '' : ' aria-disabled="true" title="Sold out"'; ?>><?php echo esc_html($s['label']); ?></button>
                    <?php endforeach; ?>
                </div>
                <p class="dk-pp-msg" id="dkVarMsg" aria-live="polite">Pick a size</p>

                <form class="cart dk-cart-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url($product->get_permalink()); ?>"
                      data-product_id="<?php echo absint($pid); ?>"
                      data-product_variations="<?php echo esc_attr(wp_json_encode($variations)); ?>">
                    <select name="<?php echo esc_attr($attr_key); ?>" id="<?php echo esc_attr($attr_key); ?>" hidden style="display:none !important;">
                        <option value="">Choose</option>
                        <?php foreach ($sizes as $s) : ?>
                        <option value="<?php echo esc_attr($s['slug']); ?>"><?php echo esc_html($s['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="dk-pp-row">
                        <div class="dk-pp-qty">
                            <button type="button" class="dk-qty-minus" aria-label="One less">&minus;</button>
                            <input type="number" name="quantity" value="1" min="1" id="dkQtyInput" aria-label="Quantity" />
                            <button type="button" class="dk-qty-plus" aria-label="One more">+</button>
                        </div>
                        <button type="submit" class="dk-pp-atc single_add_to_cart_button" id="dkAtcBtn" disabled>Select a size</button>
                    </div>
                    <input type="hidden" name="add-to-cart" value="<?php echo absint($pid); ?>" />
                    <input type="hidden" name="product_id" value="<?php echo absint($pid); ?>" />
                    <input type="hidden" name="variation_id" id="dkVariationId" value="" />
                </form>

            <?php else : ?>
                <form class="cart dk-cart-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url($product->get_permalink()); ?>">
                    <div class="dk-pp-row">
                        <div class="dk-pp-qty">
                            <button type="button" class="dk-qty-minus" aria-label="One less">&minus;</button>
                            <input type="number" name="quantity" value="1" min="1" id="dkQtyInput" aria-label="Quantity" />
                            <button type="button" class="dk-qty-plus" aria-label="One more">+</button>
                        </div>
                        <button type="submit" name="add-to-cart" value="<?php echo absint($pid); ?>" class="dk-pp-atc single_add_to_cart_button" id="dkAtcBtn">Add to cart</button>
                    </div>
                </form>
            <?php endif; ?>
            </div>

            <!-- Delivery, payment, exchange (placeholders to confirm with the client: days, exchange terms) -->
            <dl class="dk-pp-facts">
                <dt>Delivery</dt>
                <dd><b>৳70</b> inside Chittagong city <span class="nowrap">(1–3 days)</span>, <b>৳150</b> elsewhere <span class="nowrap">(3–7 days)</span></dd>
                <?php if ($pay) : ?>
                <dt>Payment</dt>
                <dd><?php echo esc_html(implode(' or ', $pay)); ?></dd>
                <?php endif; ?>
                <dt>Exchange</dt>
                <dd>Within 3 days, unworn with the tags on</dd>
            </dl>

            <div class="dk-pp-more">
                <?php if ($details) : ?>
                <details open>
                    <summary><span>Details</span></summary>
                    <div class="dk-pp-panel"><?php the_content(); ?></div>
                </details>
                <?php endif; ?>

                <?php if ($has_sizes) : ?>
                <details id="dkSizeGuide">
                    <summary><span>Size guide</span></summary>
                    <div class="dk-pp-panel">
                        <?php /* PLACEHOLDER measurements: replace with the client's real ones (docs/backlog.md). */ ?>
                        <table class="dk-pp-table">
                            <thead><tr><th>Size</th><th>Chest</th><th>Waist</th><th>Length</th><th>Sleeve</th></tr></thead>
                            <tbody>
                                <tr><td>S</td><td>36</td><td>30</td><td>42</td><td>22</td></tr>
                                <tr><td>M</td><td>38</td><td>32</td><td>43</td><td>22.5</td></tr>
                                <tr><td>L</td><td>40</td><td>34</td><td>44</td><td>23</td></tr>
                                <tr><td>XL</td><td>42</td><td>36</td><td>45</td><td>23.5</td></tr>
                                <tr><td>XXL</td><td>44</td><td>38</td><td>46</td><td>24</td></tr>
                            </tbody>
                        </table>
                        <p class="dk-pp-note">Inches. Between two sizes? Take the larger one.</p>
                    </div>
                </details>
                <?php endif; ?>

                <details>
                    <summary><span>Delivery &amp; exchange</span></summary>
                    <div class="dk-pp-panel">
                        <p>Inside Chittagong city: ৳70, usually 1–3 days. Anywhere else in Bangladesh: ৳150, usually 3–7 days. You pay when it arrives.</p>
                        <p>Wrong size? Exchange it within 3 days of delivery, unworn and with the tags on.</p>
                        <?php
                        $links = array_filter(array(
                            'Delivery policy' => $page_url('delivery-policy'),
                            'Return &amp; exchange policy' => $page_url('return-exchange-policy'),
                        ));
                        if ($links) {
                            echo '<p>';
                            $parts = array();
                            foreach ($links as $label => $url) {
                                $parts[] = '<a href="' . esc_url($url) . '">' . $label . '</a>';
                            }
                            echo implode(' · ', $parts); // labels are fixed strings above
                            echo '</p>';
                        }
                        ?>
                    </div>
                </details>

                <?php if (comments_open() || $product->get_review_count()) : ?>
                <details>
                    <summary><span>Reviews <small><?php echo (int) $product->get_review_count(); ?></small></span></summary>
                    <div class="dk-pp-panel dk-pp-reviews"><?php comments_template(); ?></div>
                </details>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($related) : ?>
    <section class="dk-pp-related" aria-labelledby="dkMoreTitle">
        <div class="dk-pp-related-head">
            <div class="dk-pp-eyebrow"><?php echo esc_html($sub ? $cat_name($sub) : 'Keep looking'); ?></div>
            <h2 class="dk-pp-h2" id="dkMoreTitle">More like this</h2>
        </div>
        <ul class="dk-sp-grid">
            <?php foreach ($related as $rp) echo dk_sp_card($rp); // escaped inside ?>
        </ul>
    </section>
    <?php endif; ?>

</main>

<!-- PHONES: sticky buy bar (slider.js shows it once the photo scrolls away) -->
<div class="dk-pp-bar" id="dkStickyAtc">
    <div class="dk-pp-bar-name"><?php echo esc_html($product->get_name()); ?><b><?php echo esc_html(($max > $now ? 'From ' : '') . $tk($now)); ?></b></div>
    <a class="dk-pp-bar-btn" href="#dkBuy"><?php echo $product->is_in_stock() ? ($has_sizes ? 'Select size' : 'Add to cart') : 'Sold out'; ?></a>
</div>

<?php endwhile;
get_footer();
