<?php
/**
 * Daam Koto — Single product (Day 5).
 *
 * Crumbs → gallery | info (category, title, the paper price tag, short description,
 * options, qty + add to cart, delivery/payment/exchange with policy links, Details /
 * Size guide / Reviews (only when there are some)) → More like this. Phones: sticky buy bar.
 * Options (Day 9): each variation attribute is a row (Set, Length, Sleeve inner as boxes,
 * the old Size as chips); then Body size and Pant size, plain attributes picked here and
 * saved with the cart item (functions.php, PRODUCT OPTIONS).
 * Styles: assets/product.css (.dk-pp-*); the related cards reuse shop.css (.dk-sp-*).
 * JS: assets/slider.js, "PRODUCT PAGE" (ids dkMainImgEl, dkQtyInput, dkAtcBtn, …).
 *
 * Rules from past bugs: the form is class="cart dk-cart-form", NEVER variations_form
 * (WooCommerce hides that until its own JS runs). One form, one #dkVarMsg.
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

    // ── Options. Variation attributes, each a row: values in the order set in Products →
    // Attributes, sold-out ones marked, a price on each box when the prices tell them apart.
    $variations = $is_variable ? $product->get_available_variations() : array();
    $rows       = array();
    if ($is_variable && $variations) {
        $defaults = $product->get_default_attributes();
        foreach ($product->get_variation_attributes() as $attr_name => $values) {
            $key = 'attribute_' . sanitize_title($attr_name);
            if (taxonomy_exists($attr_name)) {
                $labels = array();
                foreach (wc_get_product_terms($pid, $attr_name, array('fields' => 'all')) as $t) {
                    if (in_array($t->slug, $values, true)) $labels[$t->slug] = $t->name;
                }
            } else {
                $labels = array_combine($values, $values);
            }
            $opts   = array();
            $prices = array();
            foreach ($labels as $slug => $label) {
                $in = false;
                $p  = array();
                foreach ($variations as $v) {
                    $va = isset($v['attributes'][$key]) ? $v['attributes'][$key] : '';
                    if ($va !== '' && strtolower($va) !== strtolower($slug)) continue;
                    $p[(string) $v['display_price']] = true;
                    if ($v['is_in_stock'] && $v['is_purchasable']) $in = true;
                }
                $price  = count($p) === 1 ? (float) array_keys($p)[0] : null;
                $opts[] = array('slug' => $slug, 'label' => $label, 'in' => $in, 'price' => $price);
                $prices[(string) $price] = true;
            }
            $chips = ($attr_name === 'pa_size');
            $show_price = !$chips && count($prices) > 1 && !isset($prices['']);
            $def = isset($defaults[sanitize_title($attr_name)]) ? $defaults[sanitize_title($attr_name)] : '';
            $rows[] = array(
                'key'     => $key,
                'label'   => wc_attribute_label($attr_name, $product),
                'opts'    => $opts,
                'chips'   => $chips,
                'prices'  => $show_price,
                'default' => $def,
            );
        }
    }
    // Body and pant sizes (pa_body, pa_pant): picked here, not variations. The pant row
    // shows for the variations ticked "Comes with a pant" (slider.js decides).
    $picks     = dk_pick_terms($pid);
    $has_opts  = $rows || $picks;

    // ── Size guide: the product's own numbers (Product data → Size guide), the body range
    // and the pant sizes' waists (Products → Attributes → Pant size → description).
    $sg_sleeve = trim((string) $product->get_meta('_dk_sg_sleeve'));
    $sg_length = trim((string) $product->get_meta('_dk_sg_length'));
    $sg_pant   = trim((string) $product->get_meta('_dk_sg_pant_length'));
    $sg_chest  = '';
    if (!empty($picks['body'])) {
        $first    = reset($picks['body'])->name;
        $last     = end($picks['body'])->name;
        $sg_chest = $first === $last ? $first : $first . '–' . $last;
    }
    $has_top_guide = ($sg_chest !== '' || $sg_sleeve !== '' || $sg_length !== '');
    $has_guide     = $has_top_guide || !empty($picks['pant']);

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
            <?php if (!dk_shop_open()) : // closed for orders (Shop settings, Day 13) ?>
                <p class="dk-pp-closed" role="status"><?php echo esc_html(dk_shop('closed_msg')); ?></p>
                <div class="dk-pp-row"><?php echo dk_wl_button($product, false, 'is-big is-wide'); // save it for later ?></div>

            <?php elseif (!$product->is_in_stock()) : ?>
                <p class="dk-pp-soldout">Sold out. New pieces arrive every week.</p>
                <div class="dk-pp-row"><?php echo dk_wl_button($product, false, 'is-big is-wide'); // save it for later (Day 11) ?></div>

            <?php else : ?>
                <form class="cart dk-cart-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url($product->get_permalink()); ?>"
                      data-product_id="<?php echo absint($pid); ?>"
                      data-product_variations="<?php echo esc_attr(wp_json_encode($variations)); ?>"
                      data-dk-stock="<?php echo esc_attr(wp_json_encode(dk_stock_for_js($pid))); ?>">

                    <?php foreach ($rows as $i => $r) :
                        // One option only ("One price", Day 12): picked and not shown.
                        $fixed = count($r['opts']) === 1;
                        if ($fixed) $r['default'] = $r['opts'][0]['slug']; ?>
                    <div class="dk-pp-opt<?php echo $fixed ? ' is-fixed' : ''; ?>" data-attr="<?php echo esc_attr($r['key']); ?>" data-label="<?php echo esc_attr($r['label']); ?>">
                        <div class="dk-pp-opthead">
                            <span class="dk-pp-label" id="dkOpt<?php echo (int) $i; ?>"><?php echo esc_html($r['label']); ?></span>
                            <?php if ($r['chips'] && $has_guide) : ?><a class="dk-pp-guide-link" href="#dkSizeGuide" data-dk-open="dkSizeGuide">Size guide</a><?php endif; ?>
                        </div>
                        <div class="<?php echo $r['chips'] ? 'dk-pp-sizes' : 'dk-pp-choices'; ?>" role="group" aria-labelledby="dkOpt<?php echo (int) $i; ?>">
                            <?php foreach ($r['opts'] as $o) :
                                $sel  = $o['in'] && strtolower($r['default']) === strtolower($o['slug']);
                                $name = $r['chips'] ? strtoupper($o['label']) : $o['label'];
                                $sum  = $fixed ? '' : ($r['chips'] ? 'Size ' . $name : $name); ?>
                            <button type="button" class="<?php echo $r['chips'] ? 'dk-pp-size' : 'dk-pp-choice'; ?><?php echo $o['in'] ? '' : ' is-out'; ?><?php echo $sel ? ' selected' : ''; ?>" data-value="<?php echo esc_attr($o['slug']); ?>" data-label="<?php echo esc_attr($name); ?>" data-sum="<?php echo esc_attr($sum); ?>" aria-pressed="<?php echo $sel ? 'true' : 'false'; ?>"<?php echo $o['in'] ? '' : ' aria-disabled="true" title="Sold out"'; ?>><?php echo esc_html($name); ?><?php if ($r['prices']) : ?><b><?php echo esc_html($tk($o['price'])); ?></b><?php endif; ?></button>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="<?php echo esc_attr($r['key']); ?>" value="" />
                    </div>
                    <?php endforeach; ?>

                    <?php if (!empty($picks['body'])) : ?>
                    <div class="dk-pp-opt" data-pick="body" data-label="Body size">
                        <div class="dk-pp-opthead">
                            <span class="dk-pp-label" id="dkOptBody">Body size</span>
                            <span class="dk-pp-opthint">Chest, inches<?php if ($has_guide) : ?> · <a class="dk-pp-guide-link" href="#dkSizeGuide" data-dk-open="dkSizeGuide">Size guide</a><?php endif; ?></span>
                        </div>
                        <div class="dk-pp-sizes dk-pp-body" role="group" aria-labelledby="dkOptBody">
                            <?php foreach ($picks['body'] as $t) : ?>
                            <button type="button" class="dk-pp-size" data-value="<?php echo esc_attr($t->slug); ?>" data-label="<?php echo esc_attr($t->name); ?>" data-sum="<?php echo esc_attr('Body ' . $t->name); ?>" aria-pressed="false"><?php echo esc_html($t->name); ?></button>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="dk_body" value="" />
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($picks['pant'])) : ?>
                    <div class="dk-pp-opt" data-pick="pant" data-label="Pant size"<?php echo $is_variable ? ' hidden' : ''; ?>>
                        <div class="dk-pp-opthead">
                            <span class="dk-pp-label" id="dkOptPant">Pant size</span>
                            <span class="dk-pp-opthint">Waist, inches</span>
                        </div>
                        <div class="dk-pp-sizes dk-pp-pants" role="group" aria-labelledby="dkOptPant">
                            <?php foreach ($picks['pant'] as $t) : ?>
                            <button type="button" class="dk-pp-size dk-pp-pant" data-value="<?php echo esc_attr($t->slug); ?>" data-label="<?php echo esc_attr($t->name); ?>" data-sum="<?php echo esc_attr('Pant ' . $t->name); ?>" aria-pressed="false"><?php echo esc_html($t->name); ?><?php if ($t->description) : ?><small><?php echo esc_html($t->description); ?></small><?php endif; ?></button>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="dk_pant" value="" />
                    </div>
                    <?php endif; ?>

                    <?php if ($has_opts) : ?><p class="dk-pp-msg" id="dkVarMsg" aria-live="polite"></p><?php endif; ?>

                    <div class="dk-pp-row">
                        <div class="dk-pp-qty">
                            <button type="button" class="dk-qty-minus" aria-label="One less">&minus;</button>
                            <input type="number" name="quantity" value="1" min="1" id="dkQtyInput" aria-label="Quantity" />
                            <button type="button" class="dk-qty-plus" aria-label="One more">+</button>
                        </div>
                        <button type="submit" class="dk-pp-atc single_add_to_cart_button" id="dkAtcBtn"<?php echo $has_opts ? ' disabled' : ''; ?>><?php echo $has_opts ? 'Select a size' : 'Add to cart'; ?></button>
                        <?php echo dk_wl_button($product, false, 'is-big'); // Wishlist (Day 11) ?>
                    </div>
                    <input type="hidden" name="add-to-cart" value="<?php echo absint($pid); ?>" />
                    <?php if ($is_variable) : ?>
                    <input type="hidden" name="product_id" value="<?php echo absint($pid); ?>" />
                    <input type="hidden" name="variation_id" id="dkVariationId" value="" />
                    <?php endif; ?>
                </form>
            <?php endif; ?>
            </div>

            <!-- Delivery, payment, exchange: from her Shop settings (inc/shop-settings.php) -->
            <dl class="dk-pp-facts">
                <dt>Delivery</dt>
                <dd><?php echo dk_delivery_html(); // phpcs:ignore ?><?php
                    if ($u = $page_url('delivery-policy')) echo ' · <a href="' . esc_url($u) . '">Delivery policy</a>'; ?></dd>
                <?php if ($pay) : ?>
                <dt>Payment</dt>
                <dd><?php echo esc_html(implode(' or ', $pay)); ?></dd>
                <?php endif; ?>
                <dt>Exchange</dt>
                <dd><?php echo esc_html(dk_exchange('full')); ?><?php
                    if ($u = $page_url('return-exchange-policy')) echo ' · <a href="' . esc_url($u) . '">Exchange policy</a>'; ?></dd>
            </dl>

            <div class="dk-pp-more">
                <?php if ($details) : ?>
                <details open>
                    <summary><span>Details</span></summary>
                    <div class="dk-pp-panel"><?php the_content(); ?></div>
                </details>
                <?php endif; ?>

                <?php if ($has_guide) : ?>
                <details id="dkSizeGuide">
                    <summary><span>Size guide</span></summary>
                    <div class="dk-pp-panel">
                        <?php if ($has_top_guide) : ?>
                        <table class="dk-pp-table">
                            <thead><tr><th>Top</th><th>Chest</th><th>Sleeve</th><th>Length</th></tr></thead>
                            <tbody><tr><td>All sizes</td><td><?php echo esc_html($sg_chest ?: '—'); ?></td><td><?php echo esc_html($sg_sleeve ?: '—'); ?></td><td><?php echo esc_html($sg_length ?: '—'); ?></td></tr></tbody>
                        </table>
                        <?php endif; ?>
                        <?php if (!empty($picks['pant'])) : ?>
                        <table class="dk-pp-table">
                            <thead><tr><th>Pant</th><th>Waist</th><th>Length</th></tr></thead>
                            <tbody>
                                <?php foreach ($picks['pant'] as $t) : ?>
                                <tr><td><?php echo esc_html($t->name); ?></td><td><?php echo esc_html($t->description ?: '—'); ?></td><td><?php echo esc_html($sg_pant ?: '—'); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                        <p class="dk-pp-note">Inches. Between two sizes? Take the larger one.</p>
                    </div>
                </details>
                <?php endif; ?>

                <?php
                // Reviews only once a product has some. Guests can't review (WooCommerce: verified
                // owners only, and customers check out without accounts): client to decide.
                if ($product->get_review_count()) : ?>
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
    <a class="dk-pp-bar-btn" href="#dkBuy"><?php echo !dk_shop_open() ? 'Closed for now' : ($product->is_in_stock() ? ($has_opts ? 'Select size' : 'Add to cart') : 'Sold out'); ?></a>
</div>

<?php endwhile;
get_footer();
