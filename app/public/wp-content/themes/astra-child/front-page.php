<?php
/**
 * Template Name: Daam Koto Homepage
 * The front page template.
 *
 * Hero idea: the brand's name is the question ("দাম কতো?" = "what's the price?"),
 * and the hero answers it with the price of the piece on screen. The price and
 * name change with each slide (assets/slider.js, "HERO SLIDER").
 * Styles: assets/home.css (front page only).
 */
get_header();

$dk_shop_url = get_permalink(wc_get_page_id('shop'));

// Up to 5 newest products that have a price and an image.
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
$dk_first = $dk_hero ? $dk_hero[0] : null;
?>

<!-- ANNOUNCEMENT BAR -->
<div class="dk-announcement-bar">
    Delivery across Bangladesh: ৳70 inside Chittagong city, ৳150 elsewhere
</div>

<!-- HERO: the question and its answer -->
<section class="dk-qa" id="dkHero">
    <div class="dk-qa-q">
        <h1 class="dk-qa-question" lang="bn">দাম কতো?</h1>
    </div>

    <div class="dk-qa-a" id="dkHeroAnswer">
        <?php if ($dk_first) : ?>
        <p class="dk-qa-price" id="dkHeroPrice"><?php echo esc_html($dk_first['price']); ?></p>
        <a class="dk-qa-name" id="dkHeroName" href="<?php echo esc_url($dk_first['link']); ?>"><?php echo esc_html($dk_first['name']); ?></a>
        <?php endif; ?>

        <div class="dk-qa-actions">
            <a class="dk-qa-btn" href="<?php echo esc_url($dk_shop_url); ?>">Shop the collection</a>
        </div>

        <?php if (count($dk_hero) > 1) : ?>
        <div class="dk-qa-dots" aria-label="Featured pieces">
            <?php foreach ($dk_hero as $i => $item) : ?>
            <button type="button" class="dk-qa-dot<?php echo $i === 0 ? ' active' : ''; ?>" data-index="<?php echo $i; ?>"
                    aria-label="<?php echo esc_attr('Show ' . $item['name']); ?>"<?php echo $i === 0 ? ' aria-current="true"' : ''; ?>></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="dk-qa-media">
        <?php foreach ($dk_hero as $i => $item) : ?>
        <a class="dk-qa-slide<?php echo $i === 0 ? ' active' : ''; ?>" href="<?php echo esc_url($item['link']); ?>"
           data-name="<?php echo esc_attr($item['name']); ?>"
           data-price="<?php echo esc_attr($item['price']); ?>"
           data-link="<?php echo esc_url($item['link']); ?>"
           <?php echo $i === 0 ? '' : 'tabindex="-1" aria-hidden="true"'; ?>>
            <img src="<?php echo esc_url($item['img']); ?>" alt="<?php echo esc_attr($item['name']); ?>"
                 <?php echo $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?> />
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- CATEGORIES -->
<section class="dk-section">
    <div class="dk-section-head">
        <div>
            <h2 class="dk-section-title">Shop by category</h2>
        </div>
        <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-view-all">All products</a>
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
            <h2 class="dk-section-title">New arrivals</h2>
        </div>
        <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-view-all">View all</a>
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

<!-- TAGLINE BAND -->
<section class="dk-band">
    <p class="dk-band-line">Style for every woman.<br>Price for every pocket.</p>
    <p class="dk-band-sub">
        Cut, stitched and finished in Chittagong since 2020.
        <a href="<?php echo esc_url(get_permalink(get_page_by_path('about-us'))); ?>">Read our story</a>
    </p>
</section>

<!-- CUSTOMER WORDS
     PLACEHOLDER (Dec 2026): invented quotes for the client demo only.
     Replace with real customer messages (with permission) before launch, or remove. -->
<section class="dk-section">
    <div class="dk-section-head">
        <h2 class="dk-section-title">What customers say</h2>
    </div>
    <div class="dk-quotes">
        <figure class="dk-quote">
            <blockquote>The fabric feels premium and the fit is perfect. It arrived beautifully packed.</blockquote>
            <figcaption>Riya, Chittagong</figcaption>
        </figure>
        <figure class="dk-quote">
            <blockquote>The prices are so reasonable, and the clothes look exactly like the photos.</blockquote>
            <figcaption>Nusrat, Dhaka</figcaption>
        </figure>
        <figure class="dk-quote">
            <blockquote>The embroidery on my dress is even better in person.</blockquote>
            <figcaption>Sumaiya, Sylhet</figcaption>
        </figure>
    </div>
</section>

<!-- PACKAGING -->
<section class="dk-wrap">
    <div class="dk-wrap-media">
        <?php /* PLACEHOLDER: replace this panel with a real photo of the packaging:
                 <img src="..." alt="A Daam Koto order wrapped in tissue paper with a hang tag" /> */ ?>
        <div class="dk-wrap-seal" aria-hidden="true">
            <span lang="bn">দাম কতো?</span>
        </div>
    </div>
    <div class="dk-wrap-text">
        <h2 class="dk-section-title">Every order arrives wrapped</h2>
        <ul class="dk-wrap-list">
            <li>Folded in tissue paper and sealed with the Daam Koto sticker.</li>
            <li>A hang tag with care instructions on every piece.</li>
            <li>1–3 days inside Chittagong city, 3–7 days anywhere else in Bangladesh.</li>
        </ul>
    </div>
</section>

<?php get_footer(); ?>
