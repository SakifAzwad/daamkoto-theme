<?php
/**
 * Daam Koto — the four policy pages (Delivery, Return and exchange, Privacy, Terms). Day 8.
 * Styles: assets/policy.css (.dk-pol-*). Chosen by slug in functions.php (POLICY PAGES, template_include),
 * so the pages keep the default template in WordPress and the client edits their text as usual.
 * The text itself: scripts/day08-policies.php. Placeholders in it: <span class="dk-ph">, outlined for admins.
 */
get_header();

$c       = dk_contact();
$contact = get_page_by_path('contact-us');

while (have_posts()) : the_post();
    $current = get_post_field('post_name');
    ?>

<main class="dk-pol">

    <header class="dk-pol-head">
        <nav class="dk-pol-crumbs" aria-label="Breadcrumb">
            <a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">·</span><span><?php the_title(); ?></span>
        </nav>
        <h1 class="dk-pol-title"><?php the_title(); ?></h1>
        <p class="dk-pol-date">Last updated <?php echo esc_html(get_the_modified_date('j F Y')); ?></p>
    </header>

    <div class="dk-pol-grid">
        <aside class="dk-pol-side">
            <nav class="dk-pol-nav" aria-label="Policies">
                <?php foreach (dk_policy_pages() as $slug => $label) :
                    $p = get_page_by_path($slug);
                    if (!$p || $p->post_status !== 'publish') continue; ?>
                    <a href="<?php echo esc_url(get_permalink($p)); ?>"<?php echo $slug === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="dk-pol-ask">
                <p class="dk-pol-ask-title">Questions?</p>
                <p>Message us, we usually reply within a few hours.</p>
                <a class="dk-pol-btn" href="<?php echo esc_url($c['whatsapp']); ?>" target="_blank" rel="noopener">WhatsApp us</a>
                <?php if ($contact) : ?>
                    <a class="dk-pol-more" href="<?php echo esc_url(get_permalink($contact)); ?>">Other ways to reach us</a>
                <?php endif; ?>
            </div>
        </aside>

        <article class="dk-pol-body">
            <?php the_content(); ?>
        </article>
    </div>

</main>

<?php
endwhile;
get_footer();
