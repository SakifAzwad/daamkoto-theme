<?php
/**
 * Daam Koto — her Categories (Day 13, part 5). Loaded by functions.php, after inc/shop-promos.php.
 *
 * WooCommerce's own product categories (product_cat) underneath; one admin page, dk-cats, in the look of
 * her other screens (assets/admin.css .dk-cg-*, assets/admin.js section 5). Everything WordPress's
 * Products → Categories screen does, in plain words:
 *   list        main categories in her order (↑ ↓ = WooCommerce's "order" term meta, the order of the home
 *               page tiles, the shop tabs and the search panel), picture, pieces in the shop, sub-categories
 *               as chips, + Sub-category, Edit.
 *   &edit=ID    the panel: name, where it goes (main category / inside a main one: two levels, like the
 *   &edit=new   product form), picture (main categories only: the home tile), a line about it (the term
 *   [&parent=]  description, shown under the title on its shop page), web address (slug), its
 *               sub-categories in order, See its pieces / View in the shop, Delete.
 *   Delete      asks where its pieces and sub-categories go; promo codes and the announcement link that
 *               pointed at it follow (a code for it alone with nowhere to go is turned off, never widened
 *               to the whole order).
 * "Uncategorized" (WooCommerce's default category) stays hidden and can't be changed here.
 * Not here, on purpose: WooCommerce's "Display type" (her shop page is our own template and ignores it).
 * Her account is sent here from wp-admin's own category screens.
 */

defined('ABSPATH') || exit;

/* ────────────────────────────── Reading ────────────────────────────── */

function dk_cat_url($args = array()) {
    return dk_admin_page_url('dk-cats', $args);
}

function dk_cat_default() {
    return (int) get_option('default_product_cat');
}

function dk_cat_name($t) {
    return html_entity_decode($t->name, ENT_QUOTES, 'UTF-8');
}

// A parent's categories (0 = main ones) in her order: WooCommerce sorts product_cat by its "order" meta.
function dk_cat_kids($parent) {
    $t = get_terms(array('taxonomy' => 'product_cat', 'parent' => (int) $parent, 'hide_empty' => false, 'exclude' => array(dk_cat_default())));
    return is_wp_error($t) ? array() : array_values($t);
}

// A category she can change: exists, is a product category, isn't Uncategorized.
function dk_cat_get($id) {
    $id = (int) $id;
    if (!$id || $id === dk_cat_default()) return null;
    $t = get_term($id, 'product_cat');
    return $t && !is_wp_error($t) ? $t : null;
}

// The home tile picture: hers, else the newest piece in it (sub-categories too), else ''.
function dk_cat_picture($term_id, $size = 'full') {
    $thumb = (int) get_term_meta($term_id, 'thumbnail_id', true);
    if ($thumb) {
        $url = $size === 'full' ? wp_get_attachment_url($thumb) : wp_get_attachment_image_url($thumb, $size);
        if ($url) return $url;
    }
    $t = get_term($term_id, 'product_cat');
    if (!$t || is_wp_error($t)) return '';
    $p = wc_get_products(array('category' => array($t->slug), 'limit' => 1, 'status' => 'publish', 'visibility' => 'catalog', 'orderby' => 'date', 'order' => 'DESC'));
    if (!$p || !$p[0]->get_image_id()) return '';
    return (string) wp_get_attachment_image_url($p[0]->get_image_id(), $size === 'full' ? 'woocommerce_single' : $size);
}

function dk_cat_pieces($n) {
    return $n === 1 ? '1 piece' : $n . ' pieces';
}

// Promo codes that are for this category.
function dk_cat_promos($id) {
    $out = array();
    foreach (get_posts(array('post_type' => 'shop_coupon', 'post_status' => array('publish', 'draft'), 'posts_per_page' => -1, 'fields' => 'ids')) as $cid) {
        $c = new WC_Coupon($cid);
        if (in_array((int) $id, array_map('intval', $c->get_product_categories()), true)) $out[] = $c;
    }
    return $out;
}

/* ────────────────────────────── Menu ────────────────────────────── */

add_action('admin_menu', function () {
    if (dk_admin_trimmed()) {
        $hook = add_menu_page('Categories', 'Categories', 'manage_product_terms', 'dk-cats', 'dk_cats_page', 'dashicons-category', '3.5');
    } else {
        $hook = add_submenu_page('dk-home', 'Categories', 'Categories', 'manage_product_terms', 'dk-cats', 'dk_cats_page');
    }
    add_action('load-' . $hook, 'dk_cats_load');
}, 12);

// Her account: wp-admin's own category screens open hers instead.
foreach (array('load-edit-tags.php', 'load-term.php') as $dk_hook) {
    add_action($dk_hook, function () {
        if (!dk_admin_trimmed() || ($_GET['taxonomy'] ?? '') !== 'product_cat') return; // phpcs:ignore
        $id = (int) ($_GET['tag_ID'] ?? 0); // phpcs:ignore
        wp_safe_redirect(dk_cat_url(dk_cat_get($id) ? array('edit' => $id) : array()));
        exit;
    });
}

/* ────────────────────────────── Saving ────────────────────────────── */

// After any change: pages that list categories (every page, through the search panel) are refreshed.
function dk_cat_changed() {
    delete_transient('wc_term_counts');
    do_action('litespeed_purge_all');
}

function dk_cat_last_order($parent, $except = 0) {
    $max = 0;
    foreach (dk_cat_kids($parent) as $t) {
        if ((int) $t->term_id !== (int) $except) $max = max($max, (int) get_term_meta($t->term_id, 'order', true));
    }
    return $max + 1;
}

function dk_cats_load() {
    if (!current_user_can('manage_product_terms')) wp_die('Sorry, you can’t change categories.');
    add_action('admin_enqueue_scripts', function () {
        wp_enqueue_media();
        wp_enqueue_script('dk-admin', get_stylesheet_directory_uri() . '/assets/admin.js', array('jquery'), filemtime(get_stylesheet_directory() . '/assets/admin.js'), true);
    }, 20);

    // ↑ ↓ from the list or the panel.
    if (isset($_GET['dk_move'])) { // phpcs:ignore
        check_admin_referer('dk_cat_move');
        if ($t = dk_cat_get($_GET['id'] ?? 0)) { // phpcs:ignore
            $ids = array_map('intval', wp_list_pluck(dk_cat_kids($t->parent), 'term_id'));
            $i   = array_search((int) $t->term_id, $ids, true);
            $j   = $_GET['dk_move'] === 'up' ? $i - 1 : $i + 1; // phpcs:ignore
            if ($i !== false && isset($ids[$j])) {
                list($ids[$i], $ids[$j]) = array($ids[$j], $ids[$i]);
                foreach ($ids as $n => $tid) update_term_meta($tid, 'order', $n + 1);
                dk_cat_changed();
            }
        }
        $back = array();
        if (!empty($_GET['back'])) $back['edit'] = (int) $_GET['back']; // phpcs:ignore
        wp_safe_redirect(dk_cat_url($back) . '#dk-cat-' . (int) ($_GET['id'] ?? 0)); // phpcs:ignore
        exit;
    }

    if (isset($_POST['dk_cat_delete'])) { // phpcs:ignore
        check_admin_referer('dk_cat_delete');
        if (!current_user_can('delete_product_terms')) wp_die('Sorry, you can’t delete categories.');
        $res = dk_cat_delete((int) $_POST['dk_cat_delete'], (int) ($_POST['dk_cat_to'] ?? 0)); // phpcs:ignore
        if (is_wp_error($res)) {
            $GLOBALS['dk_cat_error'] = $res->get_error_message();
            return;
        }
        wp_safe_redirect(dk_cat_url(array_merge(array('msg' => 'deleted'), $res)));
        exit;
    }

    if (isset($_POST['dk_cat'])) { // phpcs:ignore
        check_admin_referer('dk_cat_save');
        $in  = wp_unslash($_POST['dk_cat']); // phpcs:ignore
        $res = dk_cat_save($in);
        if (is_wp_error($res)) {
            $GLOBALS['dk_cat_error'] = $res->get_error_message();
            $GLOBALS['dk_cat_post']  = $in;
            return;
        }
        wp_safe_redirect(dk_cat_url(array('msg' => empty($in['id']) ? 'added' : 'saved', 'id' => $res)) . '#dk-cat-' . $res);
        exit;
    }
}

// Saves the panel. Returns the category's id, or a WP_Error with words for her.
function dk_cat_save($in) {
    $id   = (int) ($in['id'] ?? 0);
    $old  = $id ? dk_cat_get($id) : null;
    if ($id && !$old) return new WP_Error('dk', 'That category is gone. Maybe it was deleted in another window.');
    $name = trim(sanitize_text_field($in['name'] ?? ''));
    if ($name === '') return new WP_Error('dk', 'Give the category a name.');

    $parent = (int) ($in['parent'] ?? 0);
    if ($parent) {
        $p = dk_cat_get($parent);
        if (!$p || $p->parent || $parent === $id) $parent = 0; // only inside a main category: two levels
    }
    if ($old && $parent && dk_cat_kids($id)) {
        return new WP_Error('dk', dk_cat_name($old) . ' has sub-categories, so it has to stay a main category. Move or delete its sub-categories first.');
    }

    $args = array('name' => $name, 'parent' => $parent, 'description' => sanitize_textarea_field($in['desc'] ?? ''));
    $slug = sanitize_title(trim((string) ($in['slug'] ?? '')));
    if ($slug !== '') $args['slug'] = $slug;

    $r = $old ? wp_update_term($id, 'product_cat', $args) : wp_insert_term($name, 'product_cat', $args);
    if (is_wp_error($r)) {
        $code  = $r->get_error_code();
        $where = $parent ? 'inside ' . dk_cat_name(get_term($parent, 'product_cat')) : 'among your main categories';
        if ($code === 'term_exists') return new WP_Error('dk', 'There’s already a category called “' . $name . '” ' . $where . '.');
        if ($code === 'duplicate_term_slug') return new WP_Error('dk', 'Another category already uses the web address “' . urldecode($slug) . '”. Pick a different one, or leave it empty.');
        return new WP_Error('dk', 'It didn’t save: ' . $r->get_error_message());
    }
    $tid = (int) $r['term_id'];

    // New, or moved to another place: it goes last there.
    if (!$old || (int) $old->parent !== $parent) update_term_meta($tid, 'order', dk_cat_last_order($parent, $tid));

    $thumb = (int) ($in['thumb'] ?? 0);
    if ($thumb && wp_attachment_is_image($thumb)) update_term_meta($tid, 'thumbnail_id', $thumb);
    else delete_term_meta($tid, 'thumbnail_id');

    dk_cat_changed();
    return $tid;
}

// Everything that points at category $from points at $dest instead: its own pieces, promo codes for it,
// the announcement bar's link. With no $dest, a code for it alone is turned off, never left on for every
// piece. Returns array(codes moved, codes turned off).
function dk_cat_repoint($from, $dest) {
    $from = (int) $from;
    if ($dest) {
        $pids = get_posts(array('post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'tax_query' => array(array('taxonomy' => 'product_cat', 'terms' => $from, 'include_children' => false)))); // phpcs:ignore
        foreach ($pids as $pid) wp_set_object_terms($pid, array((int) $dest->term_id), 'product_cat', true);
    }
    $moved = $off = 0;
    foreach (dk_cat_promos($from) as $c) {
        $cats = array_values(array_diff(array_map('intval', $c->get_product_categories()), array($from)));
        if ($dest) {
            $cats[] = (int) $dest->term_id;
            $moved++;
        } elseif (!$cats) {
            wp_update_post(array('ID' => $c->get_id(), 'post_status' => 'draft'));
            $off++;
            continue; // kept as it was, so turning it back on doesn't widen it
        }
        $c->set_product_categories(array_unique($cats));
        $c->save();
    }
    $shop = get_option('dk_shop');
    if (is_array($shop) && ($shop['ann_link'] ?? '') === 'cat:' . $from) {
        $shop['ann_link'] = $dest ? 'cat:' . $dest->term_id : 'shop';
        update_option('dk_shop', $shop);
    }
    return array($moved, $off);
}

// Deletes a category; its pieces, sub-categories, promo codes and announcement link go to $to.
// Returns words for the message, or a WP_Error.
function dk_cat_delete($id, $to) {
    $t = dk_cat_get($id);
    if (!$t) return new WP_Error('dk', 'That category is gone already.');
    $kids = dk_cat_kids($id);
    $pids = get_posts(array('post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'tax_query' => array(array('taxonomy' => 'product_cat', 'terms' => $id, 'include_children' => false)))); // phpcs:ignore
    $n    = dk_sp_cat_count($id);

    $dest = $to ? dk_cat_get($to) : null;
    if ($dest && ($dest->term_id === $t->term_id || (int) $dest->parent === (int) $t->term_id || ($kids && $dest->parent))) $dest = null;
    if (($kids || $pids) && !$dest) return new WP_Error('dk', 'Choose where its pieces go first.');

    // Its sub-categories go inside the new place; one with the same name as a sub-category already there
    // joins that one (Top into Top), so there are never two of the same.
    $moved = $off = 0;
    foreach ($kids as $k) {
        $twin = term_exists($k->name, 'product_cat', (int) $dest->term_id);
        $twin = $twin ? dk_cat_get($twin['term_id']) : null;
        if ($twin && (int) $twin->term_id !== (int) $k->term_id) {
            list($m, $o) = dk_cat_repoint($k->term_id, $twin);
            $moved += $m;
            wp_delete_term($k->term_id, 'product_cat');
            continue;
        }
        wp_update_term($k->term_id, 'product_cat', array('parent' => $dest->term_id));
        update_term_meta($k->term_id, 'order', dk_cat_last_order($dest->term_id, $k->term_id));
    }
    list($m, $o) = dk_cat_repoint($id, $dest);
    $moved += $m;
    $off   += $o;

    $name = dk_cat_name($t);
    $r    = wp_delete_term($id, 'product_cat');
    if (is_wp_error($r) || !$r) return new WP_Error('dk', 'It didn’t delete. Try again.');
    if (function_exists('wc_recount_all_terms')) wc_recount_all_terms();
    dk_cat_changed();

    return array_filter(array(
        'name'  => $name,
        'to'    => $dest ? dk_cat_name($dest) : '',
        'n'     => $n,
        'k'     => count($kids),
        'moved' => $moved,
        'off'   => $off,
    ));
}

/* ────────────────────────────── The page ────────────────────────────── */

function dk_cats_msg() {
    $m = sanitize_key($_GET['msg'] ?? ''); // phpcs:ignore
    if (!$m) return;
    if ($m === 'deleted') {
        $g    = function ($k) { return sanitize_text_field(wp_unslash($_GET[$k] ?? '')); }; // phpcs:ignore
        $n    = (int) $g('n');
        $k    = (int) $g('k');
        $what = array();
        if ($n) $what[] = 'its ' . dk_cat_pieces($n);
        if ($k) $what[] = $k === 1 ? '1 sub-category' : $k . ' sub-categories';
        $line = $g('name') . ' is deleted.';
        if ($what && $g('to')) $line .= ' ' . ucfirst(implode(' and ', $what)) . ' ' . ($n + $k === 1 ? 'is' : 'are') . ' now in ' . $g('to') . '.';
        if ((int) $g('moved')) $line .= ((int) $g('moved') === 1 ? ' Its promo code now works on ' : ' Its promo codes now work on ') . $g('to') . '.';
        if ((int) $g('off')) $line .= ' ' . ((int) $g('off') === 1 ? 'Its promo code is' : 'Its promo codes are') . ' turned off.';
        echo '<p class="dk-adm-msg" role="status">' . esc_html($line) . '</p>';
        return;
    }
    $t = dk_cat_get($_GET['id'] ?? 0); // phpcs:ignore
    if (!$t) return;
    $w = array(
        'saved' => dk_cat_name($t) . ' is saved.',
        'added' => dk_cat_name($t) . ' is added. Pick it on “Add a product”.',
    );
    if (isset($w[$m])) echo '<p class="dk-adm-msg" role="status">' . esc_html($w[$m]) . '</p>';
}

function dk_cat_arrow($dir) {
    $d = $dir === 'up' ? 'M6 15l6-6 6 6' : 'M6 9l6 6 6-6';
    return '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="' . $d . '" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

// ↑ n ↓ for one category among its brothers and sisters.
function dk_cat_mover($t, $i, $count, $back = 0) {
    $name = dk_cat_name($t);
    $link = function ($dir) use ($t, $back) {
        return wp_nonce_url(dk_cat_url(array_filter(array('dk_move' => $dir, 'id' => $t->term_id, 'back' => $back))), 'dk_cat_move');
    };
    $out  = '<span class="dk-cg-move">';
    $out .= $i > 0 ? '<a href="' . esc_url($link('up')) . '" aria-label="' . esc_attr('Move ' . $name . ' up') . '">' . dk_cat_arrow('up') . '</a>' : '<span class="is-off">' . dk_cat_arrow('up') . '</span>';
    $out .= '<b>' . ($i + 1) . '</b>';
    $out .= $i < $count - 1 ? '<a href="' . esc_url($link('down')) . '" aria-label="' . esc_attr('Move ' . $name . ' down') . '">' . dk_cat_arrow('down') . '</a>' : '<span class="is-off">' . dk_cat_arrow('down') . '</span>';
    return $out . '</span>';
}

function dk_cats_page() {
    $mains = dk_cat_kids(0);
    $edit  = sanitize_key($_GET['edit'] ?? ''); // phpcs:ignore
    $cur   = $edit && $edit !== 'new' ? dk_cat_get($edit) : null;
    $open  = $cur || $edit === 'new';
    if (!empty($GLOBALS['dk_cat_post'])) $open = true;
    $cur_main = $cur ? ($cur->parent ? (int) $cur->parent : (int) $cur->term_id) : 0;
    $lead = $mains
        ? (count($mains) === 1 ? '1 category.' : count($mains) . ' categories.') . ' This order is the order on your home page and in the shop.' . (count($mains) > 6 ? ' Only the first 6 show on the home page.' : '')
        : 'No categories yet. Add one, like Ethnic or Saree.';
    ?>
    <div class="wrap dk-adm dk-adm-catspage">
        <?php dk_admin_tabs('cats'); ?>
        <div class="dk-adm-headrow">
            <div>
                <h1 class="dk-adm-title">Categories</h1>
                <p class="dk-adm-lead"><?php echo esc_html($lead); ?></p>
            </div>
            <a class="dk-adm-btn is-amber" href="<?php echo esc_url(dk_cat_url(array('edit' => 'new'))); ?>">+ New category</a>
        </div>
        <?php dk_cats_msg(); ?>
        <?php if (!empty($GLOBALS['dk_cat_error']) && empty($GLOBALS['dk_cat_post'])) : ?><p class="dk-adm-msg is-error" role="alert"><?php echo esc_html($GLOBALS['dk_cat_error']); ?></p><?php endif; ?>

        <div class="dk-cg-cols<?php echo $open ? ' is-editing' : ''; ?>">
            <div class="dk-adm-card dk-cg-list">
                <?php if (!$mains) : ?><p class="dk-adm-empty">Nothing here yet. Tap “+ New category”.</p><?php endif; ?>
                <?php foreach ($mains as $i => $t) :
                    $kids = dk_cat_kids($t->term_id);
                    $n    = dk_sp_cat_count($t->term_id);
                    $pic  = dk_cat_picture($t->term_id, 'woocommerce_thumbnail');
                    $note = array(dk_cat_pieces($n));
                    if (!$n) $note[] = 'the shop hides it until it has one';
                    if ($i >= 6) $note[] = 'not on the home page (only the first 6 show)'; ?>
                    <div class="dk-cg-row<?php echo $cur_main === (int) $t->term_id ? ' is-cur' : ''; ?>" id="dk-cat-<?php echo (int) $t->term_id; ?>">
                        <?php echo dk_cat_mover($t, $i, count($mains)); // phpcs:ignore ?>
                        <a class="dk-cg-img" href="<?php echo esc_url(dk_cat_url(array('edit' => $t->term_id))); ?>" tabindex="-1" aria-hidden="true"><?php if ($pic) : ?><img src="<?php echo esc_url($pic); ?>" alt="" /><?php endif; ?></a>
                        <div class="dk-cg-main">
                            <p class="dk-cg-name"><b><?php echo esc_html(dk_cat_name($t)); ?></b><small><?php echo esc_html(implode(' · ', $note)); ?></small></p>
                            <div class="dk-cg-subs">
                                <?php foreach ($kids as $k) : ?>
                                    <a class="dk-cg-sub<?php echo $cur && (int) $cur->term_id === (int) $k->term_id ? ' is-on' : ''; ?>" href="<?php echo esc_url(dk_cat_url(array('edit' => $k->term_id))); ?>" id="dk-cat-<?php echo (int) $k->term_id; ?>"><?php echo esc_html(dk_cat_name($k)); ?> <b><?php echo (int) dk_sp_cat_count($k->term_id); ?></b></a>
                                <?php endforeach; ?>
                                <a class="dk-cg-sub is-add" href="<?php echo esc_url(dk_cat_url(array('edit' => 'new', 'parent' => $t->term_id))); ?>">+ Sub-category</a>
                            </div>
                        </div>
                        <a class="dk-adm-btn is-ghost dk-cg-edit" href="<?php echo esc_url(dk_cat_url(array('edit' => $t->term_id))); ?>">Edit</a>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($open) dk_cat_panel($cur, $mains); ?>
        </div>
    </div>
    <?php
}

function dk_cat_panel($cur, $mains) {
    $id   = $cur ? (int) $cur->term_id : 0;
    $kids = $cur ? dk_cat_kids($id) : array();
    $d    = array(
        'name'   => $cur ? dk_cat_name($cur) : '',
        'parent' => $cur ? (int) $cur->parent : (int) ($_GET['parent'] ?? 0), // phpcs:ignore
        'desc'   => $cur ? $cur->description : '',
        'slug'   => $cur ? urldecode($cur->slug) : '',
        'thumb'  => $cur ? (int) get_term_meta($id, 'thumbnail_id', true) : 0,
    );
    if (!empty($GLOBALS['dk_cat_post'])) {
        $p = (array) $GLOBALS['dk_cat_post'];
        $d = array_merge($d, array('name' => sanitize_text_field($p['name'] ?? ''), 'parent' => (int) ($p['parent'] ?? 0), 'desc' => sanitize_textarea_field($p['desc'] ?? ''), 'slug' => sanitize_text_field($p['slug'] ?? ''), 'thumb' => (int) ($p['thumb'] ?? 0)));
    }
    if ($d['parent'] && !dk_cat_get($d['parent'])) $d['parent'] = 0;
    $parent_t = $d['parent'] ? get_term($d['parent'], 'product_cat') : null;
    $n        = $cur ? dk_sp_cat_count($id) : 0;
    $title    = $cur ? 'Edit ' . dk_cat_name($cur) : ($parent_t && !$cur ? 'New sub-category' : 'New category');
    $thumb    = $d['thumb'] ? wp_get_attachment_image_url($d['thumb'], 'woocommerce_single') : '';
    $auto     = $cur ? dk_cat_picture($id, 'woocommerce_single') : '';
    if ($thumb) $auto = '';
    $f        = 'dk_cat';
    ?>
    <aside class="dk-adm-sec dk-cg-panel" id="dkCatPanel">
        <h2><?php echo esc_html($title); ?><?php if ($cur) : ?><small><?php echo esc_html(dk_cat_pieces($n) . ' in the shop'); ?></small><?php endif; ?></h2>
        <?php if (!empty($GLOBALS['dk_cat_error']) && !empty($GLOBALS['dk_cat_post'])) : ?><p class="dk-adm-msg is-error" role="alert"><?php echo esc_html($GLOBALS['dk_cat_error']); ?></p><?php endif; ?>

        <form method="post" action="<?php echo esc_url(dk_cat_url(array('edit' => $id ?: 'new'))); ?>" id="dkCatForm">
            <?php wp_nonce_field('dk_cat_save'); ?>
            <input type="hidden" name="<?php echo $f; ?>[id]" value="<?php echo (int) $id; ?>" />

            <label class="dk-adm-l" for="dkCtName">Name</label>
            <input class="dk-adm-in" id="dkCtName" name="<?php echo $f; ?>[name]" value="<?php echo esc_attr($d['name']); ?>" maxlength="60" placeholder="e.g. Dupattas" required />

            <label class="dk-adm-l dk-cg-gap"<?php echo $kids ? '' : ' for="dkCtWhere"'; ?>>Where it goes</label>
            <?php if ($kids) : ?>
                <input type="hidden" name="<?php echo $f; ?>[parent]" id="dkCtWhere" value="0" />
                <p class="dk-adm-in dk-cg-fixed">Main category</p>
            <?php else : ?>
                <select class="dk-adm-in" id="dkCtWhere" name="<?php echo $f; ?>[parent]">
                    <option value="0"<?php selected($d['parent'], 0); ?>>Main category</option>
                    <?php foreach ($mains as $m) : if ((int) $m->term_id === $id) continue; ?>
                        <option value="<?php echo (int) $m->term_id; ?>"<?php selected($d['parent'], (int) $m->term_id); ?>><?php echo esc_html('Inside ' . dk_cat_name($m)); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <p class="dk-adm-hint dk-cg-hint"><?php echo $kids
                ? 'It has sub-categories, so it stays a main category.'
                : 'A main category gets a tile on your home page and a tab in the shop. One inside shows as a small button under its main category, like Top under Fusion.'; ?></p>

            <div data-dk-main<?php echo $d['parent'] ? ' hidden' : ''; ?>>
                <span class="dk-adm-l dk-cg-gap">Picture <small>(its tile on your home page)</small></span>
                <input type="hidden" name="<?php echo $f; ?>[thumb]" id="dkCtThumb" value="<?php echo (int) $d['thumb']; ?>" />
                <div class="dk-cg-pic">
                    <div class="dk-cg-tile<?php echo $thumb || $auto ? '' : ' is-empty'; ?>" id="dkCtTile" data-auto="<?php echo esc_url($auto); ?>">
                        <img src="<?php echo esc_url($thumb ?: $auto); ?>" alt=""<?php echo $thumb || $auto ? '' : ' hidden'; ?> />
                        <span id="dkCtTileName"><?php echo esc_html($d['name'] ?: 'Name'); ?></span>
                    </div>
                    <div class="dk-cg-picacts">
                        <button type="button" class="dk-adm-btn is-ghost" id="dkCtPick"><?php echo $thumb ? 'Change picture' : 'Choose picture'; ?></button>
                        <button type="button" class="dk-adm-link" id="dkCtNoPic"<?php echo $thumb ? '' : ' hidden'; ?>>Remove picture</button>
                        <p class="dk-adm-hint" id="dkCtPicHint"><?php echo $thumb ? '' : ($auto ? 'Now showing the photo of its newest piece. Choose one to keep it the same.' : 'No picture yet. Until you choose one, the tile uses the photo of its newest piece.'); ?></p>
                    </div>
                </div>
            </div>

            <label class="dk-adm-l dk-cg-gap" for="dkCtDesc">A line about it <small>(optional)</small></label>
            <textarea class="dk-adm-in" id="dkCtDesc" name="<?php echo $f; ?>[desc]" rows="2" maxlength="300" placeholder="e.g. Hand-block printed cotton sets for everyday wear."><?php echo esc_textarea($d['desc']); ?></textarea>
            <p class="dk-adm-hint">Shows under its name on its shop page. Google can show it too.</p>

            <label class="dk-adm-l dk-cg-gap" for="dkCtSlug">Web address <small>(optional)</small></label>
            <input class="dk-adm-in" id="dkCtSlug" name="<?php echo $f; ?>[slug]" value="<?php echo esc_attr($d['slug']); ?>" maxlength="60" spellcheck="false" autocomplete="off" placeholder="made from the name" />
            <p class="dk-adm-hint"><?php if ($cur) : ?>Its link now: <a href="<?php echo esc_url(get_term_link($cur)); ?>" target="_blank" rel="noopener"><?php echo esc_html(urldecode(preg_replace('#^https?://#', '', untrailingslashit(get_term_link($cur))))); ?></a>. Changing it breaks links you’ve already shared.<?php else : ?>The end of its link. Leave it empty and it’s made from the name.<?php endif; ?></p>

            <div class="dk-cg-save">
                <button type="submit" class="dk-adm-btn is-amber"><?php echo $cur ? 'Save' : 'Add category'; ?></button>
                <a class="dk-adm-link" href="<?php echo esc_url(dk_cat_url()); ?>">Cancel</a>
            </div>
        </form>

        <?php if ($cur) : ?>
            <p class="dk-cg-links">
                <?php if ($n) : ?><a class="dk-adm-link" href="<?php echo esc_url(dk_admin_page_url('dk-products', array('cat' => $id))); ?>"><?php echo esc_html('See its ' . dk_cat_pieces($n)); ?></a><?php endif; ?>
                <a class="dk-adm-link" href="<?php echo esc_url(get_term_link($cur)); ?>" target="_blank" rel="noopener">View in the shop ↗</a>
            </p>

            <?php if (!$cur->parent) : ?>
                <div class="dk-cg-kids">
                    <span class="dk-adm-l">Sub-categories <small>(this order is the order of the buttons in the shop)</small></span>
                    <?php foreach ($kids as $i => $k) : ?>
                        <div class="dk-cg-kid">
                            <?php echo dk_cat_mover($k, $i, count($kids), $id); // phpcs:ignore ?>
                            <span><?php echo esc_html(dk_cat_name($k)); ?> <small><?php echo esc_html(dk_cat_pieces(dk_sp_cat_count($k->term_id))); ?></small></span>
                            <a class="dk-adm-link" href="<?php echo esc_url(dk_cat_url(array('edit' => $k->term_id))); ?>">Edit</a>
                        </div>
                    <?php endforeach; ?>
                    <a class="dk-cg-sub is-add" href="<?php echo esc_url(dk_cat_url(array('edit' => 'new', 'parent' => $id))); ?>">+ Sub-category</a>
                </div>
            <?php endif; ?>

            <?php dk_cat_delete_form($cur, $kids, $mains, $n); ?>
        <?php endif; ?>
    </aside>
    <?php
}

function dk_cat_delete_form($cur, $kids, $mains, $n) {
    $id   = (int) $cur->term_id;
    $name = dk_cat_name($cur);
    $has  = (bool) get_posts(array('post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'tax_query' => array(array('taxonomy' => 'product_cat', 'terms' => $id, 'include_children' => false)))); // phpcs:ignore
    // Where things can go: another main category (also its sub-categories, unless it has its own).
    $to = array();
    foreach ($mains as $m) {
        if ((int) $m->term_id === $id) continue;
        $to[] = array((int) $m->term_id, dk_cat_name($m));
        if ($kids) continue;
        foreach (dk_cat_kids($m->term_id) as $k) {
            if ((int) $k->term_id !== $id) $to[] = array((int) $k->term_id, dk_cat_name($m) . ' › ' . dk_cat_name($k));
        }
    }
    $what = array();
    if ($n) $what[] = dk_cat_pieces($n);
    if ($kids) $what[] = count($kids) === 1 ? '1 sub-category' : count($kids) . ' sub-categories';
    $needs  = $kids || $has;
    $promos = dk_cat_promos($id);
    ?>
    <form method="post" action="<?php echo esc_url(dk_cat_url(array('edit' => $id))); ?>" class="dk-cg-del">
        <?php wp_nonce_field('dk_cat_delete'); ?>
        <input type="hidden" name="dk_cat_delete" value="<?php echo (int) $id; ?>" />
        <b><?php echo esc_html('Delete ' . $name); ?></b>
        <?php if ($needs && !$to) : ?>
            <p>Add another category first, so its pieces have somewhere to go.</p>
        <?php else : ?>
            <?php if ($needs) : ?>
                <label for="dkCtTo"><?php echo esc_html($what ? 'Its ' . implode(' and ', $what) . ' move to' : 'Its pieces move to'); ?></label>
                <select class="dk-adm-in" id="dkCtTo" name="dk_cat_to" required>
                    <?php foreach ($to as $o) : ?><option value="<?php echo (int) $o[0]; ?>"<?php selected((int) $cur->parent, $o[0]); ?>><?php echo esc_html($o[1]); ?></option><?php endforeach; ?>
                </select>
                <?php if ($promos) : ?><p><?php echo esc_html(count($promos) === 1 ? 'Its promo code ' . strtoupper($promos[0]->get_code()) . ' will work on that category instead.' : 'Its ' . count($promos) . ' promo codes will work on that category instead.'); ?></p><?php endif; ?>
            <?php else : ?>
                <p>It has no pieces, so nothing else changes.<?php if ($promos) echo esc_html(' Its promo code' . (count($promos) === 1 ? ' is' : 's are') . ' turned off.'); ?></p>
            <?php endif; ?>
            <button type="submit" class="dk-cg-delbtn" data-dk-confirm="<?php echo esc_attr('Delete ' . $name . '? You can’t undo this.'); ?>"><?php echo esc_html('Delete ' . $name); ?></button>
        <?php endif; ?>
    </form>
    <?php
}
