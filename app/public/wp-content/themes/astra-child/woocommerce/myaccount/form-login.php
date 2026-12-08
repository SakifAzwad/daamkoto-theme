<?php
/**
 * Log in / sign up (Daam Koto, Day 10): log in on the left, "New here?" on the right.
 * Sign up asks for full name, phone, email and password (8+ characters); functions.php
 * (ACCOUNTS) checks them, saves name and phone, and brings past guest orders into the account.
 * Field names stay WooCommerce's (username, password, email, nonces), so its handlers work.
 *
 * Override of woocommerce/templates/myaccount/form-login.php.
 *
 * @package WooCommerce\Templates
 * @version 9.9.0
 */

defined('ABSPATH') || exit;

$dk_signup = 'yes' === get_option('woocommerce_enable_myaccount_registration');
// phpcs:disable WordPress.Security.NonceVerification.Missing
$dk_val = function ($key) {
    return (!empty($_POST[$key]) && is_string($_POST[$key])) ? esc_attr(wp_unslash($_POST[$key])) : '';
};
// phpcs:enable

do_action('woocommerce_before_customer_login_form'); ?>

<div class="dk-ac-auth<?php echo $dk_signup ? '' : ' is-single'; ?>" id="customer_login">

    <section class="dk-ac-login">
        <h2 class="dk-ac-h2">Log in</h2>
        <p class="dk-ac-sub">Welcome back.</p>

        <form class="woocommerce-form woocommerce-form-login login" method="post" novalidate>
            <?php do_action('woocommerce_login_form_start'); ?>

            <p class="dk-ac-field">
                <label for="username">Email</label>
                <input type="email" class="dk-ac-input input-text" name="username" id="username" autocomplete="email" value="<?php echo $dk_val('username'); // escaped ?>" required aria-required="true" />
            </p>
            <p class="dk-ac-field">
                <label for="password">Password</label>
                <input class="dk-ac-input woocommerce-Input input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
            </p>

            <?php do_action('woocommerce_login_form'); ?>

            <div class="dk-ac-row">
                <label class="dk-ac-check"><input name="rememberme" type="checkbox" id="rememberme" value="forever" checked /> <span>Keep me logged in</span></label>
                <a class="dk-ac-link" href="<?php echo esc_url(wp_lostpassword_url()); ?>">Forgot password?</a>
            </div>
            <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
            <button type="submit" class="dk-ac-btn woocommerce-form-login__submit" name="login" value="Log in">Log in</button>

            <?php do_action('woocommerce_login_form_end'); ?>
        </form>

        <?php if ($dk_track = dk_track_url()) : ?>
        <p class="dk-ac-note">No account? You can still order as a guest, and <a class="dk-ac-link" href="<?php echo esc_url($dk_track); ?>">track your order</a> with its number.</p>
        <?php endif; ?>
    </section>

    <?php if ($dk_signup) : ?>
    <section class="dk-ac-new">
        <h2 class="dk-ac-h2">New here?</h2>
        <p class="dk-ac-sub">Create an account:</p>
        <ul class="dk-ac-perks">
            <li>See every order and where it is</li>
            <li>Check out with your name, phone and address filled in</li>
            <li>Ordered before as a guest? Use the same email and those orders show up here</li>
        </ul>

        <form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action('woocommerce_register_form_tag'); ?>>
            <?php do_action('woocommerce_register_form_start'); ?>

            <?php if ('no' === get_option('woocommerce_registration_generate_username')) : ?>
            <p class="dk-ac-field">
                <label for="reg_username">Username</label>
                <input type="text" class="dk-ac-input input-text" name="username" id="reg_username" autocomplete="username" value="<?php echo $dk_val('username'); // escaped ?>" required aria-required="true" />
            </p>
            <?php endif; ?>

            <p class="dk-ac-field">
                <label for="reg_name">Full name</label>
                <input type="text" class="dk-ac-input input-text" name="dk_name" id="reg_name" autocomplete="name" value="<?php echo $dk_val('dk_name'); // escaped ?>" required aria-required="true" />
            </p>
            <p class="dk-ac-field">
                <label for="reg_phone">Phone</label>
                <input type="tel" class="dk-ac-input input-text" name="dk_phone" id="reg_phone" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX" value="<?php echo $dk_val('dk_phone'); // escaped ?>" required aria-required="true" />
            </p>
            <p class="dk-ac-field">
                <label for="reg_email">Email</label>
                <input type="email" class="dk-ac-input input-text" name="email" id="reg_email" autocomplete="email" value="<?php echo $dk_val('email'); // escaped ?>" required aria-required="true" />
            </p>

            <?php if ('no' === get_option('woocommerce_registration_generate_password')) : ?>
            <p class="dk-ac-field">
                <label for="reg_password">Password <small>· at least 8 characters</small></label>
                <input type="password" class="dk-ac-input woocommerce-Input input-text" name="password" id="reg_password" autocomplete="new-password" minlength="8" required aria-required="true" />
            </p>
            <?php else : ?>
            <p class="dk-ac-note">We’ll email you a link to choose your password.</p>
            <?php endif; ?>

            <?php do_action('woocommerce_register_form'); ?>

            <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
            <button type="submit" class="dk-ac-btn is-ghost woocommerce-form-register__submit" name="register" value="Register">Create account</button>

            <?php do_action('woocommerce_register_form_end'); ?>
        </form>
    </section>
    <?php endif; ?>

</div>

<?php do_action('woocommerce_after_customer_login_form'); ?>
