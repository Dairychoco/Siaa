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
      <a href="landingpage.php#faq" data-info-open="faq">FAQs</a>
      <a href="r88_contact.php">Contact</a>
      <a href="r88_privacy.php" data-info-open="privacy">Privacy Policy</a>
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

<?php if (empty($GLOBALS['r88_info_modal_rendered'])):
    $GLOBALS['r88_info_modal_rendered'] = true;
?>
<div class="info-modal-overlay" id="infoModal" role="dialog" aria-modal="true" aria-labelledby="infoModalTitle" hidden style="display:none;">
  <div class="info-modal-card">
    <button type="button" class="info-modal-close" id="closeInfoModal" aria-label="Close popup">&times;</button>

    <div class="info-modal-head">
      <span class="info-modal-kicker" id="infoModalKicker">R88 TRADING</span>
      <h2 id="infoModalTitle">Frequently Asked Questions</h2>
    </div>

    <div class="info-modal-tabs" role="tablist" aria-label="Information sections">
      <button type="button" class="info-tab active" data-info-tab="faq" role="tab" aria-selected="true">FAQs</button>
      <button type="button" class="info-tab" data-info-tab="privacy" role="tab" aria-selected="false">Privacy Policy</button>
    </div>

    <div class="info-modal-body">
      <div data-info-panel="faq">
        <div class="info-faq-list">
          <details class="info-faq-item" open>
            <summary>Do I need an account to browse products and prices?</summary>
            <p>No. You can freely browse our Products, Projects, About, and live warehouse prices without signing in. You only need to sign in or create an account when placing an order.</p>
          </details>
          <details class="info-faq-item">
            <summary>How do I place an order online?</summary>
            <p>Open the Orders page, tap any product to view its sizes and live prices, pick your quantity, and click <strong>Order Now</strong> to check out immediately—or optionally add multiple products to your Cart.</p>
          </details>
          <details class="info-faq-item">
            <summary>Do you offer custom cut lengths and sizes?</summary>
            <p>Yes. Long-span roofing sheets, architectural glass, polycarbonate sheets, and aluminum profiles can be prepared to your project dimensions. Add your measurements in Order Notes or message us via Contact Us.</p>
          </details>
          <details class="info-faq-item">
            <summary>How accurate are the stock quantities shown?</summary>
            <p>Stock levels are synced directly with our warehouse inventory database and reserved automatically as soon as your order is confirmed.</p>
          </details>
          <details class="info-faq-item">
            <summary>How can I track my order status?</summary>
            <p>Click the Notification Bell icon in the top header while signed in to view live order tracking status updates (Order Received, Processing, Ready for Delivery, Completed) in real time.</p>
          </details>
          <details class="info-faq-item">
            <summary>What construction materials do you supply?</summary>
            <p>We supply Rib-Type &amp; Tile-Span roofing, Bended Flashings, Polycarbonate &amp; Architectural Glass, Aluminum profiles, Stainless Steel 304/202 sheets, WPC panels, PVC ceilings, P.E. foam insulation, and roofing accessories.</p>
          </details>
        </div>
      </div>

      <div data-info-panel="privacy" hidden>
        <div class="info-privacy-blocks">
          <div class="info-privacy-block">
            <h3>1. Information We Collect</h3>
            <p>When you register an account, place an order, or submit a Contact Us inquiry, R88 Trading collects only the details needed to process your request: your email address, full name, mobile number, delivery address, and ordered material details.</p>
          </div>
          <div class="info-privacy-block">
            <h3>2. How We Use Your Data</h3>
            <p>Your information is used strictly to reserve warehouse stock, coordinate delivery, provide real-time order status updates via Email/SMS, and prevent spam or unauthorized access.</p>
          </div>
          <div class="info-privacy-block">
            <h3>3. Security &amp; Data Protection</h3>
            <p>Passwords are stored with strong one-way cryptographic hashing, all forms are CSRF-protected, and customer contact details are never sold or shared with third parties. For questions, email <strong>R88Trading@gmail.com</strong>.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  var modal = document.getElementById('infoModal');
  if (!modal) return;
  if (modal.parentElement !== document.body) document.body.appendChild(modal);

  var closeBtn = document.getElementById('closeInfoModal');
  var titleEl  = document.getElementById('infoModalTitle');
  var kickerEl = document.getElementById('infoModalKicker');
  var tabs     = modal.querySelectorAll('[data-info-tab]');
  var panels   = modal.querySelectorAll('[data-info-panel]');

  function setInfoTab(tab) {
    var isPriv = tab === 'privacy';
    if (kickerEl) kickerEl.textContent = isPriv ? 'R88 TRADING / LEGAL' : 'R88 TRADING / HELP CENTER';
    if (titleEl) titleEl.textContent = isPriv ? 'Privacy Policy' : 'Frequently Asked Questions';
    tabs.forEach(function (b) {
      var act = b.dataset.infoTab === (isPriv ? 'privacy' : 'faq');
      b.classList.toggle('active', act);
      b.setAttribute('aria-selected', String(act));
    });
    panels.forEach(function (p) {
      p.hidden = p.dataset.infoPanel !== (isPriv ? 'privacy' : 'faq');
    });
  }

  function openInfo(tab) {
    setInfoTab(tab || 'faq');
    modal.hidden = false;
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(function () { modal.classList.add('active'); });
  }

  function closeInfo() {
    modal.classList.remove('active');
    document.body.style.overflow = '';
    setTimeout(function () {
      if (!modal.classList.contains('active')) {
        modal.hidden = true;
        modal.style.display = 'none';
      }
    }, 220);
  }

  document.addEventListener('click', function (e) {
    var trig = e.target.closest('[data-info-open]');
    if (!trig) return;
    e.preventDefault();
    openInfo(trig.getAttribute('data-info-open'));
  });

  tabs.forEach(function (b) {
    b.addEventListener('click', function () { setInfoTab(b.dataset.infoTab); });
  });

  if (closeBtn) closeBtn.addEventListener('click', closeInfo);
  modal.addEventListener('click', function (e) { if (e.target === modal) closeInfo(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) closeInfo(); });
})();
</script>
<?php endif; ?>
<script src="realtime_time.js?v=<?= (int)@filemtime(__DIR__ . '/realtime_time.js') ?>"></script>
