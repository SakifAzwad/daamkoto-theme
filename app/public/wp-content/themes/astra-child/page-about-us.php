<?php
/**
 * Daam Koto — About us (slug: about-us). Day 7. Styles: assets/about.css (.dk-ab-*)
 *
 * The facts are the client's (checked 8 Dec 2026): started 2020 with one sewing machine in a
 * Chittagong home; kurtis, three-pieces, co-ords, dupattas; 500+ customers; 64 districts.
 * Pieces from the rest of the site: shop-style crumbs + title, the paper hang tag (home hero
 * and "Every order is a gift"), the stitched seam (checkout total, thank-you steps).
 */
get_header();

$dk_ab_shop    = wc_get_page_permalink('shop');
$dk_ab_contact = get_page_by_path('contact-us');

$dk_ab_story = array(
    array('2020',  'One sewing machine in a Chittagong home', 'Cut, stitched and finished by hand.'),
    array('Then',  'Kurtis, three-pieces, co-ords and dupattas', 'Made to be worn, loved and lived in.'),
    array('Today', '500+ women across Bangladesh', 'Same care as day one. No inflated tags.'),
);

$dk_ab_values = array(
    array('ন্যায্য দাম', 'Fair price', 'Priced for people, not for margins. Quality fabric and craft without the markup.'),
    array('হাতের কাজ', 'Handcrafted', 'Every piece passes through skilled hands: embroidery, block prints, finishes you can feel.'),
    array('চট্টগ্রাম', 'Made in Chittagong', 'Designed and stitched here, with local artisans and the crafts we grew up with.'),
    array('সবার জন্য', 'For every woman', 'Daywear to festive: pieces that fit real lives, real bodies, real moments.'),
);

$dk_ab_stats = array(
    array('2020', 'Started in Chittagong'),
    array('500+', 'Customers'),
    array('100%', 'Handcrafted'),
    array('64', 'Districts delivered'),
);
?>

<main class="dk-ab">

    <header class="dk-ab-head">
        <div class="dk-ab-head-text">
            <nav class="dk-ab-crumbs" aria-label="Breadcrumb">
                <a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span><span>About us</span>
            </nav>
            <h1 class="dk-ab-title">It started with a question</h1>
            <p class="dk-ab-lead">Daam koto? What's the price? It's the first thing every shopper asks, and the question we're named for. Our answer: a fair one, without cutting corners on fabric or stitching.</p>
        </div>
        <div class="dk-ab-hang" aria-hidden="true">
            <div class="dk-ab-swing">
                <div class="dk-ab-tag dk-ab-tag-hero">
                    <span class="dk-ab-tag-bn" lang="bn">দাম কতো?</span>
                    <span class="dk-ab-tag-desc">A fair price. Always.</span>
                </div>
            </div>
        </div>
    </header>

    <section class="dk-ab-story">
        <div class="dk-ab-photo">
            <img src="https://images.unsplash.com/photo-1612423284934-2850a4ea6b0f?w=900&amp;q=80&amp;auto=format&amp;fit=crop"
                 width="900" height="960" alt="Clothes on a rail" loading="lazy" />
        </div>
        <div class="dk-ab-story-text">
            <div class="dk-ab-eyebrow">Our story</div>
            <h2 class="dk-ab-h">From one machine to 64 districts</h2>
            <ol class="dk-ab-steps">
                <?php foreach ($dk_ab_story as $s) : ?>
                    <li>
                        <span class="dk-ab-when"><?php echo esc_html($s[0]); ?></span>
                        <span class="dk-ab-what"><?php echo esc_html($s[1]); ?><small><?php echo esc_html($s[2]); ?></small></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>

    <section class="dk-ab-values">
        <div class="dk-ab-eyebrow">What we stand for</div>
        <h2 class="dk-ab-h">Four things on every tag</h2>
        <ul class="dk-ab-tags">
            <?php foreach ($dk_ab_values as $v) : ?>
                <li>
                    <div class="dk-ab-tag">
                        <span class="dk-ab-tag-bn" lang="bn"><?php echo esc_html($v[0]); ?></span>
                        <span class="dk-ab-tag-title"><?php echo esc_html($v[1]); ?></span>
                        <span class="dk-ab-tag-desc"><?php echo esc_html($v[2]); ?></span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <ul class="dk-ab-stats">
        <?php foreach ($dk_ab_stats as $st) : ?>
            <li><span class="dk-ab-num"><?php echo esc_html($st[0]); ?></span><span class="dk-ab-label"><?php echo esc_html($st[1]); ?></span></li>
        <?php endforeach; ?>
    </ul>

    <section class="dk-ab-end">
        <h2 class="dk-ab-h">Find your piece</h2>
        <p>৳70 delivery in Chittagong district, ৳150 anywhere else in Bangladesh. Pay when it arrives.</p>
        <div class="dk-ab-actions">
            <a class="dk-ab-btn" href="<?php echo esc_url($dk_ab_shop); ?>">Shop the collection</a>
            <?php if ($dk_ab_contact) : ?>
                <a class="dk-ab-link" href="<?php echo esc_url(get_permalink($dk_ab_contact)); ?>">Questions? Contact us</a>
            <?php endif; ?>
        </div>
    </section>

</main>

<?php
get_footer();
