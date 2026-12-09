<?php
/**
 * Daam Koto — Shop, category, tag and product-search pages (Day 4).
 *
 * Head (crumbs, title + count, category tabs, subcategory pills) → filter bar
 * (দাম কতো? price tags, size, sort) → grid → pagination. Styles: assets/shop.css
 * (.dk-sp-*), loaded only here. Filters use WooCommerce's own query args
 * (min_price / max_price, filter_pa_size, orderby), so the main query does the work.
 */

get_header();

global $wp_query;

$dk_term   = (is_product_category() || is_product_tag()) ? get_queried_object() : null;
$dk_is_cat = $dk_term && $dk_term->taxonomy === 'product_cat';
$dk_base   = $dk_term ? get_term_link($dk_term) : get_permalink(wc_get_page_id('shop'));
$dk_found  = (int) $wp_query->found_posts;

// The filters a link keeps (sort, size, price). Search keeps its query too.
$dk_keep = array();
foreach (array('orderby', 'filter_pa_size', 'min_price', 'max_price', 's', 'post_type') as $k) {
    if (isset($_GET[$k]) && $_GET[$k] !== '') {
        $dk_keep[$k] = sanitize_text_field(wp_unslash($_GET[$k]));
    }
}
$dk_has_filters = (bool) array_intersect_key($dk_keep, array_flip(array('filter_pa_size', 'min_price', 'max_price')));
// Switching category keeps size and sort but drops the price band: prices differ per category,
// and a carried-over band (e.g. Under ৳1,000 into Three-piece set) lands on an empty page.
$dk_cat_keep = array_diff_key($dk_keep, array_flip(array('min_price', 'max_price')));

// Title
if (is_search()) {
    $dk_title = sprintf('Search: %s', get_search_query());
} elseif ($dk_term) {
    $dk_title = html_entity_decode($dk_term->name, ENT_QUOTES, 'UTF-8');
} else {
    $dk_title = 'All clothes';
}

// Category tabs: top-level categories that have products (counting their subcategories).
$dk_top = array_filter(
    get_terms(array(
        'taxonomy'   => 'product_cat',
        'parent'     => 0,
        'hide_empty' => false,
        'exclude'    => array((int) get_option('default_product_cat')),
    )) ?: array(),
    function ($t) use ($dk_term) {
        return dk_sp_cat_count($t->term_id) > 0 || ($dk_term && $dk_term->term_id === $t->term_id);
    }
);

// Which top-level tab is current, and which pills sit under it.
$dk_parent = null;
if ($dk_is_cat) {
    $dk_parent = $dk_term->parent ? get_term($dk_term->parent, 'product_cat') : $dk_term;
    while ($dk_parent && $dk_parent->parent) {
        $dk_parent = get_term($dk_parent->parent, 'product_cat');
    }
}
$dk_subs = array();
if ($dk_parent) {
    $dk_subs = array_filter(
        get_terms(array('taxonomy' => 'product_cat', 'parent' => $dk_parent->term_id, 'hide_empty' => false)) ?: array(),
        function ($t) use ($dk_term) {
            return dk_sp_cat_count($t->term_id) > 0 || $dk_term->term_id === $t->term_id;
        }
    );
}
?>

<main class="dk-sp" id="dk-shop">

    <header class="dk-sp-head">
        <nav class="dk-sp-crumbs" aria-label="Breadcrumb">
            <a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span>
            <?php if ($dk_term || is_search()) : ?>
                <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>">Shop</a>
                <?php if ($dk_is_cat && $dk_term->parent) :
                    $p = get_term($dk_term->parent, 'product_cat'); ?>
                    <span aria-hidden="true">·</span><a href="<?php echo esc_url(get_term_link($p)); ?>"><?php echo esc_html(html_entity_decode($p->name, ENT_QUOTES, 'UTF-8')); ?></a>
                <?php endif; ?>
                <span aria-hidden="true">·</span><span><?php echo esc_html($dk_title); ?></span>
            <?php else : ?>
                <span>Shop</span>
            <?php endif; ?>
        </nav>

        <div class="dk-sp-titlerow">
            <h1 class="dk-sp-title"><?php echo esc_html($dk_title); ?></h1>
            <p class="dk-sp-count"><?php echo esc_html($dk_found === 1 ? '1 piece' : $dk_found . ' pieces'); ?></p>
        </div>
        <?php if ($dk_is_cat && trim($dk_term->description) !== '') : // "A line about it" on her Categories screen ?>
        <p class="dk-sp-desc"><?php echo esc_html(wp_strip_all_tags($dk_term->description)); ?></p>
        <?php endif; ?>

        <?php if ($dk_top) : ?>
        <nav class="dk-sp-cats" aria-label="Categories">
            <a href="<?php echo esc_url(dk_sp_url(get_permalink(wc_get_page_id('shop')), $dk_cat_keep)); ?>"<?php echo (!$dk_term && !is_search()) ? ' aria-current="page"' : ''; ?>>All</a>
            <?php foreach ($dk_top as $t) : ?>
                <a href="<?php echo esc_url(dk_sp_url(get_term_link($t), $dk_cat_keep)); ?>"<?php echo ($dk_parent && $dk_parent->term_id === $t->term_id) ? ' aria-current="page"' : ''; ?>><?php echo esc_html(html_entity_decode($t->name, ENT_QUOTES, 'UTF-8')); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>

        <?php if ($dk_subs) : ?>
        <nav class="dk-sp-subcats" aria-label="<?php echo esc_attr(html_entity_decode($dk_parent->name, ENT_QUOTES, 'UTF-8')); ?>">
            <a href="<?php echo esc_url(dk_sp_url(get_term_link($dk_parent), $dk_cat_keep)); ?>"<?php echo ($dk_term->term_id === $dk_parent->term_id) ? ' aria-current="page"' : ''; ?>>All <?php echo esc_html(strtolower(html_entity_decode($dk_parent->name, ENT_QUOTES, 'UTF-8'))); ?></a>
            <?php foreach ($dk_subs as $t) : ?>
                <a href="<?php echo esc_url(dk_sp_url(get_term_link($t), $dk_cat_keep)); ?>"<?php echo ($dk_term->term_id === $t->term_id) ? ' aria-current="page"' : ''; ?>><?php echo esc_html(html_entity_decode($t->name, ENT_QUOTES, 'UTF-8')); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
    </header>

    <?php
    // ── Filter bar ──
    $dk_bands  = dk_sp_price_bands($dk_term, $dk_keep);
    $dk_sizes  = get_terms(array('taxonomy' => 'pa_size', 'hide_empty' => true)) ?: array(); // custom order; only sizes in use (the real products use Body size, Day 9)
    $dk_size   = isset($dk_keep['filter_pa_size']) ? $dk_keep['filter_pa_size'] : '';
    $dk_order  = isset($dk_keep['orderby']) ? $dk_keep['orderby'] : get_option('woocommerce_default_catalog_orderby', 'date');
    $dk_sorts  = array('date' => 'Newest', 'price' => 'Lowest price', 'price-desc' => 'Highest price');
    ?>
    <div class="dk-sp-bar">
        <?php if ($dk_bands) : ?>
        <div class="dk-sp-price" role="group" aria-label="Price">
            <span class="dk-sp-q" lang="bn" aria-hidden="true">দাম কতো?</span>
            <div class="dk-sp-tags">
                <?php foreach ($dk_bands as $b) : ?>
                <a class="dk-sp-tag" href="<?php echo esc_url($b['url']); ?>"<?php echo $b['on'] ? ' aria-current="true"' : ''; ?>>
                    <b><?php echo esc_html($b['label']); ?></b><small><?php echo (int) $b['count']; ?></small>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="dk-sp-tools">
            <?php if ($dk_sizes && !is_wp_error($dk_sizes)) : ?>
            <div class="dk-sp-sizes" role="group" aria-label="Size">
                <span class="dk-sp-label">Size</span>
                <?php foreach ($dk_sizes as $s) :
                    $on   = ($dk_size === $s->slug);
                    $args = $dk_keep;
                    if ($on) {
                        unset($args['filter_pa_size']);
                    } else {
                        $args['filter_pa_size'] = $s->slug;
                    } ?>
                <a href="<?php echo esc_url(dk_sp_url($dk_base, $args)); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>><?php echo esc_html(strtoupper($s->name)); ?></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form class="dk-sp-sort" method="get" action="<?php echo esc_url($dk_base); ?>">
                <label class="dk-sp-label" for="dk-sp-sort">Sort</label>
                <select id="dk-sp-sort" name="orderby" onchange="this.form.submit()">
                    <?php foreach ($dk_sorts as $val => $label) : ?>
                    <option value="<?php echo esc_attr($val); ?>" <?php selected($dk_order, $val); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php foreach ($dk_keep as $k => $v) :
                    if ($k === 'orderby') continue; ?>
                <input type="hidden" name="<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($v); ?>">
                <?php endforeach; ?>
                <noscript><button type="submit">Sort</button></noscript>
            </form>
        </div>
    </div>

    <?php if ($dk_has_filters) : ?>
    <p class="dk-sp-active">
        Filtered<?php
        if (isset($dk_keep['filter_pa_size'])) echo ' · size ' . esc_html(strtoupper($dk_keep['filter_pa_size']));
        foreach ($dk_bands as $b) if ($b['on']) echo ' · ' . esc_html($b['label']);
        ?><a href="<?php echo esc_url(dk_sp_url($dk_base, array_diff_key($dk_keep, array_flip(array('filter_pa_size', 'min_price', 'max_price'))))); ?>">Clear filters</a>
    </p>
    <?php endif; ?>

    <?php if (have_posts()) : ?>
    <ul class="dk-sp-grid">
        <?php while (have_posts()) : the_post();
            $product = wc_get_product(get_the_ID());
            if (!$product) continue;
            echo dk_sp_card($product); // escaped inside
        endwhile; ?>
    </ul>

    <?php
    $dk_links = paginate_links(array(
        'base'      => str_replace(999999999, '%#%', esc_url(get_pagenum_link(999999999))),
        'format'    => '',
        'current'   => max(1, get_query_var('paged')),
        'total'     => $wp_query->max_num_pages,
        'prev_text' => 'Previous',
        'next_text' => 'Next',
        'mid_size'  => 1,
    ));
    if ($dk_links) : ?>
    <nav class="dk-sp-pages" aria-label="Pages"><?php echo $dk_links; ?></nav>
    <?php endif; ?>

    <?php else : ?>
    <div class="dk-sp-empty">
        <?php if ($dk_has_filters) : ?>
            <h2>Nothing matches these filters</h2>
            <p>Try another size or price, or clear the filters.</p>
            <a href="<?php echo esc_url(dk_sp_url($dk_base, array_diff_key($dk_keep, array_flip(array('filter_pa_size', 'min_price', 'max_price'))))); ?>">Clear filters</a>
        <?php else : ?>
            <h2>Nothing here yet</h2>
            <p>New pieces arrive every week. Meanwhile:</p>
            <?php foreach ($dk_top as $t) :
                if ($dk_term && $t->term_id === $dk_term->term_id) continue; ?>
            <a href="<?php echo esc_url(get_term_link($t)); ?>"><?php echo esc_html(html_entity_decode($t->name, ENT_QUOTES, 'UTF-8')); ?></a>
            <?php endforeach; ?>
            <a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>">All clothes</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</main>

<?php
wp_reset_postdata();
get_footer();
