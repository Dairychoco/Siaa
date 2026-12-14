<?php if (empty($GLOBALS['r88_info_modal_rendered'])):
    $GLOBALS['r88_info_modal_rendered'] = true;
?>
<div class="info-modal-overlay" id="infoModal" role="dialog" aria-modal="true" aria-labelledby="infoModalTitle" hidden style="display:none;">
  <div class="info-modal-card">
    <button type="button" class="info-modal-close" id="closeInfoModal" aria-label="Close popup">&times;</button>

    <div class="info-modal-head">
      <span class="info-modal-kicker" id="infoModalKicker">R88 TRADING / HELP CENTER</span>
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
            <summary>What payment methods are accepted?</summary>
            <p>We accept <strong>Cash on Delivery (COD)</strong>, <strong>GCash / E-Wallet</strong>, and <strong>Bank Transfer</strong>. Choose your preferred payment method during checkout.</p>
          </details>
          <details class="info-faq-item">
            <summary>Do you offer custom cut lengths and sizes?</summary>
            <p>Yes. Long-span roofing sheets, architectural glass, polycarbonate sheets, and aluminum profiles can be prepared to your project dimensions. Add your measurements in Order Notes or message us via Contact Us.</p>
          </details>
          <details class="info-faq-item">
            <summary>How can I track my active order status?</summary>
            <p>Open your <strong>Profile</strong> popup and tap <strong>My Orders</strong>, or click the <strong>Notification Bell</strong> icon in the header to track live status updates (Order Received, Processing, Ready for Delivery, Completed).</p>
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
            <p>When you register an account, place an order, or submit a Contact Us inquiry, R88 Trading collects only the details needed to process your request: your email address, full name, mobile number, delivery address, payment method, and ordered material details.</p>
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
