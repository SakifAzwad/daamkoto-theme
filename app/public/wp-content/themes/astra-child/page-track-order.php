<?php
/**
 * Daam Koto — Track your order (Day 10). Loaded for the page with slug "track-order"
 * (made by scripts/day10-accounts.php).
 *
 * Order number + the phone it was ordered with; no login. Shows the order card: where it is
 * (the stitched road) and the pieces, never the address. ?order=71 fills the number in (links
 * from the thank-you page and the "On the way" email). Ten tries per 10 minutes per visitor.
 * Styles: assets/account.css (.dk-ac-*).
 */
get_header();

$dk_no    = '';
$dk_phone = '';
$dk_order = null;
$dk_error = '';

// phpcs:disable WordPress.Security.NonceVerification.Recommended
if (isset($_GET['order'])) $dk_no = preg_replace('/\D+/', '', wp_unslash($_GET['order']));
// phpcs:enable

// phpcs:disable WordPress.Security.NonceVerification.Missing
if (isset($_POST['dk_track'])) {
    $dk_no    = preg_replace('/\D+/', '', (string) wp_unslash($_POST['dk_order'] ?? ''));
    $dk_phone = dk_bd_phone(wp_unslash($_POST['dk_phone'] ?? ''));
    $ip_key   = 'dk_track_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $tries    = (int) get_transient($ip_key);

    // No nonce: it only reads, and a cached page would carry a stale one. The try limit guards it.
    if ($tries >= 10) {
        $dk_error = 'Too many tries. Please wait 10 minutes, or WhatsApp us with your order number.';
    } else {
        set_transient($ip_key, $tries + 1, 10 * MINUTE_IN_SECONDS);
        $o = $dk_no ? wc_get_order((int) $dk_no) : null;
        if ($o && $o->get_type() === 'shop_order' && !$o->has_status(array('checkout-draft', 'trash'))
            && $dk_phone !== '' && dk_bd_phone($o->get_billing_phone()) === $dk_phone) {
            $dk_order = $o;
        } else {
            $dk_error = 'We couldn’t find that order. Check the number, and use the phone you ordered with.';
        }
    }
}
// phpcs:enable
$c = dk_contact();
?>

<main class="dk-ac">
    <header class="dk-ac-head">
        <nav class="dk-ac-crumbs" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span>Track your order</nav>
        <h1 class="dk-ac-title">Track your order</h1>
        <p class="dk-ac-lead">The order number is in your confirmation email and on the thank-you page.</p>
    </header>

    <div class="dk-ac-track">
        <form class="dk-ac-trackform" method="post" action="<?php echo esc_url(get_permalink()); ?>" novalidate>
            <p class="dk-ac-field">
                <label for="dk_order">Order number</label>
                <input class="dk-ac-input" type="text" inputmode="numeric" name="dk_order" id="dk_order" value="<?php echo esc_attr($dk_no); ?>" placeholder="e.g. 71" required />
            </p>
            <p class="dk-ac-field">
                <label for="dk_phone">Phone</label>
                <input class="dk-ac-input" type="tel" inputmode="tel" name="dk_phone" id="dk_phone" value="<?php echo esc_attr($dk_phone); ?>" placeholder="01XXXXXXXXX" autocomplete="tel" required />
            </p>
            <button class="dk-ac-btn" type="submit" name="dk_track" value="1">Track</button>
        </form>

        <?php if ($dk_error) : ?>
            <p class="dk-ac-error" role="alert"><?php echo esc_html($dk_error); ?></p>
        <?php endif; ?>

        <?php if ($dk_order) : ?>
            <?php echo dk_order_card($dk_order, (is_user_logged_in() && $dk_order->get_user_id() === get_current_user_id()) ? $dk_order->get_view_order_url() : ''); // escaped inside ?>
        <?php endif; ?>

        <p class="dk-ac-help">Something wrong? <a class="dk-ac-link" href="<?php echo esc_url($c['whatsapp']); ?>" target="_blank" rel="noopener">WhatsApp us</a> with your order number.</p>
    </div>
</main>

<?php
get_footer();
