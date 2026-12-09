<?php
/**
 * Template Name: Daam Koto Homepage
 * The front page template
 */
get_header();
?>
<?php
// HERO — left: the brand's question and what the shop is; right: the product
// photo with a paper price tag that answers it. Price, name and link on the tag
// follow the slide (assets/slider.js, "HERO SLIDER"). Styles: assets/home.css.
$dk_hero = array();
foreach (wc_get_products(array('limit' => 16, 'orderby' => 'date', 'order' => 'DESC', 'status' => 'publish')) as $p) {
    $img = get_the_post_thumbnail_url($p->get_id(), 'large');
    if (!$img || $p->get_price() === '' || !$p->is_in_stock()) continue;
    // Photos only: the tailor's-sketch placeholders (scripts/day04-shop-data.php) stay out of the hero.
    if (get_post_meta($p->get_image_id(), '_dk_sketch', true)) continue;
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
        <h1 class="dk-hh-bn" lang="bn">
            <img src="<?php echo esc_url( dk_brand_url( 'wordmark-amber.png' ) ); ?>" width="1251" height="240" alt="দাম কতো?" />
        </h1>
        <p class="dk-hh-head">Handmade clothes,<br>honest prices.</p>
        <p class="dk-hh-sub">Three-pieces, kurtis, co-ords, sarees and homewear, made in Chittagong and delivered anywhere in Bangladesh.</p>
        <div class="dk-hh-actions">
            <a class="dk-hh-btn" href="<?php echo esc_url($dk_shop_url); ?>">Shop the collection</a>
            <a class="dk-hh-link" href="<?php echo esc_url($dk_shop_url); ?>?orderby=date">New arrivals</a>
        </div>
        <p class="dk-hh-note">Cash on delivery across Bangladesh. <?php echo esc_html(dk_exchange('home')); ?></p>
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
<div class="dk-ticker" aria-hidden="true">
    <span class="dk-ticker-inner">
        New arrivals every week <span class="dk-acc">✦</span>
        Handmade in Chittagong <span class="dk-acc">✦</span>
        দাম কতো? <span class="dk-acc">✦</span>
        Cash on delivery <span class="dk-acc">✦</span>
        Easy exchange <span class="dk-acc">✦</span>
        Delivery across Bangladesh <span class="dk-acc">✦</span>
        New arrivals every week <span class="dk-acc">✦</span>
        Handmade in Chittagong <span class="dk-acc">✦</span>
        দাম কতো? <span class="dk-acc">✦</span>
        Cash on delivery <span class="dk-acc">✦</span>
        Easy exchange <span class="dk-acc">✦</span>
        Delivery across Bangladesh <span class="dk-acc">✦</span>
    </span>
</div>

<!-- CATEGORIES: portrait tiles (3:4) so the clothes show, name under the photo.
     Six in a row on desktop, three on tablet, a swipeable row on phones. -->
<section class="dk-section">
    <div class="dk-section-head">
        <div>
            <div class="dk-section-eyebrow">Browse</div>
            <div class="dk-section-title">Shop by category</div>
        </div>
        <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-view-all">All products →</a>
    </div>
    <?php
    $categories = get_terms(array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'parent'     => 0, // top-level only (Ethnic, Fusion, Saree, Homewear); WooCommerce's custom order
        'number'     => 6,
        'exclude'    => array(get_option('default_product_cat')),
    ));
    if (!empty($categories) && !is_wp_error($categories)) : ?>
    <ul class="dk-cats">
        <?php foreach ($categories as $cat) :
            $thumbnail = get_term_meta($cat->term_id, 'thumbnail_id', true);
            $img_url   = $thumbnail ? wp_get_attachment_url($thumbnail) : '';
        ?>
        <li>
            <a class="dk-cats-item" href="<?php echo esc_url(get_term_link($cat)); ?>">
                <span class="dk-cats-img">
                    <?php if ($img_url) : ?>
                    <img src="<?php echo esc_url($img_url); ?>" alt="" loading="lazy" />
                    <?php endif; ?>
                </span>
                <span class="dk-cats-name"><?php echo esc_html(html_entity_decode($cat->name, ENT_QUOTES, 'UTF-8')); ?></span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<!-- NEW ARRIVALS PRODUCTS -->
<section class="dk-section-alt">
    <div class="dk-section-head">
        <div>
            <div class="dk-section-eyebrow">Just dropped</div>
            <div class="dk-section-title">New arrivals</div>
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
                // "New" only for products added in the last 30 days.
                $created    = $product->get_date_created();
                $is_new     = $created && (time() - $created->getTimestamp()) < 30 * DAY_IN_SECONDS;
        ?>
        <div class="dk-wl-wrap"><?php echo dk_wl_button($product); // Wishlist heart (Day 11), outside the link ?>
        <a href="<?php echo esc_url($product->get_permalink()); ?>" class="dk-product-card">
    <div class="dk-product-img">
        <?php if ($is_on_sale) : ?>
            <span class="dk-p-badge dk-badge-sale">Sale</span>
        <?php elseif ($is_new) : ?>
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
            <?php
            // Variable products keep their prices on the variations: get_sale_price() on the
            // parent is '' (a fatal error in number_format() on PHP 8). Use the lowest price.
            $dk_now = (float) $product->get_price();
            $dk_reg = $product->is_type('variable') ? (float) $product->get_variation_regular_price('min') : (float) $product->get_regular_price();
            ?>
            <?php if ($is_on_sale && $dk_reg > $dk_now) : ?>
                <span class="dk-product-price">৳<?php echo number_format($dk_now, 0); ?></span>
                <span class="dk-product-price-old">৳<?php echo number_format($dk_reg, 0); ?></span>
            <?php else : ?>
                <span class="dk-product-price">৳<?php echo number_format($dk_now, 0); ?></span>
            <?php endif; ?>
        </div>
        <?php
        // One quiet line: "Sizes S–XXL" (dk_size_range() in functions.php).
        $range = dk_size_range($product);
        if ($range) {
            echo '<div class="dk-size-range">Sizes ' . esc_html($range) . '</div>';
        }
        ?>
    </div>
</a></div>
        <?php endforeach; else : ?>
        <p style="color:var(--dk-text-dim);font-family:'DM Sans',sans-serif;">No products yet. Add products in WooCommerce to see them here.</p>
        <?php endif; ?>
    </div>
</section>

<!-- STORY: the shop's own business card (amber, stitched border, black
     sewing machine), as printed and handed out since 2020. -->
<section class="dk-card-band">
    <div class="dk-card-band-inner">
        <img class="dk-card-band-machine" src="<?php echo esc_url( dk_brand_url( 'machine-black.png' ) ); ?>"
             width="667" height="400" alt="" loading="lazy" />
        <div class="dk-card-band-text">
            <div class="dk-card-band-sup">Our story</div>
            <div class="dk-card-band-title">Handcrafted for your story.<br>Proudly made in Chittagong.</div>
            <div class="dk-card-band-sub">Every piece cut and stitched with care since 2020.</div>
        </div>
        <div class="dk-card-band-stats">
            <div><span class="dk-card-band-num">2020</span><span class="dk-card-band-label">Started in Chittagong</span></div>
            <div><span class="dk-card-band-num">64</span><span class="dk-card-band-label">Districts we deliver to</span></div>
            <div><span class="dk-card-band-num">COD</span><span class="dk-card-band-label">Pay when it arrives</span></div>
        </div>
    </div>
</section>

<!-- CUSTOMER MESSAGES
     PLACEHOLDER (Dec 2026): invented messages for the client demo only.
     Replace with real customer messages (with permission) before launch.
     Styled as a short chat: the customer's message, then the shop's reply. -->
<section class="dk-section">
    <div class="dk-section-head">
        <div>
            <div class="dk-section-eyebrow">What they say</div>
            <div class="dk-section-title">From our customers</div>
        </div>
    </div>
    <div class="dk-msgs">
        <figure class="dk-msg">
            <blockquote class="dk-msg-in">Apu kurti ta haate pelam. Fabric ta onek soft, size o perfect hoise 😍</blockquote>
            <p class="dk-msg-out">ধন্যবাদ আপু! আবার আসবেন</p>
            <figcaption class="dk-msg-from">Riya, Chittagong</figcaption>
        </figure>
        <figure class="dk-msg">
            <blockquote class="dk-msg-in">Dhaka te 3 diner moddhe peye gelam. Packaging dekhe mone holo gift khulchi!</blockquote>
            <p class="dk-msg-out">Thank you apu!</p>
            <figcaption class="dk-msg-from">Nusrat, Dhaka</figcaption>
        </figure>
        <figure class="dk-msg">
            <blockquote class="dk-msg-in">The embroidery is even prettier in person. Ordering one more for my sister.</blockquote>
            <p class="dk-msg-out">We'll pack it with love</p>
            <figcaption class="dk-msg-from">Sumaiya, Sylhet</figcaption>
        </figure>
    </div>
</section>

<!-- PACKAGING: three paper tags on a line (the hero's price tag, again) -->
<section class="dk-section-alt dk-tags-sec">
    <div>
        <div class="dk-section-eyebrow">The experience</div>
        <div class="dk-section-title">Every order is a gift</div>
    </div>
    <ul class="dk-tags">
        <li class="dk-tags-item">
            <span class="dk-tags-bn" lang="bn">মোড়ক</span>
            <span class="dk-tags-title">Custom packaging</span>
            <span class="dk-tags-desc">Wrapped in our signature tissue paper with the Daam Koto seal.</span>
        </li>
        <li class="dk-tags-item">
            <span class="dk-tags-bn" lang="bn">ট্যাগ</span>
            <span class="dk-tags-title">Hang tag included</span>
            <span class="dk-tags-desc">A black hang tag with care instructions on every garment.</span>
        </li>
        <li class="dk-tags-item">
            <span class="dk-tags-bn" lang="bn">ডেলিভারি</span>
            <span class="dk-tags-title">Delivered to your door</span>
            <span class="dk-tags-desc"><?php echo esc_html(dk_delivery_text('days')); ?></span>
        </li>
    </ul>
</section>

<?php get_footer(); ?>
