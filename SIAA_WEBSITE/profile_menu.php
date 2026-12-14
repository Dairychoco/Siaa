<?php
date_default_timezone_set('Asia/Manila');
// Shared Email-Based Profile Avatar Button + In-Page Profile Popup Modal
// Works on both storefront pages (via r88_header_actions.php) and admin pages (via adm_nav.php)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pmUserId = (int)($_SESSION['user_id'] ?? 0);
$pmEmail  = trim((string)($_SESSION['email'] ?? $_SESSION['user_email'] ?? ''));
$pmRole   = trim((string)($_SESSION['role'] ?? 'user'));
$pmJoined = '';
$pmOrders = [];
$pmUnits  = 0;
$pmInqs   = [];

if ($pmUserId > 0 && isset($pdo) && $pdo instanceof PDO) {
    try {
        $uStmt = $pdo->prepare("SELECT email, role, created_at FROM users WHERE id = ?");
        $uStmt->execute([$pmUserId]);
        $uRow = $uStmt->fetch();
        if ($uRow) {
            $pmEmail  = (string)$uRow['email'];
            $pmRole   = (string)($uRow['role'] ?: 'user');
            $pmJoined = (string)($uRow['created_at'] ?? '');
        }
    } catch (PDOException $e) {}

    if ($pmEmail !== '') {
        try {
            $oStmt = $pdo->prepare(
                "SELECT orderID, orderDetails, `date`
                 FROM tbl_orderinfo
                 WHERE LOWER(email) = LOWER(?)
                 ORDER BY id DESC
                 LIMIT 5"
            );
            $oStmt->execute([$pmEmail]);
            $pmOrders = $oStmt->fetchAll();
            foreach ($pmOrders as $o) {
                if (preg_match_all('/^(\d+)\s*x\s+/im', (string)$o['orderDetails'], $m)) {
                    foreach ($m[1] as $q) $pmUnits += (int)$q;
                }
            }
        } catch (PDOException $e) {}

        try {
            $iStmt = $pdo->prepare(
                "SELECT id, channel, topic, message, created_at
                 FROM tbl_contact_messages
                 WHERE LOWER(contact_value) = LOWER(?)
                 ORDER BY id DESC
                 LIMIT 5"
            );
            $iStmt->execute([$pmEmail]);
            $pmInqs = $iStmt->fetchAll();
        } catch (PDOException $e) {}
    }
}

$pmIsAdmin   = ($pmRole === 'admin');
$pmEmailLow  = strtolower($pmEmail);
$pmInitial   = strtoupper(substr($pmEmail !== '' ? $pmEmail : 'U', 0, 1));
$pmGravatar  = $pmEmailLow !== '' ? 'https://www.gravatar.com/avatar/' . md5($pmEmailLow) . '?s=96&d=404' : '';
$pmPalette   = ['#2d5a7b', '#5a4b7a', '#2f6b55', '#8a5a32', '#6b4c5e', '#3a5f58'];
$pmBgColor   = $pmIsAdmin ? '#171b1e' : $pmPalette[abs(crc32($pmEmailLow ?: 'r88')) % count($pmPalette)];
$pmJoinedTs  = $pmJoined !== '' ? strtotime($pmJoined) : false;
$pmJoinedFmt = $pmJoinedTs ? date('M j, Y', $pmJoinedTs) : 'Active member';
$pmEsc       = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$pmCsrf      = (string)($_SESSION['csrf'] ?? '');
?>
<button
  type="button"
  class="profile-avatar-btn<?= $pmIsAdmin ? ' is-admin' : '' ?>"
  data-profile-open="1"
  aria-label="Open profile for <?= $pmEsc($pmEmail ?: 'Account') ?>"
  title="<?= $pmEsc($pmEmail ?: 'Profile') ?>"
  style="--avatar-bg: <?= $pmEsc($pmBgColor) ?>;"
>
  <span class="profile-avatar-initial" aria-hidden="true"><?= $pmEsc($pmInitial) ?></span>
  <?php if ($pmGravatar !== ''): ?>
    <img class="profile-avatar-img" src="<?= $pmEsc($pmGravatar) ?>" alt="" loading="lazy" onerror="this.remove()">
  <?php endif; ?>
</button>

<?php if (empty($GLOBALS['r88_profile_modal_rendered'])):
    $GLOBALS['r88_profile_modal_rendered'] = true;
?>
<div class="profile-modal-overlay" id="profileModal" role="dialog" aria-modal="true" aria-labelledby="profileModalEmail" hidden style="display:none;">
  <div class="profile-modal-card">
    <button type="button" class="profile-modal-close" id="closeProfileModal" aria-label="Close profile">&times;</button>

    <div class="profile-modal-banner">
      <div class="profile-modal-avatar<?= $pmIsAdmin ? ' is-admin' : '' ?>" style="--avatar-bg: <?= $pmEsc($pmBgColor) ?>;">
        <span aria-hidden="true"><?= $pmEsc($pmInitial) ?></span>
        <?php if ($pmGravatar !== ''): ?>
          <img class="profile-avatar-img" src="<?= $pmEsc($pmGravatar) ?>" alt="" onerror="this.remove()">
        <?php endif; ?>
      </div>
      <div class="profile-modal-id">
        <span class="profile-modal-kicker">R88 TRADING ACCOUNT</span>
        <h2 id="profileModalEmail"><?= $pmEsc($pmEmail ?: 'Signed-in User') ?></h2>
        <div class="profile-modal-meta">
          <span class="pm-role-pill <?= $pmIsAdmin ? 'admin' : 'user' ?>"><?= $pmIsAdmin ? 'Administrator' : 'Customer' ?></span>
          <?php if ($pmUserId > 0): ?><span>Account #<?= $pmUserId ?></span><span>&middot;</span><?php endif; ?>
          <span>Joined <?= $pmEsc($pmJoinedFmt) ?></span>
        </div>
      </div>
    </div>

    <div class="profile-modal-stats">
      <div><strong><?= count($pmOrders) ?></strong><span>Recent Orders</span></div>
      <div><strong><?= number_format($pmUnits) ?></strong><span>Units Ordered</span></div>
      <div><strong><?= count($pmInqs) ?></strong><span>Inquiries</span></div>
    </div>

    <div class="profile-modal-tabs" role="tablist" aria-label="Profile sections">
      <button type="button" class="pm-tab active" data-pm-tab="overview" role="tab" aria-selected="true">Overview &amp; Activity</button>
      <button type="button" class="pm-tab" data-pm-tab="security" role="tab" aria-selected="false">Change Password</button>
    </div>

    <div class="pm-panel" data-pm-panel="overview">
      <div class="pm-section">
        <div class="pm-section-head">
          <h3>Recent Orders</h3>
          <a href="r88_order.php">Place Order ↗</a>
        </div>
        <?php if (!$pmOrders): ?>
          <p class="pm-empty">No orders placed with this email yet.</p>
        <?php else: ?>
          <ul class="pm-list">
            <?php foreach ($pmOrders as $o):
                $ts = !empty($o['date']) ? strtotime((string)$o['date']) : false;
                $dt = $ts ? date('M j, Y', $ts) : (string)($o['date'] ?? '');
                $lines = preg_split('/\r?\n/', trim((string)$o['orderDetails']));
                $first = $lines ? $lines[0] : '';
            ?>
              <li>
                <span class="pm-badge"><?= $pmEsc($o['orderID']) ?></span>
                <span class="pm-item-text"><?= $pmEsc($first) ?></span>
                <span class="pm-item-date" data-live-ts="<?= $ts ? (int)$ts : 0 ?>"><?= $pmEsc($dt) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="pm-section">
        <div class="pm-section-head">
          <h3>Recent Inquiries</h3>
          <a href="<?= $pmIsAdmin ? 'notification.php#inquiries' : 'r88_contact.php' ?>"><?= $pmIsAdmin ? 'All Inquiries ↗' : 'Contact Us ↗' ?></a>
        </div>
        <?php if (!$pmInqs): ?>
          <p class="pm-empty">No inquiries sent from this email yet.</p>
        <?php else: ?>
          <ul class="pm-list">
            <?php foreach ($pmInqs as $iq):
                $ref = sprintf('INQ-%04d', (int)$iq['id']);
                $ts  = !empty($iq['created_at']) ? strtotime((string)$iq['created_at']) : false;
                $dt  = $ts ? date('M j, Y', $ts) : '';
            ?>
              <li>
                <span class="pm-badge neutral"><?= $pmEsc($ref) ?></span>
                <span class="pm-item-text"><?= $pmEsc($iq['topic']) ?></span>
                <span class="pm-item-date" data-live-ts="<?= $ts ? (int)$ts : 0 ?>"><?= $pmEsc($dt) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="pm-quick-links">
        <?php if ($pmIsAdmin): ?>
          <a class="pm-btn primary" href="homedb.php">Admin Dashboard ↗</a>
          <a class="pm-btn alt" href="notification.php#inquiries">View Inquiries</a>
        <?php else: ?>
          <a class="pm-btn primary" href="r88_order.php">Place an Order ↗</a>
          <a class="pm-btn alt" href="r88_contact.php">Contact Support</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="pm-panel" data-pm-panel="security" hidden>
      <div class="pm-alert" id="pmPwFeedback" role="status" hidden></div>
      <form id="pmPasswordForm" method="post" action="r88_profile.php">
        <input type="hidden" name="csrf" value="<?= $pmEsc($pmCsrf) ?>">
        <input type="hidden" name="action" value="change_password">
        <div class="pm-field">
          <label for="pmCurPw">Current Password</label>
          <input type="password" id="pmCurPw" name="current_password" autocomplete="current-password" required>
        </div>
        <div class="pm-field">
          <label for="pmNewPw">New Password</label>
          <input type="password" id="pmNewPw" name="new_password" autocomplete="new-password" placeholder="8+ chars, upper, lower, number &amp; symbol" required>
        </div>
        <div class="pm-field">
          <label for="pmConPw">Confirm New Password</label>
          <input type="password" id="pmConPw" name="confirm_password" autocomplete="new-password" required>
        </div>
        <button type="submit" class="pm-btn primary full" id="pmPwSubmit">Update Password</button>
      </form>
    </div>
  </div>
</div>
<script src="profile-popup.js?v=<?= filemtime(__DIR__ . '/profile-popup.js') ?>"></script>
<?php endif; ?>
