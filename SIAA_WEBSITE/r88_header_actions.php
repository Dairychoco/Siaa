<?php if (!empty($loggedIn)): ?>
  <?php if (empty($GLOBALS['r88_cust_notif_rendered'])):
      $GLOBALS['r88_cust_notif_rendered'] = true;
  ?>
  <div class="profile-modal-overlay" id="custNotifModal" role="dialog" aria-modal="true" aria-labelledby="custNotifTitle" hidden style="display:none;">
    <div class="profile-modal-card notif-modal-card">
      <button type="button" class="profile-modal-close" id="closeCustNotif" aria-label="Close notifications">&times;</button>

      <div class="profile-modal-banner">
        <div class="profile-modal-id">
          <span class="profile-modal-kicker">LIVE ORDER TRACKING</span>
          <h2 id="custNotifTitle">Your Notifications</h2>
          <div class="profile-modal-meta">
            <span>Updates automatically when admin changes your order status</span>
          </div>
        </div>
      </div>

      <div class="notif-modal-toolbar">
        <span class="notif-live-dot">Live Updates</span>
        <button type="button" class="pm-btn alt" id="markCustNotifRead" data-csrf="<?= e($_SESSION['csrf'] ?? '') ?>">Mark all read</button>
      </div>

      <div class="notif-modal-body" id="custNotifBody">
        <p class="pm-empty">Loading your order updates...</p>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="header-auth-actions">
    <?php if (!empty($isAdmin)): ?>
      <a class="auth-header-btn admin-dash" href="homedb.php">Dashboard</a>
    <?php endif; ?>
    <div class="notif-bell-wrap">
      <button
        type="button"
        class="notif-bell-btn"
        id="custNotifBtn"
        data-notif-open="1"
        aria-label="Order notifications"
        title="Notifications &amp; Order Tracking"
      >
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 1112 0v5l1.5 2h-15z"/><path d="M10 21h4"/></svg>
        <span class="notif-bell-badge" id="custNotifBadge" hidden>0</span>
      </button>
      <div class="bell-messenger-pop" id="bellMessengerPop" role="status" aria-live="polite" hidden></div>
    </div>
    <?php require __DIR__ . '/profile_menu.php'; ?>
    <form class="logout-form" method="post" action="logout.php">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>">
      <button class="logout-btn" type="submit">Logout</button>
    </form>
  </div>
<?php else: ?>
  <div class="header-auth-actions">
    <button type="button" class="auth-header-btn ghost" data-auth-open="login">Log In</button>
    <button type="button" class="auth-header-btn primary" data-auth-open="register">Create Account</button>
  </div>
<?php endif; ?>
