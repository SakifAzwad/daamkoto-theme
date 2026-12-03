<?php
/**
 * Daam Koto — About Us  (slug: about-us)
 * Placeholder copy — swap real brand content later.
 */
get_header();
?>

<div class="dk-about">

  <!-- HERO -->
  <section class="dk-about-hero">
    <div class="dk-about-hero-inner">
      <div class="dk-about-eyebrow">Our Story</div>
      <h1 class="dk-about-hero-title">Handcrafted for<br>your <em>story</em></h1>
      <p class="dk-about-hero-sub">
        A women's fashion house from Chittagong, stitching everyday
        elegance since 2020 — where fair price meets careful craft.
      </p>
      <div class="dk-about-hero-bn">দাম কতো?</div>
    </div>
  </section>

  <!-- STORY SPLIT -->
  <section class="dk-about-story">
    <div class="dk-about-story-img">
      <img src="https://images.unsplash.com/photo-1612423284934-2850a4ea6b0f?q=80&w=1470&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D?w=900&q=80" alt="Handcrafted fabric" />
      <div class="dk-about-story-badge">
        <span class="dk-about-story-badge-year">2020</span>
        <span class="dk-about-story-badge-label">Est. in Chittagong</span>
      </div>
    </div>
    <div class="dk-about-story-text">
      <div class="dk-about-section-eyebrow">The Beginning</div>
      <h2 class="dk-about-h2">It started with a <em>question</em></h2>
      <p>Daam koto? — "what's the price?" It's the first thing every shopper asks, and the question our brand is named for. We believe a fair answer shouldn't cost you quality.</p>
      <p>What began as a single sewing machine in a Chittagong home has grown into a label dressing women across Bangladesh — kurtis, three-pieces, co-ords, and dupattas made to be worn, loved, and lived in.</p>
      <p>Every piece is cut, stitched, and finished with the same care we started with. No shortcuts. No inflated tags. Just honest clothing at an honest price.</p>
    </div>
  </section>

  <!-- VALUES -->
  <section class="dk-about-values">
    <div class="dk-about-values-head">
      <div class="dk-about-section-eyebrow">What we stand for</div>
      <h2 class="dk-about-h2">Made with <em>intention</em></h2>
    </div>
    <div class="dk-about-values-grid">
      <div class="dk-about-value">
        <div class="dk-about-value-icon">✦</div>
        <h3>Fair Price, Always</h3>
        <p>We price for people, not for margins. Quality fabric and craft, without the markup you'd expect elsewhere.</p>
      </div>
      <div class="dk-about-value">
        <div class="dk-about-value-icon">✦</div>
        <h3>Handcrafted Care</h3>
        <p>Each garment passes through skilled hands — hand embroidery, block prints, and finishes you can feel.</p>
      </div>
      <div class="dk-about-value">
        <div class="dk-about-value-icon">✦</div>
        <h3>Made in Bangladesh</h3>
        <p>Designed and stitched in Chittagong, supporting local artisans and the craft traditions we grew up with.</p>
      </div>
      <div class="dk-about-value">
        <div class="dk-about-value-icon">✦</div>
        <h3>For Every Woman</h3>
        <p>From casual daywear to festive occasions — pieces designed to fit real lives, real bodies, real moments.</p>
      </div>
    </div>
  </section>

  <!-- STATS STRIP -->
  <section class="dk-about-stats">
    <div class="dk-about-stat">
      <span class="dk-about-stat-num">2020</span>
      <span class="dk-about-stat-label">Founded</span>
    </div>
    <div class="dk-about-stat">
      <span class="dk-about-stat-num">5,000+</span>
      <span class="dk-about-stat-label">Happy customers</span>
    </div>
    <div class="dk-about-stat">
      <span class="dk-about-stat-num">100%</span>
      <span class="dk-about-stat-label">Handcrafted</span>
    </div>
    <div class="dk-about-stat">
      <span class="dk-about-stat-num">64</span>
      <span class="dk-about-stat-label">Districts delivered</span>
    </div>
  </section>

  <!-- CLOSING CTA -->
  <section class="dk-about-closing">
    <div class="dk-about-closing-bn">দাম কতো?</div>
    <h2 class="dk-about-closing-title">Ready to find <em>your</em> piece?</h2>
    <p>Discover handcrafted women's fashion, made with care in Chittagong.</p>
    <a href="<?php echo get_permalink(wc_get_page_id('shop')); ?>" class="dk-about-closing-btn">Shop the Collection</a>
  </section>

</div>

<?php get_footer(); ?>