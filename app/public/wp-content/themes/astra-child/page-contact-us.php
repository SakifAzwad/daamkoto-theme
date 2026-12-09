<?php
/**
 * Daam Koto — Contact us (slug: contact-us). Day 7. Styles: assets/contact.css (.dk-ct-*)
 *
 * No form: shoppers here message, so WhatsApp comes first, then a call, then Messenger.
 * Details come from dk_contact() in functions.php; the phone, email, studio and hours there
 * are PLACEHOLDERS until the client sends them (backlog). Facebook and Instagram are real.
 * No embedded map (it loads Google's scripts on every visit): an "Open in Google Maps" link.
 */
get_header();

$c = dk_contact();

$dk_ct_page = function ($slug) {
    $p = get_page_by_path($slug);
    return $p ? get_permalink($p) : '';
};
$dk_ct_delivery = $dk_ct_page('delivery-policy');
$dk_ct_returns  = $dk_ct_page('return-exchange-policy');

$dk_ct_icon = array(
    'whatsapp'  => '<path d="M21 11.5C21 16.75 16.75 21 11.5 21C10.18 21 8.93 20.7 7.8 20.17L3 21L4.33 16.47C3.5 15.25 3 13.93 3 11.5C3 6.25 7.25 2 12.5 2C16.5 2 19.92 4.4 21 11.5Z"/>',
    'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
    'messenger' => '<path d="M3 20l1.3-3.9A8.5 8.5 0 1 1 7.9 19.4L3 20"/><path d="M8 13l3-3 2 2 3-3"/>',
    'facebook'  => '<path d="M18 2H15C13.67 2 12.4 2.53 11.46 3.46C10.53 4.4 10 5.67 10 7V10H7V14H10V22H14V14H17L18 10H14V7C14 6.73 14.11 6.48 14.29 6.29C14.48 6.11 14.73 6 15 6H18V2Z"/>',
    'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6"/>',
);
$dk_ct_svg = function ($name) use ($dk_ct_icon) {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $dk_ct_icon[$name] . '</svg>';
};
?>

<main class="dk-ct">

    <header class="dk-ct-head">
        <div>
            <nav class="dk-ct-crumbs" aria-label="Breadcrumb">
                <a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span><span>Contact us</span>
            </nav>
            <h1 class="dk-ct-title">Talk to us</h1>
            <p class="dk-ct-lead">Questions about sizing, an order, or a custom request? Message us. Our Chittagong team usually replies within a few hours.</p>
        </div>
        <!-- The brand's question, asked the way shoppers ask it (example messages, like the home page's). -->
        <div class="dk-ct-chat" aria-hidden="true">
            <p class="dk-ct-in" lang="bn">দাম কতো?</p>
            <p class="dk-ct-in">The rust co-ord, size L</p>
            <p class="dk-ct-out">৳1,450, and L is in stock. Want us to keep one for you?</p>
        </div>
    </header>

    <ul class="dk-ct-ways">
        <li>
            <a class="dk-ct-way dk-ct-way-main" href="<?php echo esc_url($c['whatsapp']); ?>" target="_blank" rel="noopener">
                <?php echo $dk_ct_svg('whatsapp'); ?>
                <strong>WhatsApp us</strong>
                <span>Fastest. Send a product name or a screenshot.</span>
                <em><?php echo esc_html($c['wa']); ?> →</em>
            </a>
        </li>
        <li>
            <a class="dk-ct-way" href="<?php echo esc_url($c['tel']); ?>">
                <?php echo $dk_ct_svg('phone'); ?>
                <strong>Call</strong>
                <span><?php echo esc_html($c['hours']); ?></span>
                <em><?php echo esc_html($c['phone']); ?> →</em>
            </a>
        </li>
        <?php if ($c['messenger']) : ?>
        <li>
            <a class="dk-ct-way" href="<?php echo esc_url($c['messenger']); ?>" target="_blank" rel="noopener">
                <?php echo $dk_ct_svg('messenger'); ?>
                <strong>Messenger</strong>
                <span>On our Facebook page.</span>
                <em>Open Messenger →</em>
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <div class="dk-ct-more">
        <section>
            <div class="dk-ct-eyebrow">Before you message</div>
            <h2 class="dk-ct-h">Quick answers</h2>
            <dl class="dk-ct-qa">
                <div><dt>Delivery</dt><dd><?php echo esc_html(dk_delivery_text('contact')); ?><?php if ($dk_ct_delivery) : ?> <a href="<?php echo esc_url($dk_ct_delivery); ?>">Delivery policy</a><?php endif; ?></dd></div>
                <div><dt>Payment</dt><dd>Cash on delivery: pay when it arrives.</dd></div>
                <div><dt>Size</dt><dd>Every product page has a size guide.</dd></div>
                <div><dt>Exchange</dt><dd><?php if ($dk_ct_returns) : ?><a href="<?php echo esc_url($dk_ct_returns); ?>">Return and exchange policy</a><?php else : ?>Message us.<?php endif; ?></dd></div>
                <div><dt>Your order</dt><dd>Send us the order number from your confirmation email.</dd></div>
            </dl>
        </section>

        <aside class="dk-ct-card" aria-label="Studio">
            <div class="dk-ct-eyebrow">Studio</div>
            <p class="dk-ct-studio"><?php echo esc_html($c['studio'] !== '' ? $c['studio'] : 'Chittagong, Bangladesh'); ?></p>
            <p class="dk-ct-dim"><?php echo esc_html($c['hours']); ?></p>
            <?php if ($c['map']) : ?><a class="dk-ct-link" href="<?php echo esc_url($c['map']); ?>" target="_blank" rel="noopener">Open in Google Maps</a><?php endif; ?>
            <?php if ($c['email']) : ?><a class="dk-ct-mail" href="mailto:<?php echo esc_attr($c['email']); ?>"><?php echo esc_html($c['email']); ?></a><?php endif; ?>
            <div class="dk-ct-socials">
                <?php if ($c['facebook']) : ?><a href="<?php echo esc_url($c['facebook']); ?>" target="_blank" rel="noopener" aria-label="Facebook"><?php echo $dk_ct_svg('facebook'); ?></a><?php endif; ?>
                <?php if ($c['instagram']) : ?><a href="<?php echo esc_url($c['instagram']); ?>" target="_blank" rel="noopener" aria-label="Instagram"><?php echo $dk_ct_svg('instagram'); ?></a><?php endif; ?>
            </div>
        </aside>
    </div>

</main>

<?php
get_footer();
