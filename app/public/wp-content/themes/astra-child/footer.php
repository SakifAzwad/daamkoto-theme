<?php
/**
 * Daam Koto — custom theme footer.
 * Used automatically by every template that calls get_footer().
 */
?>

<footer class="dk-footer">
    <div class="dk-footer-top">
        <div>
            <img class="dk-footer-logo" src="<?php echo esc_url( dk_brand_url( 'logo-cream-amber.png' ) ); ?>"
                 width="297" height="240" alt="Daam Koto? (দাম কতো?)" loading="lazy" />
            <div class="dk-footer-desc">Handcrafted for your story.<br><span>দাম কতো?</span> — Because price matters.<br>Based in Chittagong, Bangladesh.</div>
            <div class="dk-footer-socials">
                <?php $dk_fc = dk_contact(); if ($dk_fc['facebook']) : ?>
                <a href="<?php echo esc_url($dk_fc['facebook']); ?>" target="_blank" rel="noopener" class="dk-footer-social" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M18 2H15C13.67 2 12.4 2.53 11.46 3.46C10.53 4.4 10 5.67 10 7V10H7V14H10V22H14V14H17L18 10H14V7C14 6.73 14.11 6.48 14.29 6.29C14.48 6.11 14.73 6 15 6H18V2Z" stroke="#888070" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
                <?php endif; if ($dk_fc['instagram']) : ?>
                <a href="<?php echo esc_url($dk_fc['instagram']); ?>" target="_blank" rel="noopener" class="dk-footer-social" aria-label="Instagram">
                    <svg viewBox="0 0 24 24" fill="none"><rect x="2" y="2" width="20" height="20" rx="5" stroke="#888070" stroke-width="1.5"/><circle cx="12" cy="12" r="4" stroke="#888070" stroke-width="1.5"/><circle cx="17.5" cy="6.5" r="1" fill="#888070"/></svg>
                </a>
                <?php endif; if ($dk_fc['tiktok']) : ?>
                <a href="<?php echo esc_url($dk_fc['tiktok']); ?>" target="_blank" rel="noopener" class="dk-footer-social" aria-label="TikTok">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.4 2.6 2.2 4.4 5 4.7" stroke="#888070" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
                <?php endif; ?>
                <a href="<?php echo esc_url($dk_fc['whatsapp']); ?>" target="_blank" rel="noopener" class="dk-footer-social" aria-label="WhatsApp">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M21 11.5C21 16.75 16.75 21 11.5 21C10.18 21 8.93 20.7 7.8 20.17L3 21L4.33 16.47C3.5 15.25 3 13.93 3 11.5C3 6.25 7.25 2 12.5 2C16.5 2 19.92 4.4 21 11.5Z" stroke="#888070" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            </div>
        </div>
        <div>
            <div class="dk-footer-col-title">Shop</div>
            <ul class="dk-footer-links">
                <li><a href="<?php echo esc_url(add_query_arg('orderby', 'date', get_permalink(wc_get_page_id('shop')))); ?>">New arrivals</a></li>
                <li><a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>">Sale</a></li>
                <li><a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>">All products</a></li>
            </ul>
        </div>
        <div>
            <div class="dk-footer-col-title">Help</div>
            <ul class="dk-footer-links">
                <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('delivery-policy'))); ?>">Delivery policy</a></li>
                <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('return-exchange-policy'))); ?>">Return policy</a></li>
                <?php if ($dk_track = dk_track_url()) : ?><li><a href="<?php echo esc_url($dk_track); ?>">Track your order</a></li><?php endif; ?>
                <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('contact-us'))); ?>">Contact us</a></li>
            </ul>
        </div>
        <div>
            <div class="dk-footer-col-title">About</div>
            <ul class="dk-footer-links">
                <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('about-us'))); ?>">Our story</a></li>
                <li><a href="<?php echo esc_url(get_privacy_policy_url()); ?>">Privacy policy</a></li>
                <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('terms-conditions'))); ?>">Terms &amp; conditions</a></li>
            </ul>
        </div>
    </div>
    <div class="dk-footer-bottom">
        <div class="dk-footer-copy">© <?php echo date('Y'); ?> Daam Koto. All rights reserved. Made with care in Chittagong.</div>
        <div class="dk-pay-row">
            <?php
            // The payment methods switched on in WooCommerce → Settings → Payments, so the footer
            // never claims one that isn't live (bKash appears by itself once it's enabled, Day 9).
            if (function_exists('WC') && WC()->payment_gateways()) {
                foreach (WC()->payment_gateways()->payment_gateways() as $dk_g) {
                    if ($dk_g->enabled !== 'yes') continue;
                    $dk_title = wp_strip_all_tags($dk_g->get_title());
                    $dk_bk    = stripos($dk_g->id . ' ' . $dk_title, 'bkash') !== false;
                    echo '<div class="dk-pay-tag' . ($dk_bk ? ' bk' : '') . '">' . esc_html($dk_title) . '</div>';
                }
            }
            ?>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>