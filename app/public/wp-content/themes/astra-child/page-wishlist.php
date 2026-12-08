<?php
/**
 * Daam Koto — Wishlist (Day 11). Loaded for the page with slug "wishlist"
 * (made by scripts/day11-wishlist.php).
 *
 * The pieces saved with the heart: the account's list when logged in, else this browser's
 * cookie (functions.php, WISHLIST + LIVE SEARCH). Never cached. Cards are the shop's
 * (dk_sp_card) with ✕ to remove (slider.js, WISHLIST). Styles: shop.css (.dk-sp-*, .dk-wl-*).
 */
get_header();

$dk_items = array();
foreach (dk_wl_get() as $dk_id) {
    $p = wc_get_product($dk_id);
    if ($p && $p->get_status() === 'publish' && $p->is_visible()) $dk_items[] = $p;
}
$dk_n = count($dk_items);
?>

<main class="dk-sp dk-wl" id="dk-shop">
    <header class="dk-sp-head">
        <nav class="dk-sp-crumbs" aria-label="Breadcrumb">
            <a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span><span>Wishlist</span>
        </nav>
        <div class="dk-sp-titlerow">
            <h1 class="dk-sp-title">Your wishlist</h1>
            <p class="dk-sp-count" id="dkWlCount"><?php echo esc_html($dk_n === 1 ? '1 piece' : $dk_n . ' pieces'); ?></p>
        </div>
    </header>

    <?php if ($dk_n) : ?>
        <?php if (!is_user_logged_in()) : ?>
            <p class="dk-wl-note">Saved on this browser. <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Log in</a> to keep your wishlist on every device.</p>
        <?php endif; ?>
        <ul class="dk-sp-grid dk-wl-grid" id="dkWlGrid">
            <?php foreach ($dk_items as $p) echo dk_sp_card($p, true); // escaped inside ?>
        </ul>
    <?php endif; ?>

    <div class="dk-wl-empty" id="dkWlEmpty"<?php echo $dk_n ? ' hidden' : ''; ?>>
        <p>Nothing saved yet. Tap the heart on any piece to keep it here.</p>
        <a class="dk-wl-shop" href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>">Shop the collection</a>
    </div>
</main>

<?php
get_footer();
