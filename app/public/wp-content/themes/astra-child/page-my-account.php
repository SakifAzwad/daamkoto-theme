<?php
/**
 * Daam Koto — My account (Day 10). Loaded for the page with slug "my-account".
 *
 * Head (crumbs, title, lead: set by where you are), then [woocommerce_my_account], which prints
 * the theme's overrides in woocommerce/myaccount/: form-login.php (log in + sign up) when logged
 * out, else my-account.php (menu + the part you're on). Styles: assets/account.css (.dk-ac-*).
 * Printed without Astra's .entry-content (its page rules reach into anything inside, like Cart).
 */
get_header();

global $wp;
$qv       = $wp->query_vars;
$home     = '<a href="' . esc_url(home_url('/')) . '">Home</a><span aria-hidden="true">·</span>';
$acct_url = wc_get_page_permalink('myaccount');
$crumb    = 'Account';
$title    = 'Your account';
$lead     = 'Log in to see your orders, or create an account in a minute.';

if (!is_user_logged_in()) {
    if (isset($qv['lost-password'])) {
        $crumb = '<a href="' . esc_url($acct_url) . '">Account</a><span aria-hidden="true">·</span>Password';
        $title = isset($_GET['show-reset-form']) ? 'Choose a new password' : 'Forgot your password?'; // phpcs:ignore
        $lead  = isset($_GET['reset-link-sent']) ? 'Check your email for the link.' : ''; // phpcs:ignore
    }
} else {
    $user  = wp_get_current_user();
    $first = trim(strtok((string) ($user->first_name ?: $user->display_name), ' '));
    $sub   = function ($name) use ($acct_url) {
        return '<a href="' . esc_url($acct_url) . '">Account</a><span aria-hidden="true">·</span>' . esc_html($name);
    };
    if (isset($qv['view-order'])) {
        $order = wc_get_order(absint($qv['view-order']));
        $crumb = '<a href="' . esc_url($acct_url) . '">Account</a><span aria-hidden="true">·</span><a href="' . esc_url(wc_get_account_endpoint_url('orders')) . '">Orders</a><span aria-hidden="true">·</span>#' . esc_html($qv['view-order']);
        $title = 'Order #' . ($order ? $order->get_order_number() : absint($qv['view-order']));
        $lead  = ($order && $order->get_user_id() === get_current_user_id()) ? 'Placed ' . wc_format_datetime($order->get_date_created(), 'j F Y') . '.' : '';
    } elseif (isset($qv['orders'])) {
        $n     = wc_get_customer_order_count(get_current_user_id());
        $crumb = $sub('Orders');
        $title = 'Your orders';
        $lead  = $n ? ($n === 1 ? '1 order so far.' : $n . ' orders so far.') : 'Nothing yet.';
    } elseif (isset($qv['edit-address'])) {
        $crumb = $sub('Address');
        $title = 'Delivery address';
        $lead  = 'Filled in for you at checkout.';
    } elseif (isset($qv['edit-account'])) {
        $crumb = $sub('Details');
        $title = 'Your details';
        $lead  = 'Name, email and password.';
    } else {
        $title = $first ? 'Hi, ' . $first : 'Your account';
        $lead  = 'Your orders, address and details.';
    }
}
?>

<main class="dk-ac<?php echo is_user_logged_in() ? ' is-in' : ' is-out'; ?>">
    <header class="dk-ac-head">
        <nav class="dk-ac-crumbs" aria-label="Breadcrumb"><?php echo $home . $crumb; // escaped above ?></nav>
        <h1 class="dk-ac-title"><?php echo esc_html($title); ?></h1>
        <?php if ($lead) : ?><p class="dk-ac-lead"><?php echo esc_html($lead); ?></p><?php endif; ?>
    </header>
    <div class="dk-ac-body">
        <?php echo do_shortcode('[woocommerce_my_account]'); ?>
    </div>
</main>

<?php
get_footer();
