<?php
/**
 * Daam Koto — Contact Us  (slug: contact-us)
 * Placeholder contact details — swap real info later.
 * Replace WPFORMS_ID in the shortcode below with the real form ID.
 */
get_header();
?>

<div class="dk-contact">

  <!-- HERO -->
  <section class="dk-contact-hero">
    <div class="dk-contact-hero-inner">
      <div class="dk-contact-eyebrow">Get in touch</div>
      <h1 class="dk-contact-hero-title">We'd love to <em>hear</em><br>from you</h1>
      <p class="dk-contact-hero-sub">
        Questions about sizing, an order, or a custom request?
        Our Chittagong team usually replies within a few hours.
      </p>
    </div>
  </section>

  <!-- MAIN 2-COLUMN -->
  <section class="dk-contact-main">

    <!-- LEFT: info -->
    <div class="dk-contact-info">
      <div class="dk-contact-section-eyebrow">Reach us directly</div>
      <h2 class="dk-contact-h2">Let's <em>talk</em></h2>
      <p class="dk-contact-lead">Prefer to message us straight away? Pick whichever is easiest — we're quickest on WhatsApp.</p>

      <div class="dk-contact-methods">
        <a href="https://wa.me/8801XXXXXXXXX" target="_blank" rel="noopener" class="dk-contact-method">
          <div class="dk-contact-method-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none"><path d="M21 11.5C21 16.75 16.75 21 11.5 21C10.18 21 8.93 20.7 7.8 20.17L3 21L4.33 16.47C3.5 15.25 3 13.93 3 11.5C3 6.25 7.25 2 12.5 2C16.5 2 19.92 4.4 21 11.5Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </div>
          <div class="dk-contact-method-body">
            <span class="dk-contact-method-label">WhatsApp</span>
            <span class="dk-contact-method-value">+880 1XXX-XXXXXX</span>
          </div>
        </a>

        <a href="mailto:hello@daamkoto.com" class="dk-contact-method">
          <div class="dk-contact-method-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none"><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M3 7l9 6 9-6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
          </div>
          <div class="dk-contact-method-body">
            <span class="dk-contact-method-label">Email</span>
            <span class="dk-contact-method-value">hello@daamkoto.com</span>
          </div>
        </a>

        <div class="dk-contact-method">
          <div class="dk-contact-method-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none"><path d="M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.5"/></svg>
          </div>
          <div class="dk-contact-method-body">
            <span class="dk-contact-method-label">Studio</span>
            <span class="dk-contact-method-value">GEC Circle, Chittagong, Bangladesh</span>
          </div>
        </div>

        <div class="dk-contact-method">
          <div class="dk-contact-method-icon">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </div>
          <div class="dk-contact-method-body">
            <span class="dk-contact-method-label">Hours</span>
            <span class="dk-contact-method-value">Sat–Thu · 10am – 8pm</span>
          </div>
        </div>
      </div>

      <div class="dk-contact-socials">
        <span class="dk-contact-socials-label">Follow along</span>
        <div class="dk-contact-socials-row">
          <a href="https://www.facebook.com/daamkoto001/" target="_blank" rel="noopener" aria-label="Facebook">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none"><path d="M18 2H15C13.67 2 12.4 2.53 11.46 3.46C10.53 4.4 10 5.67 10 7V10H7V14H10V22H14V14H17L18 10H14V7C14 6.73 14.11 6.48 14.29 6.29C14.48 6.11 14.73 6 15 6H18V2Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </a>
          <a href="https://www.instagram.com/daamkotoofficial/" target="_blank" rel="noopener" aria-label="Instagram">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none"><rect x="2" y="2" width="20" height="20" rx="5" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.5"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
          </a>
        </div>
      </div>
    </div>

    <!-- RIGHT: form -->
    <div class="dk-contact-form-wrap">
      <div class="dk-contact-form-card">
        <h3 class="dk-contact-form-title">Send a message</h3>
        <p class="dk-contact-form-sub">Fill in the form and we'll get back to you soon.</p>
        <div class="dk-contact-form">
          <?php echo do_shortcode('[wpforms id="67"]'); ?>
        </div>
      </div>
    </div>

  </section>

  <!-- MAP STRIP -->
  <section class="dk-contact-map">
    <iframe
      src="https://www.google.com/maps?q=GEC+Circle+Chittagong+Bangladesh&output=embed"
      width="100%" height="360" style="border:0;" allowfullscreen=""
      loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
  </section>

</div>

<?php get_footer(); ?>