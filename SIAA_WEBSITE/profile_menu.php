<?php
date_default_timezone_set('Asia/Manila');
// Shared Email-Based Profile Avatar Button + In-Page Profile Popup Modal
// Works on both storefront pages (via r88_header_actions.php) and admin pages (via adm_nav.php)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pmUserId   = (int)($_SESSION['user_id'] ?? 0);
$pmEmail    = trim((string)($_SESSION['email'] ?? $_SESSION['user_email'] ?? ''));
$pmUsername = trim((string)($_SESSION['username'] ?? ''));
$pmPhone    = '';
$pmRole     = trim((string)($_SESSION['role'] ?? 'user'));
$pmJoined   = '';
$pmOrders   = [];
$pmUnits    = 0;
$pmInqs     = [];
$pmStatusCounts = [
    'Order Received' => 0,
    'Processing'     => 0,
    'To Receive'     => 0,
    'Completed'      => 0,
];
$pmOrdersSeenTs = (int)($_SESSION['cust_orders_seen_ts'] ?? 0);
$pmOrdersUnread = 0;

$pmEmailVerified = false;
if ($pmUserId > 0 && isset($pdo) && $pdo instanceof PDO) {
    try {
        $uStmt = $pdo->prepare("SELECT username, email, email_verified_at, phone, role, created_at FROM users WHERE id = ?");
        $uStmt->execute([$pmUserId]);
        $uRow = $uStmt->fetch();
        if ($uRow) {
            $pmEmail         = (string)$uRow['email'];
            $pmUsername      = trim((string)($uRow['username'] ?? '')) ?: explode('@', $pmEmail)[0];
            $pmPhone         = trim((string)($uRow['phone'] ?? ''));
            $pmRole          = (string)($uRow['role'] ?: 'user');
            $pmJoined        = (string)($uRow['created_at'] ?? '');
            $pmEmailVerified = !empty($uRow['email_verified_at']);
        }
    } catch (PDOException $e) {}

    if ($pmEmail !== '') {
        try {
            $oStmt = $pdo->prepare(
                "SELECT id, orderID, orderDetails, `date`, orderStatus, paymentMethod, orderTotal, statusUpdatedAt, trackToken
                 FROM tbl_orderinfo
                 WHERE LOWER(email) = LOWER(?)
                 ORDER BY id DESC
                 LIMIT 25"
            );
            $oStmt->execute([$pmEmail]);
            $pmOrders = $oStmt->fetchAll();
            foreach ($pmOrders as $o) {
                $stRaw = trim((string)($o['orderStatus'] ?? 'Order Received')) ?: 'Order Received';
                $st = ($stRaw === 'Ready for Delivery') ? 'To Receive' : $stRaw;
                if (isset($pmStatusCounts[$st])) {
                    $pmStatusCounts[$st]++;
                }
                $cTs = !empty($o['date']) ? (int)strtotime((string)$o['date']) : 0;
                $uTs = !empty($o['statusUpdatedAt']) ? (int)strtotime((string)$o['statusUpdatedAt']) : 0;
                if (max($cTs, $uTs) > $pmOrdersSeenTs) {
                    $pmOrdersUnread++;
                }
                if (preg_match_all('/^(\d+)\s*x\s+/im', (string)$o['orderDetails'], $m)) {
                    foreach ($m[1] as $q) $pmUnits += (int)$q;
                }
            }
        } catch (PDOException $e) {}

        try {
            $iStmt = $pdo->prepare(
                "SELECT id, channel, topic, message, created_at
                 FROM tbl_contact_messages
                 WHERE user_id = ? OR LOWER(contact_value) = LOWER(?)
                 ORDER BY id DESC
                 LIMIT 5"
            );
            $iStmt->execute([$pmUserId, $pmEmail]);
            $pmInqs = $iStmt->fetchAll();
        } catch (PDOException $e) {}
    }
}

$pmDisplayName = $pmUsername !== '' ? $pmUsername : ($pmEmail !== '' ? explode('@', $pmEmail)[0] : 'Member');
$pmActiveCount = $pmOrdersUnread;
$pmIsAdmin     = ($pmRole === 'admin');
$pmEmailLow    = strtolower($pmEmail);
$pmInitial     = strtoupper(substr($pmDisplayName, 0, 1));
$pmGravatar    = $pmEmailLow !== '' ? 'https://www.gravatar.com/avatar/' . md5($pmEmailLow) . '?s=96&d=404' : '';
$pmPalette     = ['#2d5a7b', '#5a4b7a', '#2f6b55', '#8a5a32', '#6b4c5e', '#3a5f58'];
$pmBgColor     = $pmIsAdmin ? '#171b1e' : $pmPalette[abs(crc32($pmEmailLow ?: 'r88')) % count($pmPalette)];
$pmJoinedTs    = $pmJoined !== '' ? strtotime($pmJoined) : false;
$pmJoinedFmt   = $pmJoinedTs ? date('M j, Y', $pmJoinedTs) : 'Active member';
$pmEsc         = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$pmCsrf        = (string)($_SESSION['csrf'] ?? '');

$ttStatuses = [
    'Order Received' => [
        'label' => 'To Confirm',
        'svg'   => '<rect x="5" y="4" width="14" height="16" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>',
    ],
    'Processing' => [
        'label' => 'Processing',
        'svg'   => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>',
    ],
    'To Receive' => [
        'label' => 'To Receive',
        'svg'   => '<path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
    ],
    'Completed' => [
        'label' => 'Completed',
        'svg'   => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.3 2.3 4.7-5.1"/>',
    ],
];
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
        <h2 id="profileModalEmail"><?= $pmEsc($pmDisplayName) ?></h2>
        <div class="profile-modal-meta">
          <span class="pm-role-pill <?= $pmIsAdmin ? 'admin' : 'user' ?>"><?= $pmIsAdmin ? 'Administrator' : 'Customer' ?></span>
          <span>Joined <?= $pmEsc($pmJoinedFmt) ?></span>
        </div>
      </div>
    </div>

    <div class="profile-modal-stats">
      <div><strong id="pmStatOrders"><?= count($pmOrders) ?></strong><span>Total Orders</span></div>
      <div><strong id="pmStatUnits"><?= number_format($pmUnits) ?></strong><span>Units Ordered</span></div>
      <div><strong id="pmStatInqs"><?= count($pmInqs) ?></strong><span>Inquiries</span></div>
    </div>

    <div class="profile-modal-tabs" role="tablist" aria-label="Profile sections">
      <button type="button" class="pm-tab active" data-pm-tab="overview" role="tab" aria-selected="true">Overview</button>
      <button type="button" class="pm-tab" data-pm-tab="orders" role="tab" aria-selected="false">
        My Orders
        <span class="pm-tab-badge" id="pmOrdersTabBadge" <?= $pmActiveCount > 0 ? '' : 'hidden' ?>><?= $pmActiveCount ?></span>
      </button>
    </div>

    <!-- OVERVIEW TAB -->
    <div class="pm-panel" data-pm-panel="overview">
      <!-- TikTok Shop-Style Quick Order Status Strip -->
      <div class="pm-section">
        <div class="pm-section-head">
          <h3>My Orders</h3>
          <button type="button" class="pm-link-btn" data-open-orders-filter="All">View All &rsaquo;</button>
        </div>
        <div class="tt-status-bar compact">
          <?php foreach ($ttStatuses as $statusKey => $meta):
              $cnt = (int)($pmStatusCounts[$statusKey] ?? 0);
          ?>
            <button type="button" class="tt-status-btn" data-open-orders-filter="<?= $pmEsc($statusKey) ?>">
              <span class="tt-ic-wrap">
                <svg viewBox="0 0 24 24" aria-hidden="true"><?= $meta['svg'] ?></svg>
                <span class="tt-count-badge" data-tt-count="<?= $pmEsc($statusKey) ?>" <?= $cnt > 0 ? '' : 'hidden' ?>><?= $cnt ?></span>
              </span>
              <span class="tt-label"><?= $pmEsc($meta['label']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="pm-section">
        <div class="pm-section-head">
          <h3>Recent Inquiries</h3>
          <a href="<?= $pmIsAdmin ? 'notification.php#inquiries' : 'r88_contact.php' ?>"><?= $pmIsAdmin ? 'All Inquiries ↗' : 'Contact Us ↗' ?></a>
        </div>
        <div id="pmRecentInqsWrap">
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
      </div>

      <!-- Account Menu: Dashboard (Admin), Settings, Support, Help -->
      <div class="pm-section">
        <div class="pm-section-head">
          <h3>Account &amp; Support</h3>
        </div>
        <div class="pm-menu-grid">
          <?php if ($pmIsAdmin): ?>
            <a class="pm-menu-item is-gold" href="homedb.php">
              <span class="pm-menu-ic" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
              </span>
              <span><strong>Admin Dashboard</strong><small>Manage orders &amp; stock</small></span>
            </a>
          <?php endif; ?>

          <button type="button" class="pm-menu-item" data-pm-open-settings="1">
            <span class="pm-menu-ic" aria-hidden="true">
              <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
            </span>
            <span><strong>Settings</strong><small>Password &amp; privacy</small></span>
          </button>

          <a class="pm-menu-item" href="<?= $pmIsAdmin ? 'notification.php#inquiries' : 'r88_contact.php' ?>">
            <span class="pm-menu-ic" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
            </span>
            <span><strong>Support</strong><small><?= $pmIsAdmin ? 'Customer inquiries' : 'Email or SMS us' ?></small></span>
          </a>

          <button type="button" class="pm-menu-item" data-pm-open-help="faq">
            <span class="pm-menu-ic" aria-hidden="true">
              <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </span>
            <span><strong>Help &amp; FAQs</strong><small>Ordering &amp; delivery guide</small></span>
          </button>
        </div>
      </div>

      <div class="pm-quick-links">
        <button type="button" class="pm-btn primary" data-open-orders-filter="All">Track My Orders</button>
        <a class="pm-btn alt" href="r88_order.php">Place New Order ↗</a>
      </div>
    </div>

    <!-- MY ORDERS TAB (TikTok Shop Style) -->
    <div class="pm-panel" data-pm-panel="orders" hidden>
      <div class="tt-status-bar" id="pmOrdersStatusBar" role="tablist" aria-label="Filter orders by status">
        <?php foreach ($ttStatuses as $statusKey => $meta):
            $cnt = (int)($pmStatusCounts[$statusKey] ?? 0);
        ?>
          <button type="button" class="tt-status-btn" data-order-filter="<?= $pmEsc($statusKey) ?>">
            <span class="tt-ic-wrap">
              <svg viewBox="0 0 24 24" aria-hidden="true"><?= $meta['svg'] ?></svg>
              <span class="tt-count-badge" data-tt-count="<?= $pmEsc($statusKey) ?>" <?= $cnt > 0 ? '' : 'hidden' ?>><?= $cnt ?></span>
            </span>
            <span class="tt-label"><?= $pmEsc($meta['label']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="tt-orders-toolbar">
        <button type="button" class="tt-all-pill active" id="pmOrdersAllPill" data-order-filter="All">All Orders</button>
        <a href="r88_order.php" class="tt-new-order-link">+ Place New Order</a>
      </div>

      <div class="tt-orders-list" id="pmOrdersList">
        <?php if (!$pmOrders): ?>
          <p class="pm-empty">You haven't placed any orders yet. Tap <strong>+ Place New Order</strong> to get started.</p>
        <?php else: ?>
          <?php
            $steps = ['Order Received', 'Processing', 'To Receive', 'Completed'];
            foreach ($pmOrders as $o):
                $statusRaw = trim((string)($o['orderStatus'] ?? 'Order Received')) ?: 'Order Received';
                $status = ($statusRaw === 'Ready for Delivery') ? 'To Receive' : $statusRaw;
                $stepIdx = array_search($status, $steps, true);
                if ($stepIdx === false) $stepIdx = 0;
                $isDone = ($status === 'Completed');
                $createdTs = !empty($o['date']) ? (int)strtotime((string)$o['date']) : 0;
                $updatedTs = !empty($o['statusUpdatedAt']) ? (int)strtotime((string)$o['statusUpdatedAt']) : 0;
                $actTs = max($createdTs, $updatedTs);
                $rawDet = trim((string)$o['orderDetails']);
                $itemPart = explode("\n\nNotes:", $rawDet)[0];
                $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $itemPart))));
                $first = $lines ? $lines[0] : 'Material order';
                $extra = count($lines) > 1 ? ' (+' . (count($lines) - 1) . ' more)' : '';
                $pmMethod = trim((string)($o['paymentMethod'] ?? 'Cash on Delivery')) ?: 'Cash on Delivery';
                $oTotal = (float)($o['orderTotal'] ?? 0);
                $tTok   = trim((string)($o['trackToken'] ?? ''));
                $tUrl   = $tTok !== '' ? ('r88_track.php?order=' . rawurlencode((string)$o['orderID']) . '&token=' . rawurlencode($tTok)) : '';
          ?>
            <article class="track-card<?= $tUrl !== '' ? ' is-clickable' : '' ?>" data-status="<?= $pmEsc($status) ?>"<?= $tUrl !== '' ? ' data-track-url="' . $pmEsc($tUrl) . '"' : '' ?>>
              <div class="track-head">
                <span class="pm-badge"><?= $pmEsc($o['orderID']) ?></span>
                <span class="track-status<?= $isDone ? ' done' : '' ?>"><?= $pmEsc($status) ?></span>
              </div>
              <p class="track-summary"><?= $pmEsc($first . $extra) ?></p>
              <div class="track-progress" aria-label="Order progress">
                <?php for ($i = 0; $i < 4; $i++): ?>
                  <span class="track-step<?= $i <= $stepIdx ? ' done' : '' ?>"></span>
                <?php endfor; ?>
              </div>
              <div class="track-meta-row">
                <span class="track-pay-pill"><?= $pmEsc($pmMethod) ?></span>
                <strong class="track-total"><?= $oTotal > 0 ? '&#8369;' . number_format($oTotal, 2) : 'Quote on review' ?></strong>
              </div>
              <div class="track-foot">
                <span data-live-ts="<?= $actTs ?>"><?= $actTs ? $pmEsc(date('M j, Y', $actTs)) : '' ?></span>
                <?php if ($tUrl !== ''): ?>
                  <a href="<?= $pmEsc($tUrl) ?>" class="track-open-link">Track Status &rsaquo;</a>
                <?php else: ?>
                  <span><?= $actTs ? $pmEsc(date('M j, Y · g:i A', $actTs)) : '' ?></span>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- SETTINGS PANEL (Unified Personal Information & Password Form) -->
    <div class="pm-panel" data-pm-panel="settings" hidden>
      <div class="pm-settings-topbar">
        <button type="button" class="pm-back-btn" data-pm-back-overview="1">&larr; Back to Overview</button>
        <span class="pm-settings-title">Account Settings</span>
      </div>

      <div class="pm-alert" id="pmSettingsFeedback" role="status" hidden></div>

      <form id="pmSettingsForm" method="post" action="r88_profile.php">
        <input type="hidden" name="csrf" value="<?= $pmEsc($pmCsrf) ?>">
        <input type="hidden" name="action" value="save_account_settings">

        <div class="pm-settings-group">
          <div class="pm-section-head">
            <h3>Personal Information</h3>
            <span class="pm-verify-tag<?= $pmEmailVerified ? ' is-verified' : '' ?>" id="pmEmailVerifiedTag">
              <?= $pmEmailVerified ? 'Email Verified &#10003;' : 'Verification Required' ?>
            </span>
          </div>

          <div class="pm-field">
            <label for="pmEditUsername">Username</label>
            <input type="text" id="pmEditUsername" name="username" value="<?= $pmEsc($pmDisplayName) ?>" minlength="3" maxlength="30" required>
          </div>

          <div class="pm-field">
            <label for="pmEditEmail">Email Address</label>
            <div class="pm-verify-row">
              <input type="email" id="pmEditEmail" name="email" value="<?= $pmEsc($pmEmail) ?>" maxlength="255" required>
              <button type="button" class="pm-btn alt pm-send-code-btn" id="pmSendCodeBtn">Send Email Code</button>
            </div>
            <small class="pm-field-hint" id="pmResendHint" hidden></small>
          </div>

          <div class="pm-field pm-code-reveal" id="pmVerifyCodeWrap" hidden>
            <label for="pmVerifyCode">6-Digit Email Verification Code</label>
            <input type="text" id="pmVerifyCode" name="verification_code" inputmode="numeric" maxlength="6" placeholder="Enter 6-digit code sent to your email">
          </div>

          <div class="pm-field" style="margin-bottom:0;">
            <label for="pmEditPhone">Mobile Number <span class="pm-opt">(optional — for SMS order alerts)</span></label>
            <input type="tel" id="pmEditPhone" name="phone" value="<?= $pmEsc(substr(preg_replace('/\D+/', '', $pmPhone), 0, 11)) ?>" placeholder="09171234567" maxlength="11" inputmode="numeric" pattern="[0-9]{11}" oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)">
          </div>
        </div>

        <div class="pm-settings-group">
          <div class="pm-section-head">
            <h3>Change Password</h3>
            <span class="pm-opt-badge">Optional</span>
          </div>

          <div class="pm-field">
            <label for="pmCurPw">Current Password</label>
            <input type="password" id="pmCurPw" name="current_password" autocomplete="current-password" placeholder="Required only when changing password">
          </div>
          <div class="pm-field-grid">
            <div class="pm-field" style="margin-bottom:0;">
              <label for="pmNewPw">New Password</label>
              <input type="password" id="pmNewPw" name="new_password" autocomplete="new-password" placeholder="8+ chars, A-z, 0-9, symbol">
            </div>
            <div class="pm-field" style="margin-bottom:0;">
              <label for="pmConPw">Confirm Password</label>
              <input type="password" id="pmConPw" name="confirm_password" autocomplete="new-password" placeholder="Re-enter new password">
            </div>
          </div>
        </div>

        <button type="submit" class="pm-btn primary full" id="pmSettingsSubmit">Save Account Changes</button>
      </form>

      <div class="pm-settings-links">
        <button type="button" class="pm-btn alt" data-pm-open-help="privacy">Privacy Policy</button>
        <button type="button" class="pm-btn alt" data-pm-open-help="faq">Help &amp; FAQs</button>
        <a class="pm-btn alt" href="<?= $pmIsAdmin ? 'notification.php#inquiries' : 'r88_contact.php' ?>">Contact Support</a>
      </div>
    </div>

    <!-- Profile Modal Footer: Logout (Both Admin & Customers) -->
    <div class="pm-modal-footer">
      <form method="post" action="logout.php" class="pm-logout-form">
        <input type="hidden" name="csrf" value="<?= $pmEsc($pmCsrf) ?>">
        <button type="submit" class="pm-logout-btn">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Log Out
        </button>
      </form>
    </div>
  </div>
</div>
<script src="profile-popup.js?v=<?= filemtime(__DIR__ . '/profile-popup.js') ?>"></script>
<?php endif; ?>
