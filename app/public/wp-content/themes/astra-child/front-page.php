<?php
/**
 * Template Name: Daam Koto Homepage
 * The front page template
 */
get_header();
?>
<!-- ANNOUNCEMENT BAR -->
<div class="dk-announcement-bar">
    Handcrafted for your story &nbsp;✦&nbsp; Delivery across Bangladesh &nbsp;✦&nbsp; Pay with bKash
</div>

<?php
// HERO — left: the brand's question and what the shop is; right: the product
// photo with a paper price tag that answers it. Price, name and link on the tag
// follow the slide (assets/slider.js, "HERO SLIDER"). Styles: assets/home.css.
$dk_hero = array();
foreach (wc_get_products(array('limit' => 8, 'orderby' => 'date', 'order' => 'DESC', 'status' => 'publish')) as $p) {
    $img = get_the_post_thumbnail_url($p->get_id(), 'large');
    if (!$img || $p->get_price() === '') continue;
    $dk_hero[] = array(
        'name'  => $p->get_name(),
        'price' => '৳' . number_format((float) $p->get_price(), 0),
        'link'  => $p->get_permalink(),
        'img'   => $img,
    );
    if (count($dk_hero) === 5) break;
}
$dk_first    = $dk_hero ? $dk_hero[0] : null;
$dk_shop_url = get_permalink(wc_get_page_id('shop'));
?>
<section class="dk-hh" id="dkHero">
    <div class="dk-hh-text">
        <h1 class="dk-hh-bn" lang="bn">দাম কতো?</h1>
        <p class="dk-hh-head">Handmade clothes,<br>honest prices.</p>
        <p class="dk-hh-sub">Kurtis, three-pieces, co-ords and dupattas, cut and stitched in Chittagong and delivered anywhere in Bangladesh.</p>
        <div class="dk-hh-actions">
            <a class="dk-hh-btn" href="<?php echo esc_url($dk_shop_url); ?>">Shop the collection</a>
            <a class="dk-hh-link" href="<?php echo esc_url($dk_shop_url); ?>?orderby=date">New arrivals</a>
        </div>
        <p class="dk-hh-note">Cash on delivery across Bangladesh. Exchange within 3 days.</p>
    </div>

    <div class="dk-hh-media">
        <?php foreach ($dk_hero as $i => $item) : ?>
        <div class="dk-hh-slide<?php echo $i === 0 ? ' active' : ''; ?>"
             data-name="<?php echo esc_attr($item['name']); ?>"
             data-price="<?php echo esc_attr($item['price']); ?>"
             data-link="<?php echo esc_url($item['link']); ?>">
            <img src="<?php echo esc_url($item['img']); ?>" alt="<?php echo esc_attr($item['name']); ?>"
                 <?php echo $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?> />
        </div>
        <?php endforeach; ?>

        <?php if ($dk_first) : ?>
        <a class="dk-hh-tag" id="dkHeroTag" href="<?php echo esc_url($dk_first['link']); ?>">
            <span class="dk-hh-tag-label" lang="bn">দাম</span>
            <span class="dk-hh-tag-price" id="dkHeroPrice"><?php echo esc_html($dk_first['price']); ?></span>
            <span class="dk-hh-tag-name" id="dkHeroName"><?php echo esc_html($dk_first['name']); ?></span>
        </a>
        <?php endif; ?>

        <?php if (count($dk_hero) > 1) : ?>
        <div class="dk-hh-dots">
            <?php foreach ($dk_hero as $i => $item) : ?>
            <button type="button" class="dk-hh-dot<?php echo $i === 0 ? ' active' : ''; ?>" data-index="<?php echo $i; ?>"
                    aria-label="<?php echo esc_attr('Show ' . $item['name']); ?>"<?php echo $i === 0 ? ' aria-current="true"' : ''; ?>></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- TICKER -->
<div class="dk-ticker">
    <span class="dk-ticker-inner">
        New Arrivals <span class="dk-acc">✦</span>
        Handcrafted with Love <span class="dk-acc">✦</span>
        bKash Payment <span class="dk-acc">✦</span>
        
        Easy Returns <span class="dk-acc">✦</span>
        দাম কতো? <span class="dk-acc">✦</span>
        Made in Chittagong <span class="dk-acc">✦</span>
        Premium Quality <span class="dk-acc">✦</span>
        New Arrivals <span class="dk-acc">✦</span>
        Handcrafted with Love <span class="dk-acc">✦</span>
        bKash Payment <span class="dk-acc">✦</span>
        
        Easy Returns <span class="dk-acc">✦</span>
        দাম কতো? <span class="dk-acc">✦</span>
        Made in Chittagong <span class="dk-acc">✦</span>
        Premium Quality <span class="dk-acc">✦</span>
    </span>
</div>

<!-- CATEGORIES -->
<section class="dk-section">
    <div class="dk-section-head">
        <div>
            <div class="dk-section-eyebrow">Browse</div>
            <div class="dk-section-title">Shop by <em>category</em></div>
        </div>
        <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-view-all">All products →</a>
    </div>
    <div class="dk-cat-grid">
        <?php
        $categories = get_terms(array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'number'     => 6,
            'exclude'    => array(get_option('default_product_cat')),
        ));
        $cat_classes = array('dk-cat-bg-1', 'dk-cat-bg-2', 'dk-cat-bg-3');
        if (!empty($categories) && !is_wp_error($categories)) :
            foreach ($categories as $i => $cat) :
                $cat_link  = get_term_link($cat);
                $thumbnail = get_term_meta($cat->term_id, 'thumbnail_id', true);
                $img_url   = $thumbnail ? wp_get_attachment_url($thumbnail) : '';
        ?>
        <div class="dk-cat-card <?php echo $cat_classes[$i % 3]; ?>">
            <?php if ($img_url) : ?>
                <img class="dk-cat-img" src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($cat->name); ?>" />
            <?php endif; ?>
            <div class="dk-cat-overlay"></div>
            <a href="<?php echo esc_url($cat_link); ?>" class="dk-cat-label"><?php echo esc_html($cat->name); ?></a>
        </div>
        <?php endforeach; else : ?>
        <div class="dk-cat-card dk-cat-bg-1"><div class="dk-cat-overlay"></div><span class="dk-cat-label">New Arrivals</span></div>
        <div class="dk-cat-card dk-cat-bg-2"><div class="dk-cat-overlay"></div><span class="dk-cat-label">Kurtis</span></div>
        <div class="dk-cat-card dk-cat-bg-3"><div class="dk-cat-overlay"></div><span class="dk-cat-label">On Sale</span></div>
        <?php endif; ?>
    </div>
</section>

<!-- NEW ARRIVALS PRODUCTS -->
<section class="dk-section-alt">
    <div class="dk-section-head">
        <div>
            <div class="dk-section-eyebrow">Just dropped</div>
            <div class="dk-section-title">New <em>arrivals</em></div>
        </div>
        <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-view-all">View all →</a>
    </div>
    <div class="dk-product-grid">
        <?php
        $new_products = wc_get_products(array(
            'limit'   => 4,
            'orderby' => 'date',
            'order'   => 'DESC',
            'status'  => 'publish',
        ));
        if (!empty($new_products)) :
            foreach ($new_products as $product) :
                $is_on_sale = $product->is_on_sale();
                $img_url    = get_the_post_thumbnail_url($product->get_id(), 'woocommerce_single');
        ?>
        <a href="<?php echo esc_url($product->get_permalink()); ?>" class="dk-product-card">
    <div class="dk-product-img">
        <?php if ($is_on_sale) : ?>
            <span class="dk-p-badge dk-badge-sale">Sale</span>
        <?php else : ?>
            <span class="dk-p-badge dk-badge-new">New</span>
        <?php endif; ?>
        <?php if ($img_url) : ?>
            <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($product->get_name()); ?>" loading="lazy" />
        <?php endif; ?>
        <!-- Hover overlay — desktop only -->
        <div class="dk-product-hover-overlay">
            <span class="dk-hover-btn">View Product</span>
        </div>
    </div>
    <div class="dk-product-info">
        <div class="dk-product-name"><?php echo esc_html($product->get_name()); ?></div>
        <div class="dk-price-row">
            <?php if ($is_on_sale) : ?>
                <span class="dk-product-price">৳<?php echo number_format($product->get_sale_price(), 0); ?></span>
                <span class="dk-product-price-old">৳<?php echo number_format($product->get_regular_price(), 0); ?></span>
            <?php else : ?>
                <span class="dk-product-price">৳<?php echo number_format($product->get_price(), 0); ?></span>
            <?php endif; ?>
        </div>
        <?php
        if ($product->is_type('variable')) {
            $attributes = $product->get_variation_attributes();
            if (isset($attributes['attribute_pa_size'])) {
                echo '<div class="dk-size-row">';
                foreach ($attributes['attribute_pa_size'] as $size) {
                    echo '<span class="dk-size-tag">' . strtoupper(esc_html($size)) . '</span>';
                }
                echo '</div>';
            }
        }
        ?>
    </div>
</a>
        <?php endforeach; else : ?>
        <p style="color:#444;font-family:'DM Sans',sans-serif;">No products yet. Add products in WooCommerce to see them here.</p>
        <?php endif; ?>
    </div>
</section>

<!-- STORY STRIP -->
<div class="dk-story-strip">
    <div>
        <div class="dk-story-sup">Our story</div>
        <div class="dk-story-title">Handcrafted for <em>your story.</em><br>Proudly made in Chittagong.</div>
        <div class="dk-story-sub">Every piece made with love and care since 2020.</div>
    </div>
    <div class="dk-stats">
        <div class="dk-stat">
            <div class="dk-stat-num">5K+</div>
            <div class="dk-stat-label">Happy customers</div>
        </div>
        <div class="dk-stat">
            <div class="dk-stat-num">2020</div>
            <div class="dk-stat-label">Est. in CTG</div>
        </div>
        <div class="dk-stat">
            <div class="dk-stat-num">100%</div>
            <div class="dk-stat-label">Local made</div>
        </div>
    </div>
</div>

<!-- CUSTOMER REVIEWS -->
<section class="dk-section">
    <div class="dk-section-head">
        <div>
            <div class="dk-section-eyebrow">What they say</div>
            <div class="dk-section-title">Customer <em>reviews</em></div>
        </div>
    </div>
    <div class="dk-reviews-grid">
        <div class="dk-review-card">
            <div class="dk-stars">★★★★★</div>
            <div class="dk-review-text">The quality is amazing! I ordered a kurti and it arrived beautifully packaged. The fabric feels premium and the fit is perfect.</div>
            <div class="dk-review-author">
                <div class="dk-review-avatar dk-av-1">R</div>
                <div>
                    <div class="dk-review-name">Riya Akter</div>
                    <div class="dk-review-location">Chittagong</div>
                </div>
                <div class="dk-review-verified">✓ Verified</div>
            </div>
        </div>
        <div class="dk-review-card">
            <div class="dk-stars">★★★★★</div>
            <div class="dk-review-text">Absolutely love Daam Koto! The prices are so reasonable and the clothes look exactly like the photos. Delivery was super fast!</div>
            <div class="dk-review-author">
                <div class="dk-review-avatar dk-av-2">N</div>
                <div>
                    <div class="dk-review-name">Nusrat Jahan</div>
                    <div class="dk-review-location">Dhaka</div>
                </div>
                <div class="dk-review-verified">✓ Verified</div>
            </div>
        </div>
        <div class="dk-review-card">
            <div class="dk-stars">★★★★★</div>
            <div class="dk-review-text">Best online clothing shop! The packaging feels like receiving a gift. The embroidery work on my dress is absolutely stunning.</div>
            <div class="dk-review-author">
                <div class="dk-review-avatar dk-av-3">S</div>
                <div>
                    <div class="dk-review-name">Sumaiya Islam</div>
                    <div class="dk-review-location">Sylhet</div>
                </div>
                <div class="dk-review-verified">✓ Verified</div>
            </div>
        </div>
    </div>
</section>

<!-- PACKAGING -->
<section class="dk-section-alt">
    <div>
        <div class="dk-section-eyebrow">The experience</div>
        <div class="dk-section-title">Every order is <em>a gift</em></div>
    </div>
    <div class="dk-pack-grid">
        <div class="dk-pack-card">
            <div class="dk-pack-icon">
                <svg viewBox="0 0 24 24" fill="none"><rect x="2" y="7" width="20" height="15" rx="1" stroke="#fff" stroke-width="1.5"/><path d="M2 7L12 1L22 7" stroke="#fff" stroke-width="1.5" fill="none"/></svg>
            </div>
            <div class="dk-pack-title">Custom Packaging</div>
            <div class="dk-pack-desc">Every order wrapped in our signature tissue paper with the Daam Koto seal.</div>
        </div>
        <div class="dk-pack-card">
            <div class="dk-pack-icon">
                <svg viewBox="0 0 24 24" fill="none"><rect x="4" y="2" width="16" height="20" rx="1" stroke="#fff" stroke-width="1.5"/><line x1="8" y1="8" x2="16" y2="8" stroke="#fff" stroke-width="1"/><line x1="8" y1="12" x2="16" y2="12" stroke="#fff" stroke-width="1"/><line x1="8" y1="16" x2="12" y2="16" stroke="#fff" stroke-width="1"/></svg>
            </div>
            <div class="dk-pack-title">Hang Tag Included</div>
            <div class="dk-pack-desc">Premium black hang tag with care instructions on every single garment.</div>
        </div>
        <div class="dk-pack-card">
            <div class="dk-pack-icon">
                <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="#fff" stroke-width="1.5"/><path d="M8 12L11 15L16 9" stroke="#fff" stroke-width="1.5"/></svg>
            </div>
            <div class="dk-pack-title">Fast Delivery</div>
            <div class="dk-pack-desc">1–3 days inside Chittagong. 3–7 days anywhere in Bangladesh.</div>
        </div>
    </div>
</section>

<!-- BKASH BAR -->
<!-- PAYMENT METHODS STRIP -->
<div class="dk-payment-strip">
    <div class="dk-payment-strip-inner">
        <div class="dk-payment-label">Secure payment via</div>
        <div class="dk-payment-icons">
            <!-- bKash -->
            <div class="dk-pay-icon dk-pay-bkash">
                <svg viewBox="0 0 60 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <text x="0" y="18" font-family="Arial" font-size="14" font-weight="bold" fill="#E2136E">bKash</text>
                </svg>
            </div>
            <!-- Nagad -->
            <div class="dk-pay-icon dk-pay-nagad">
                <svg viewBox="0 0 60 24" fill="none">
                    <text x="0" y="18" font-family="Arial" font-size="14" font-weight="bold" fill="#F26522">Nagad</text>
                </svg>
            </div>
            <!-- COD -->
            <div class="dk-pay-icon dk-pay-cod">
                <svg viewBox="0 0 60 24" fill="none">
                    <text x="0" y="18" font-family="Arial" font-size="13" font-weight="bold" fill="#888">COD</text>
                </svg>
            </div>
            <!-- SSL -->
            <div class="dk-pay-icon dk-pay-ssl">
                <svg viewBox="0 0 80 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="0" y="0" width="80" height="24" rx="2" fill="#1A1714"/>
                    <text x="8" y="17" font-family="Arial" font-size="11" font-weight="bold" fill="#D4891A">SSL</text>
                    <text x="32" y="17" font-family="Arial" font-size="11" fill="#888">Secured</text>
                </svg>
            </div>
        </div>
        <div class="dk-payment-divider"></div>
        <div class="dk-payment-checkout-note">
            All transactions are encrypted and secure
        </div>
    </div>
</div>

<?php get_footer(); ?>
