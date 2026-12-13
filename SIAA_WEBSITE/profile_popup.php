<?php
$popupName = trim((string) ($_SESSION['user_name'] ?? $_SESSION['name'] ?? $_SESSION['username'] ?? 'Customer'));
$popupEmail = trim((string) ($_SESSION['email'] ?? $_SESSION['user_email'] ?? $_SESSION['userEmail'] ?? 'Not added yet'));
?>
<div class="profile-popup" id="profilePopup" hidden aria-hidden="true">
  <div class="profile-popup-backdrop" data-profile-close="true"></div>
  <section class="profile-popup-card" role="dialog" aria-modal="true" aria-label="Customer profile">
    <button class="profile-popup-close" type="button" aria-label="Close profile" onclick="closeProfilePopup()">&times;</button>
    <div class="profile-popup-avatar" aria-hidden="true">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.2"></circle><path d="M5.5 20c.7-3.5 2.8-5.4 6.5-5.4s5.8 1.9 6.5 5.4"></path></svg>
    </div>
    <span class="profile-popup-eyebrow">Signed-in customer</span>
    <h2><?= e($popupName) ?></h2>
    <p class="profile-popup-email"><?= e($popupEmail) ?></p>
    <a class="profile-popup-link" href="r88_profile.php">View profile details</a>
  </section>
</div>
