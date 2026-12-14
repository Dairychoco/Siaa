<?php
$menuName = trim((string) ($_SESSION['user_name'] ?? $_SESSION['name'] ?? $_SESSION['username'] ?? 'Customer'));
$menuEmail = trim((string) ($_SESSION['email'] ?? $_SESSION['user_email'] ?? $_SESSION['userEmail'] ?? 'Not added yet'));
?>
<details class="profile-menu">
  <summary class="profile-link" aria-label="Open profile" title="Profile">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.2"></circle><path d="M5.5 20c.7-3.5 2.8-5.4 6.5-5.4s5.8 1.9 6.5 5.4"></path></svg>
  </summary>
  <div class="profile-menu-card" role="dialog" aria-label="Customer profile">
    <div class="profile-menu-avatar" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.2"></circle><path d="M5.5 20c.7-3.5 2.8-5.4 6.5-5.4s5.8 1.9 6.5 5.4"></path></svg></div>
    <span class="profile-menu-eyebrow"><?= !empty($isAdmin) ? 'Signed-in administrator' : 'Signed-in customer' ?></span>
    <h2><?= e($menuName) ?></h2>
    <p><?= e($menuEmail) ?></p>
    <a href="r88_profile.php">View profile details</a>
  </div>
</details>
