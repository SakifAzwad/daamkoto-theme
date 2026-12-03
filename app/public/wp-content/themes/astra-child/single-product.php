<?php
/**
 * Daam Koto — Single Product v5 (clean)
 */
get_header();
while (have_posts()) : the_post();
global $product;
$product = wc_get_product(get_the_ID());

$main_img_id  = $product->get_image_id();
$main_img_url = wp_get_attachment_image_url($main_img_id, 'large');
$gallery_ids  = $product->get_gallery_image_ids();
$all_imgs     = array_merge([$main_img_id], $gallery_ids);

$cats     = get_the_terms(get_the_ID(), 'product_cat');
$cat_name = ''; $cat_link = '';
if ($cats && !is_wp_error($cats)) {
    foreach ($cats as $c) {
        if ($c->slug !== 'uncategorized') {
            $cat_name = $c->name;
            $cat_link = get_term_link($c);
            break;
        }
    }
}

$related_ids  = wc_get_related_products(get_the_ID(), 4);
$is_in_stock  = $product->is_in_stock();
$stock_qty    = $product->get_stock_quantity();
$review_count = $product->get_review_count();
$is_variable  = $product->is_type('variable');

$variation_attrs = $is_variable ? $product->get_variation_attributes() : array();
$variations_data = $is_variable ? $product->get_available_variations() : array();
$has_variations  = $is_variable && !empty($variation_attrs) && !empty($variations_data);
if ($has_variations) {
    $attr_keys      = array_keys($variation_attrs);
    $first_attr     = $attr_keys[0];
    $first_attr_key = 'attribute_' . sanitize_title($first_attr);
    $first_values   = $variation_attrs[$first_attr];
}
?>

<div class="dk-single-wrap">

    <!-- BREADCRUMB -->
    <div class="dk-single-breadcrumb">
        <a href="<?php echo home_url(); ?>">Home</a>
        <span class="dk-bc-sep">·</span>
        <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>">Shop</a>
        <?php if ($cat_name) : ?>
        <span class="dk-bc-sep">·</span>
        <a href="<?php echo esc_url($cat_link); ?>"><?php echo esc_html($cat_name); ?></a>
        <?php endif; ?>
        <span class="dk-bc-sep">·</span>
        <span><?php echo esc_html($product->get_name()); ?></span>
    </div>

    <!-- PRODUCT MAIN -->
    <div class="dk-single-product">

        <!-- GALLERY -->
        <div class="dk-single-gallery">
            <?php if (count($all_imgs) > 1) : ?>
            <div class="dk-thumb-col">
                <?php foreach ($all_imgs as $i => $img_id) :
                    $t = wp_get_attachment_image_url($img_id, 'thumbnail');
                    $f = wp_get_attachment_image_url($img_id, 'large');
                    if (!$t) continue;
                ?>
                <div class="dk-thumb <?php echo $i === 0 ? 'active' : ''; ?>" data-img="<?php echo esc_url($f); ?>">
                    <img src="<?php echo esc_url($t); ?>" alt="" />
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="dk-main-img-wrap" id="dkImgWrap">
                <?php if ($product->is_on_sale()) : ?>
                <span class="dk-single-badge dk-badge-sale">Sale</span>
                <?php endif; ?>
                <div class="dk-main-img" id="dkMainImgContainer">
                    <?php if ($main_img_url) : ?>
                    <img src="<?php echo esc_url($main_img_url); ?>" id="dkMainImgEl" alt="<?php echo esc_attr($product->get_name()); ?>" />
                    <?php endif; ?>
                </div>
                <div class="dk-zoom-hint" id="dkZoomHint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21" stroke-linecap="round"/><line x1="8" y1="11" x2="14" y2="11"/><line x1="11" y1="8" x2="11" y2="14"/></svg>
                    Hover to zoom
                </div>
            </div>
        </div>

        <!-- INFO -->
        <div class="dk-single-info">

            <?php if ($cat_name) : ?>
            <div class="dk-single-cat">
                <a href="<?php echo esc_url($cat_link); ?>"><?php echo esc_html(strtoupper(html_entity_decode($cat_name, ENT_QUOTES, 'UTF-8'))); ?></a>
            </div>
            <?php endif; ?>

            <h1 class="dk-single-title"><?php echo esc_html($product->get_name()); ?></h1>

            <div class="dk-stock-status <?php echo $is_in_stock ? 'in-stock' : 'out-of-stock'; ?>">
                <span class="dk-stock-dot <?php echo $is_in_stock ? '' : 'out'; ?>"></span>
                <?php if ($is_in_stock) : ?>
                    <?php if ($stock_qty && $stock_qty <= 5) : ?>
                        Only <?php echo $stock_qty; ?> left in stock
                    <?php else : ?>
                        In Stock
                    <?php endif; ?>
                <?php else : ?>
                    Out of Stock
                <?php endif; ?>
            </div>

            <div class="dk-single-price" id="dkPriceDisplay">
                <?php echo $product->get_price_html(); ?>
            </div>

            <?php if ($product->get_short_description()) : ?>
            <div class="dk-single-short-desc">
                <?php echo wp_kses_post($product->get_short_description()); ?>
            </div>
            <?php endif; ?>

            <div class="dk-single-divider"></div>

            <?php if (!$is_in_stock) : ?>
            <div class="dk-out-of-stock-msg">This item is currently out of stock. Check back soon!</div>

            <?php elseif ($has_variations) : ?>
            <!-- ===== VARIABLE PRODUCT ===== -->
            <div class="dk-size-selector-wrap">
                <div class="dk-size-selector-label">
                    Select Size
                    <a href="#" class="dk-size-guide-link" onclick="dkSwitchTab('details', true);return false;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="8" width="20" height="8" rx="1"/><line x1="6" y1="8" x2="6" y2="16"/><line x1="10" y1="8" x2="10" y2="16"/><line x1="14" y1="8" x2="14" y2="16"/><line x1="18" y1="8" x2="18" y2="16"/></svg>
                        Size Guide
                    </a>
                </div>
                <div class="dk-size-swatches" data-attr="<?php echo esc_attr($first_attr_key); ?>" id="dkSizeSwatches">
                    <?php foreach ($first_values as $val) : ?>
                    <div class="dk-size-swatch" data-value="<?php echo esc_attr($val); ?>"><?php echo esc_html(strtoupper($val)); ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="dk-variation-msg" id="dkVarMsg">Please select a size to continue</div>
            </div>

            <form class="cart dk-cart-form" method="post" enctype="multipart/form-data"
                  data-product_id="<?php echo absint($product->get_id()); ?>"
                  data-product_variations="<?php echo esc_attr(wp_json_encode($variations_data)); ?>">
                <select name="<?php echo esc_attr($first_attr_key); ?>" id="<?php echo esc_attr($first_attr_key); ?>" style="display:none!important;">
                    <option value="">Choose</option>
                    <?php foreach ($first_values as $val) : ?>
                    <option value="<?php echo esc_attr($val); ?>"><?php echo esc_html($val); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="dk-cart-row">
                    <div class="dk-qty-wrap">
                        <button type="button" class="dk-qty-btn dk-qty-minus">&minus;</button>
                        <input type="number" name="quantity" value="1" min="1" class="dk-qty-input" id="dkQtyInput" />
                        <button type="button" class="dk-qty-btn dk-qty-plus">+</button>
                    </div>
                    <button type="submit" class="dk-atc-btn single_add_to_cart_button" id="dkAtcBtn" disabled>Select a Size</button>
                </div>
                <input type="hidden" name="add-to-cart" value="<?php echo absint($product->get_id()); ?>" />
                <input type="hidden" name="product_id" value="<?php echo absint($product->get_id()); ?>" />
                <input type="hidden" name="variation_id" id="dkVariationId" value="" />
            </form>

            <?php else : ?>
            <!-- ===== SIMPLE PRODUCT ===== -->
            <form class="cart dk-cart-form" method="post" enctype="multipart/form-data">
                <div class="dk-cart-row">
                    <div class="dk-qty-wrap">
                        <button type="button" class="dk-qty-btn dk-qty-minus">&minus;</button>
                        <input type="number" name="quantity" value="1" min="1" class="dk-qty-input" id="dkQtyInput" />
                        <button type="button" class="dk-qty-btn dk-qty-plus">+</button>
                    </div>
                    <button type="submit" name="add-to-cart" value="<?php echo absint($product->get_id()); ?>" class="dk-atc-btn single_add_to_cart_button" id="dkAtcBtn">Add to Cart</button>
                </div>
            </form>
            <?php endif; ?>

            <!-- TRUST -->
            <div class="dk-single-trust">
                <div class="dk-trust-bullet"><span class="dk-trust-icon-amber">&#10022;</span>Delivery &#2547;70 inside Chittagong city, &#2547;150 elsewhere</div>
                <div class="dk-trust-bullet"><span class="dk-trust-icon-amber">&#10022;</span>Secure payment via bKash, Nagad &amp; Cash on Delivery</div>
                <div class="dk-trust-bullet"><span class="dk-trust-icon-amber">&#10022;</span>Easy 3-day exchange policy</div>
                <div class="dk-trust-bullet"><span class="dk-trust-icon-amber">&#10022;</span>Handcrafted with care in Chittagong</div>
            </div>

            <div class="dk-single-divider"></div>

            <div class="dk-single-meta">
                <?php if ($cat_name) : ?>
                <div class="dk-meta-row">
                    <span class="dk-meta-label">Category</span>
                    <a href="<?php echo esc_url($cat_link); ?>" class="dk-meta-val dk-meta-link"><?php echo esc_html($cat_name); ?></a>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- TABS -->
    <div class="dk-single-tabs-wrap">
        <div class="dk-tabs-nav">
            <button class="dk-tab-btn active" data-tab="details">Size Guide</button>
            <button class="dk-tab-btn" data-tab="shipping">Shipping &amp; Returns</button>
            <button class="dk-tab-btn" data-tab="reviews">Customer Reviews <span class="dk-tab-count">(<?php echo $review_count; ?>)</span></button>
        </div>

        <div class="dk-tab-panel active" id="dk-tab-details">
            <div class="dk-tab-content">
                <div class="dk-size-guide">
                    <div class="dk-size-guide-title">Size Guide (inches)</div>
                    <table class="dk-size-table">
                        <thead><tr><th>Size</th><th>Chest</th><th>Waist</th><th>Length</th><th>Sleeve</th></tr></thead>
                        <tbody>
                            <tr><td>S</td><td>36</td><td>30</td><td>42</td><td>22</td></tr>
                            <tr><td>M</td><td>38</td><td>32</td><td>43</td><td>22.5</td></tr>
                            <tr><td>L</td><td>40</td><td>34</td><td>44</td><td>23</td></tr>
                            <tr><td>XL</td><td>42</td><td>36</td><td>45</td><td>23.5</td></tr>
                            <tr><td>XXL</td><td>44</td><td>38</td><td>46</td><td>24</td></tr>
                        </tbody>
                    </table>
                    <p class="dk-size-note">All measurements in inches. If between sizes, size up for a comfortable fit.</p>
                </div>
            </div>
        </div>

        <div class="dk-tab-panel" id="dk-tab-shipping">
            <div class="dk-tab-content">
                <div class="dk-shipping-grid">
                    <div class="dk-shipping-card">
                        <div class="dk-shipping-icon">&#10022;</div>
                        <div class="dk-shipping-title">Inside Chittagong</div>
                        <div class="dk-shipping-desc">1&ndash;3 working days inside Chittagong city. &#2547;70 delivery charge.</div>
                    </div>
                    <div class="dk-shipping-card">
                        <div class="dk-shipping-icon">&#10022;</div>
                        <div class="dk-shipping-title">Outside Chittagong</div>
                        <div class="dk-shipping-desc">3&ndash;7 working days. &#2547;150 delivery charge.</div>
                    </div>
                    <div class="dk-shipping-card">
                        <div class="dk-shipping-icon">&#10022;</div>
                        <div class="dk-shipping-title">Easy Returns</div>
                        <div class="dk-shipping-desc">3-day return or exchange. Item must be unused with original tags.</div>
                    </div>
                    <div class="dk-shipping-card">
                        <div class="dk-shipping-icon">&#10022;</div>
                        <div class="dk-shipping-title">Payment Methods</div>
                        <div class="dk-shipping-desc">bKash, Nagad &amp; Cash on Delivery across Bangladesh.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dk-tab-panel" id="dk-tab-reviews">
            <div class="dk-tab-content">
                <?php if ($review_count > 0) : ?>
                    <?php comments_template(); ?>
                <?php else : ?>
                <div class="dk-no-reviews">
                    <div class="dk-no-reviews-icon">&#10022;</div>
                    <div class="dk-no-reviews-title">No reviews yet</div>
                    <p>Have you tried this piece? Share your story with us!</p>
                    <?php comments_template(); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- RELATED -->
    <?php if (!empty($related_ids)) : ?>
    <div class="dk-related-section">
        <div class="dk-related-head">
            <div class="dk-section-eyebrow">Discover more</div>
            <div class="dk-section-title">You may also <em>like</em></div>
        </div>
        <div class="dk-related-grid">
            <?php foreach ($related_ids as $rid) :
                $rp = wc_get_product($rid);
                if (!$rp) continue;
                $r_img  = get_the_post_thumbnail_url($rid, 'large');
                $r_sale = $rp->is_on_sale();
            ?>
            <a href="<?php echo esc_url($rp->get_permalink()); ?>" class="dk-shop-card">
                <div class="dk-shop-card-img">
                    <span class="dk-shop-badge <?php echo $r_sale ? 'dk-badge-sale' : 'dk-badge-new'; ?>"><?php echo $r_sale ? 'Sale' : 'New'; ?></span>
                    <?php if ($r_img) : ?>
                    <img src="<?php echo esc_url($r_img); ?>" alt="<?php echo esc_attr($rp->get_name()); ?>" loading="lazy" />
                    <?php endif; ?>
                    <div class="dk-shop-card-overlay">
                        <span class="dk-shop-card-overlay-btn">View Product</span>
                    </div>
                </div>
                <div class="dk-shop-card-info">
                    <div class="dk-shop-card-name"><?php echo esc_html($rp->get_name()); ?></div>
                    <div class="dk-shop-card-price">
                        <span class="dk-price-current">&#2547;<?php echo number_format($rp->get_price(), 0); ?></span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- MOBILE STICKY ATC -->
<div class="dk-sticky-atc" id="dkStickyAtc">
    <div class="dk-sticky-info">
        <div class="dk-sticky-name"><?php echo esc_html($product->get_name()); ?></div>
        <div class="dk-sticky-price">&#2547;<?php echo number_format($product->get_price(), 0); ?></div>
    </div>
    <a href="#" class="dk-sticky-atc-btn" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;">Select Size &amp; Buy</a>
</div>

<?php endwhile; get_footer(); ?>