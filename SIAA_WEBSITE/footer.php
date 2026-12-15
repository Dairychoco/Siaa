<!-- Shared admin footer with in-page FAQs & Privacy Policy popups + FB/IG + copyright -->
<link rel="stylesheet" href="site_footer.css?v=<?= (int)@filemtime(__DIR__ . '/site_footer.css') ?>">
<footer class="r88-footer">
  <div class="r88-footer-inner">
    <div class="r88-footer-brand">
      <strong>R88 Trading</strong>
      <span>Admin Console &middot; Better Stock Control. Faster Operations.</span>
    </div>

    <nav class="r88-footer-nav" aria-label="Dashboard footer links">
      <a href="homedb.php">Dashboard</a>
      <a href="inventory.php">Inventory</a>
      <a href="order.php">Orders</a>
      <a href="notification.php">Notifications</a>
      <a href="reports.php">Reports</a>
      <a href="#faq" data-info-open="faq">FAQs</a>
      <a href="#privacy" data-info-open="privacy">Privacy Policy</a>
    </nav>

    <div class="r88-footer-social" aria-label="Social media">
      <a class="r88-social-link icon-only" href="https://www.facebook.com/profile.php?id=100083206670925" target="_blank" rel="noopener noreferrer" aria-label="R88 Trading on Facebook" title="Facebook">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.4-4 4.1v2.1H7.7v3h2.5V21h3.3z"/></svg>
      </a>
    </div>
  </div>

  <div class="r88-footer-bottom">
    <span>&copy; <?= date('Y') ?> <strong>R88 Trading</strong>. All rights reserved.</span>
    <span>Roofing &middot; Architectural Glass &middot; Aluminum Profiles</span>
  </div>
</footer>
<?php require __DIR__ . '/info_modal.php'; ?>
<script src="realtime_time.js?v=<?= (int)@filemtime(__DIR__ . '/realtime_time.js') ?>"></script>
</body>
</html>
