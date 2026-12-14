<?php
// Shared public/customer site footer with FB | IG icons, copyright, FAQs & Privacy Policy popups, and realtime timestamps
$footerYear = date('Y');
?>
<footer class="r88-footer">
  <div class="r88-footer-inner">
    <div class="r88-footer-brand">
      <strong>R88 Trading</strong>
      <span>Better Stock Control. Faster Operations. Happier Customers.</span>
    </div>

    <nav class="r88-footer-nav" aria-label="Footer navigation">
      <a href="landingpage.php">Home</a>
      <a href="r88_products.php">Products</a>
      <a href="r88_projects.php">Projects</a>
      <a href="r88_about.php">About</a>
      <a href="#faq" data-info-open="faq">FAQs</a>
      <a href="r88_contact.php">Contact</a>
      <a href="#privacy" data-info-open="privacy">Privacy Policy</a>
    </nav>

    <!-- Replace href URLs below with your official Facebook and Instagram page links -->
    <div class="r88-footer-social" aria-label="Social media">
      <a class="r88-social-link" href="https://www.facebook.com/" target="_blank" rel="noopener noreferrer" aria-label="R88 Trading on Facebook">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.4-4 4.1v2.1H7.7v3h2.5V21h3.3z"/></svg>
        <span>Facebook</span>
      </a>
      <span class="r88-social-sep" aria-hidden="true">|</span>
      <a class="r88-social-link" href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer" aria-label="R88 Trading on Instagram">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.8 3h8.4C19 3 21 5 21 7.8v8.4c0 2.8-2 4.8-4.8 4.8H7.8C5 21 3 19 3 16.2V7.8C3 5 5 3 7.8 3zm-.2 2C6.1 5 5 6.1 5 7.6v8.8C5 17.9 6.1 19 7.6 19h8.8c1.5 0 2.6-1.1 2.6-2.6V7.6C19 6.1 17.9 5 16.4 5H7.6zm9.65 1.5a1.25 1.25 0 110 2.5 1.25 1.25 0 010-2.5zM12 7a5 5 0 110 10 5 5 0 010-10zm0 2a3 3 0 100 6 3 3 0 000-6z"/></svg>
        <span>Instagram</span>
      </a>
    </div>
  </div>

  <div class="r88-footer-bottom">
    <span>&copy; <?= $footerYear ?> <strong>R88 Trading</strong>. All rights reserved.</span>
    <span>Roofing &middot; Architectural Glass &middot; Aluminum Profiles</span>
  </div>
</footer>

<?php require __DIR__ . '/info_modal.php'; ?>
<script src="realtime_time.js?v=<?= (int)@filemtime(__DIR__ . '/realtime_time.js') ?>"></script>
