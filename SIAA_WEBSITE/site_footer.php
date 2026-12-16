<?php
// Shared public/customer site footer with FB | IG icons, copyright, FAQs & Privacy Policy popups, and realtime timestamps
$footerYear = date('Y');
?>
<footer class="r88-footer">
  <div class="r88-footer-inner">
    <div class="r88-footer-brand">
      <strong>R88 Trading</strong>
      <span>Better Stock Control. Faster Operations. Happier Customers.</span>
      <span style="display:block;margin-top:4px;font-size:12px;opacity:.82;">Main Branch: Blk 157 Lot 40, Felix Ave., Karangalan Village, Cainta, Rizal</span>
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

    <div class="r88-footer-social" aria-label="Social media">
      <a class="r88-social-link icon-only" href="https://www.facebook.com/profile.php?id=100083206670925" target="_blank" rel="noopener noreferrer" aria-label="R88 Trading on Facebook" title="Facebook">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.4-4 4.1v2.1H7.7v3h2.5V21h3.3z"/></svg>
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
