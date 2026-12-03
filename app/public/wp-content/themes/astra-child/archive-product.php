<?php
/**
 * Daam Koto — Custom Shop / Archive Template
 */

get_header();
?>

<!-- SHOP HERO BANNER -->
<div class="dk-shop-hero">
    <div class="dk-shop-hero-overlay"></div>
    <div class="dk-shop-hero-content">
        <div class="dk-shop-hero-eyebrow">
            <span class="dk-eyebrow-line"></span>
            <span class="dk-eyebrow-text">Handcrafted since 2020</span>
        </div>
        <h1 class="dk-shop-hero-title">The Collection</h1>
        <p class="dk-shop-hero-sub">Premium handcrafted pieces made for your everyday story.</p>
        <nav class="dk-shop-breadcrumb">
            <a href="<?php echo home_url(); ?>">Home</a>
            <span class="dk-bread-sep">·</span>
            <?php
            if (is_product_category()) {
                $cat = get_queried_object();
                echo '<a href="' . get_permalink(wc_get_page_id('shop')) . '">Shop</a>';
                echo '<span class="dk-bread-sep">·</span>';
                echo '<span>' . esc_html($cat->name) . '</span>';
            } else {
                echo '<span>Shop</span>';
            }
            ?>
        </nav>
    </div>
</div>

<!-- SHOP MAIN -->
<div class="dk-shop-wrap">

    <!-- SIDEBAR FILTERS -->
    <aside class="dk-shop-sidebar">

        <!-- Active filters -->
        <?php if (is_active_sidebar('woocommerce_sidebar')) : ?>
            <?php dynamic_sidebar('woocommerce_sidebar'); ?>
        <?php endif; ?>

        <!-- CATEGORIES FILTER -->
        <div class="dk-filter-block">
            <div class="dk-filter-title">Categories</div>
            <ul class="dk-filter-cats">
                <li>
                    <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>"
                       class="dk-filter-cat-link <?php echo !is_product_category() ? 'active' : ''; ?>">
                        All Products
                        <span class="dk-cat-count"><?php echo wp_count_posts('product')->publish; ?></span>
                    </a>
                </li>
                <?php
                $shop_cats = get_terms(array(
                    'taxonomy'   => 'product_cat',
                    'hide_empty' => false,
                    'exclude'    => array(get_option('default_product_cat')),
                    'orderby'    => 'name',
                ));
                foreach ($shop_cats as $cat) :
                    $is_active = is_product_category($cat->slug);
                    $cat_link  = get_term_link($cat);
                ?>
                <li>
                    <a href="<?php echo esc_url($cat_link); ?>"
                       class="dk-filter-cat-link <?php echo $is_active ? 'active' : ''; ?>">
                        <?php echo esc_html($cat->name); ?>
                        <span class="dk-cat-count"><?php echo $cat->count; ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- PRICE FILTER -->
        <div class="dk-filter-block">
            <div class="dk-filter-title">Price Range</div>
            <div class="dk-price-filter-wrap">
                <?php the_widget('WC_Widget_Price_Filter'); ?>
            </div>
        </div>

        <!-- SIZE FILTER -->
        <div class="dk-filter-block">
            <div class="dk-filter-title">Size</div>
            <div class="dk-size-filter">
                <?php
                $sizes = array('S', 'M', 'L', 'XL', 'XXL');
                $current_size = isset($_GET['filter_pa_size']) ? $_GET['filter_pa_size'] : '';
                foreach ($sizes as $size) :
                    $slug      = strtolower($size);
                    $is_active = ($current_size === $slug);
                    $url       = add_query_arg('filter_pa_size', $slug);
                    if ($is_active) $url = remove_query_arg('filter_pa_size');
                ?>
                <a href="<?php echo esc_url($url); ?>"
                   class="dk-size-filter-btn <?php echo $is_active ? 'active' : ''; ?>">
                    <?php echo esc_html($size); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- CLEAR FILTERS -->
        <?php if (!empty($_GET)) : ?>
        <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-clear-filters">
            Clear all filters ×
        </a>
        <?php endif; ?>

    </aside>

    <!-- PRODUCTS MAIN AREA -->
    <div class="dk-shop-main">

        <!-- TOOLBAR -->
        <div class="dk-shop-toolbar">
            <div class="dk-shop-result-count">
                <?php
                global $wp_query;
                $total = $wp_query->found_posts;
                echo '<span>' . $total . '</span> products found';
                ?>
            </div>
            <div class="dk-shop-sort">
                <?php
                $orderby_options = array(
                    'menu_order' => 'Featured',
                    'date'       => 'Newest',
                    'price'      => 'Price: Low to High',
                    'price-desc' => 'Price: High to Low',
                    'popularity' => 'Best Selling',
                    'rating'     => 'Top Rated',
                );
                $current_order = isset($_GET['orderby']) ? $_GET['orderby'] : 'menu_order';
                ?>
                <select class="dk-sort-select" onchange="window.location='<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>?orderby='+this.value">
                    <?php foreach ($orderby_options as $val => $label) : ?>
                    <option value="<?php echo $val; ?>" <?php selected($current_order, $val); ?>>
                        <?php echo $label; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- PRODUCTS GRID -->
        <?php if (have_posts()) : ?>
        <div class="dk-shop-grid">
            <?php while (have_posts()) : the_post();
                global $product;
                $product     = wc_get_product(get_the_ID());
                $img_url     = get_the_post_thumbnail_url(get_the_ID(), 'woocommerce_single');
                $is_on_sale  = $product->is_on_sale();
                $is_new      = (time() - get_the_date('U')) < (30 * 24 * 60 * 60 * 7);
                $cats        = get_the_terms(get_the_ID(), 'product_cat');
                $cat_name    = '';
                if ($cats && !is_wp_error($cats)) {
                    foreach ($cats as $c) {
                        if ($c->slug !== 'uncategorized') {
                            $cat_name = $c->name;
                            break;
                        }
                    }
                }
            ?>
            <a href="<?php echo esc_url($product->get_permalink()); ?>" class="dk-shop-card">

                <!-- IMAGE -->
                <div class="dk-shop-card-img">
                    <?php if ($is_on_sale) : ?>
                        <span class="dk-shop-badge dk-badge-sale">Sale</span>
                    <?php elseif ($is_new) : ?>
                        <span class="dk-shop-badge dk-badge-new">New</span>
                    <?php endif; ?>

                    <?php if ($img_url) : ?>
                        <img src="<?php echo esc_url($img_url); ?>"
                             alt="<?php echo esc_attr($product->get_name()); ?>"
                             loading="lazy" />
                    <?php else : ?>
                        <div class="dk-shop-card-no-img"></div>
                    <?php endif; ?>

                    <!-- HOVER OVERLAY -->
                    <div class="dk-shop-card-overlay">
                        <span class="dk-shop-card-overlay-btn">View Product</span>
                    </div>
                </div>

                <!-- INFO -->
                <div class="dk-shop-card-info">
                    <?php if ($cat_name) : ?>
                    <div class="dk-shop-card-cat"><?php echo esc_html(strtoupper(html_entity_decode($cat_name, ENT_QUOTES, 'UTF-8'))); ?></div>
                    <?php endif; ?>
                    <div class="dk-shop-card-name"><?php echo esc_html($product->get_name()); ?></div>
                    <div class="dk-shop-card-price">
                        <?php if ($is_on_sale) : ?>
                            <span class="dk-price-current">৳<?php echo number_format($product->get_sale_price(), 0); ?></span>
                            <span class="dk-price-old">৳<?php echo number_format($product->get_regular_price(), 0); ?></span>
                        <?php else : ?>
                            <span class="dk-price-current">৳<?php echo number_format($product->get_price(), 0); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

            </a>
            <?php endwhile; ?>
        </div>

        <!-- PAGINATION -->
        <div class="dk-shop-pagination">
            <?php
            echo paginate_links(array(
                'total'    => $wp_query->max_num_pages,
                'current'  => max(1, get_query_var('paged')),
                'format'   => '?paged=%#%',
                'prev_text'=> '← Prev',
                'next_text'=> 'Next →',
            ));
            ?>
        </div>

        <?php else : ?>
        <div class="dk-shop-empty">
            <div class="dk-shop-empty-icon">✦</div>
            <p>No products found in this category.</p>
            <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-btn-primary">View All Products</a>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- TRUST BANNER -->
<div class="dk-shop-trust">
    <div class="dk-trust-item">
        <div class="dk-trust-icon">✦</div>
        <div class="dk-trust-text">
            <div class="dk-trust-label">Nationwide Delivery</div>
            <div class="dk-trust-sub">৳70 Chittagong city · ৳150 outside</div>
        </div>
    </div>
    <div class="dk-trust-divider"></div>
    <div class="dk-trust-item">
        <div class="dk-trust-icon">✦</div>
        <div class="dk-trust-text">
            <div class="dk-trust-label">Secure Payment</div>
            <div class="dk-trust-sub">bKash, Nagad & Cash on Delivery</div>
        </div>
    </div>
    <div class="dk-trust-divider"></div>
    <div class="dk-trust-item">
        <div class="dk-trust-icon">✦</div>
        <div class="dk-trust-text">
            <div class="dk-trust-label">Easy Returns</div>
            <div class="dk-trust-sub">3-day return policy on all orders</div>
        </div>
    </div>
    <div class="dk-trust-divider"></div>
    <div class="dk-trust-item">
        <div class="dk-trust-icon">✦</div>
        <div class="dk-trust-text">
            <div class="dk-trust-label">Handcrafted Quality</div>
            <div class="dk-trust-sub">Made with care in Chittagong</div>
        </div>
    </div>
</div>

<?php
wp_reset_postdata();
get_footer();
?>