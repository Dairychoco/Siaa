<?php
date_default_timezone_set('Asia/Manila');
$requireAuth = true;
require_once __DIR__ . '/r88_bootstrap.php';
require_once __DIR__ . '/r88_notify_service.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
$userRecord = null;
if ($pdo && $userId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT id, username, email, phone, role, created_at FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $userRecord = $stmt->fetch();
    } catch (PDOException $e) {
        $userRecord = null;
    }
}

$profileEmail    = (string)($userRecord['email'] ?? $_SESSION['email'] ?? '');
$profileUsername = trim((string)($userRecord['username'] ?? '')) ?: explode('@', $profileEmail)[0];
$profilePhone    = trim((string)($userRecord['phone'] ?? ''));
$profileRole     = (string)($userRecord['role'] ?? ($isAdmin ? 'admin' : 'user'));
$isAdminUser     = ($profileRole === 'admin');
$joinedRaw       = (string)($userRecord['created_at'] ?? '');
$joinedTs        = $joinedRaw !== '' ? strtotime($joinedRaw) : false;
$joinedLabel     = $joinedTs ? date('M j, Y', $joinedTs) : '—';
$initial         = strtoupper(substr(trim($profileUsername ?: $profileEmail), 0, 1) ?: 'U');

// Handle AJAX / POST actions: send_verify_code, update_personal_details, change_password
$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_verify_code') {
    header('Content-Type: application/json; charset=utf-8');
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        echo json_encode(['ok' => false, 'msg' => 'Session expired. Please refresh and try again.']);
        exit;
    }
    $targetEmail = trim((string)($_POST['email'] ?? $profileEmail));
    $targetUser  = trim((string)($_POST['username'] ?? ''));
    if ($targetUser === '' || !preg_match('/^[A-Za-z0-9._-]{3,30}$/', $targetUser)) {
        $targetUser = $profileUsername;
    }
    if (!filter_var($targetEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($targetEmail) > 255) {
        echo json_encode(['ok' => false, 'msg' => 'Please enter a valid email address to verify.']);
        exit;
    }
    try {
        // Anti-spam: 130s cooldown + max 5 codes per hour per user
        $lastSent = $pdo->prepare("SELECT UNIX_TIMESTAMP(created_at) FROM tbl_verification_codes WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $lastSent->execute([$userId]);
        $lastTs = (int)($lastSent->fetchColumn() ?: 0);
        if ($lastTs > 0 && (time() - $lastTs) < 130) {
            $wait = 130 - (time() - $lastTs);
            echo json_encode(['ok' => false, 'retryAfter' => $wait, 'msg' => "Please wait {$wait} seconds before resending a verification code."]);
            exit;
        }
        $hrCnt = $pdo->prepare("SELECT COUNT(*) FROM tbl_verification_codes WHERE user_id = ? AND created_at >= (NOW() - INTERVAL 1 HOUR)");
        $hrCnt->execute([$userId]);
        if ((int)$hrCnt->fetchColumn() >= 5) {
            echo json_encode(['ok' => false, 'msg' => 'You have reached the hourly limit of 5 verification codes. Please try again later.']);
            exit;
        }

        $sent = r88SendVerificationCode($pdo, $userId, 'email', $targetEmail, $targetUser, 'profile_update');
        if (!empty($sent['delivered'])) {
            $msg = "Verification code sent to {$targetEmail}. Check your inbox or spam folder.";
        } else {
            $msg = "Verification code ready for {$targetEmail}: {$sent['demoCode']} (valid for 10 minutes).";
        }
        echo json_encode(['ok' => true, 'delivered' => !empty($sent['delivered']), 'retryAfter' => 130, 'msg' => $msg, 'provider' => $sent['provider'], 'sentAt' => $sent['sentAt']]);
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'msg' => 'Unable to send email verification code right now.']);
    }
    exit;
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['save_account_settings', 'update_personal_details'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    $newUsername = trim((string)($_POST['username'] ?? ''));
    $newEmail    = trim((string)($_POST['email'] ?? ''));
    $newPhone    = trim((string)($_POST['phone'] ?? ''));
    $otpCode     = trim((string)($_POST['verification_code'] ?? ''));
    $currentPw   = (string)($_POST['current_password'] ?? '');
    $newPw       = (string)($_POST['new_password'] ?? '');
    $confirmPw   = (string)($_POST['confirm_password'] ?? '');
    $wantsPw     = ($currentPw !== '' || $newPw !== '' || $confirmPw !== '');
    $detailsChanged = (
        strcasecmp($newUsername, $profileUsername) !== 0 ||
        strcasecmp($newEmail, $profileEmail) !== 0 ||
        $newPhone !== $profilePhone
    );

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        echo json_encode(['ok' => false, 'msg' => 'Session expired. Please refresh and try again.']);
        exit;
    }
    if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $newUsername)) {
        echo json_encode(['ok' => false, 'msg' => 'Username must be 3–30 characters (letters, numbers, ., _, -).']);
        exit;
    }
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($newEmail) > 255) {
        echo json_encode(['ok' => false, 'msg' => 'Please enter a valid email address.']);
        exit;
    }
    if ($newPhone !== '') {
        $digits = preg_replace('/\D+/', '', $newPhone);
        if (strlen($digits) < 7 || strlen($digits) > 15) {
            echo json_encode(['ok' => false, 'msg' => 'Please enter a valid mobile number (7–15 digits) or leave blank.']);
            exit;
        }
    }

    // Require email verification code when updating personal details or verifying email
    $needsOtp = ($detailsChanged || $otpCode !== '' || !$wantsPw);
    if ($needsOtp && !r88VerifyCode($pdo, $userId, $otpCode, 'profile_update')) {
        echo json_encode(['ok' => false, 'msg' => 'Please click "Send Email Code" and enter the valid 6-digit code to save changes.']);
        exit;
    }

    // Validate password change if any password field was provided
    if ($wantsPw) {
        if ($newPw !== $confirmPw) {
            echo json_encode(['ok' => false, 'msg' => 'New password and confirmation do not match.']);
            exit;
        }
        if (
            strlen($newPw) < 8
            || !preg_match('/[A-Z]/', $newPw)
            || !preg_match('/[a-z]/', $newPw)
            || !preg_match('/[0-9]/', $newPw)
            || !preg_match('/[^A-Za-z0-9]/', $newPw)
        ) {
            echo json_encode(['ok' => false, 'msg' => 'New password must be 8+ characters with uppercase, lowercase, a number, and a special character.']);
            exit;
        }
        $pStmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $pStmt->execute([$userId]);
        $hash = (string)($pStmt->fetchColumn() ?: '');
        if ($hash === '' || !password_verify($currentPw, $hash)) {
            echo json_encode(['ok' => false, 'msg' => 'Current password is incorrect.']);
            exit;
        }
    }

    try {
        $chkU = $pdo->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?) AND id <> ? LIMIT 1");
        $chkU->execute([$newUsername, $userId]);
        if ($chkU->fetch()) {
            echo json_encode(['ok' => false, 'msg' => 'That username is already taken.']);
            exit;
        }
        $chkE = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1");
        $chkE->execute([$newEmail, $userId]);
        if ($chkE->fetch()) {
            echo json_encode(['ok' => false, 'msg' => 'That email address is already registered to another account.']);
            exit;
        }

        if ($wantsPw) {
            $pdo->prepare("UPDATE users SET username = ?, email = ?, email_verified_at = COALESCE(email_verified_at, NOW()), phone = ?, password_hash = ? WHERE id = ?")
                ->execute([$newUsername, $newEmail, $newPhone !== '' ? $newPhone : null, password_hash($newPw, PASSWORD_DEFAULT), $userId]);
        } else {
            $pdo->prepare("UPDATE users SET username = ?, email = ?, email_verified_at = NOW(), phone = ? WHERE id = ?")
                ->execute([$newUsername, $newEmail, $newPhone !== '' ? $newPhone : null, $userId]);
        }

        $_SESSION['email']    = $newEmail;
        $_SESSION['username'] = $newUsername;

        $okMsg = $wantsPw
            ? 'Account settings and password updated successfully.'
            : 'Email confirmed and personal information saved.';

        echo json_encode([
            'ok'       => true,
            'msg'      => $okMsg,
            'username' => $newUsername,
            'email'    => $newEmail,
            'phone'    => $newPhone,
            'verified' => true,
            'pwUpdated'=> $wantsPw,
            'initial'  => strtoupper(substr($newUsername, 0, 1) ?: 'U'),
        ]);
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'msg' => 'Unable to save account settings right now.']);
    }
    exit;
}
$pwFlash = null;
if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $currentPw = (string)($_POST['current_password'] ?? '');
    $newPw     = (string)($_POST['new_password'] ?? '');
    $confirmPw = (string)($_POST['confirm_password'] ?? '');

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $pwFlash = ['type' => 'err', 'msg' => 'Session expired. Please refresh and try again.'];
    } elseif ($newPw !== $confirmPw) {
        $pwFlash = ['type' => 'err', 'msg' => 'New password and confirmation do not match.'];
    } elseif (
        strlen($newPw) < 8
        || !preg_match('/[A-Z]/', $newPw)
        || !preg_match('/[a-z]/', $newPw)
        || !preg_match('/[0-9]/', $newPw)
        || !preg_match('/[^A-Za-z0-9]/', $newPw)
    ) {
        $pwFlash = ['type' => 'err', 'msg' => 'New password must be 8+ characters with uppercase, lowercase, a number, and a special character.'];
    } else {
        try {
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $hash = (string)($stmt->fetchColumn() ?: '');
            if ($hash === '' || !password_verify($currentPw, $hash)) {
                $pwFlash = ['type' => 'err', 'msg' => 'Current password is incorrect.'];
            } else {
                $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
                    ->execute([password_hash($newPw, PASSWORD_DEFAULT), $userId]);
                $pwFlash = ['type' => 'ok', 'msg' => 'Your password has been updated.'];
            }
        } catch (PDOException $e) {
            $pwFlash = ['type' => 'err', 'msg' => 'Unable to update password right now.'];
        }
    }
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'  => ($pwFlash['type'] ?? '') === 'ok',
            'msg' => $pwFlash['msg'] ?? 'Unable to update password.',
        ]);
        exit;
    }
    $_SESSION['profile_flash'] = $pwFlash;
    header('Location: r88_profile.php');
    exit;
}

$pwFlash = $_SESSION['profile_flash'] ?? null;
unset($_SESSION['profile_flash']);

// Load user's own orders & inquiries
$myOrders = [];
$myTotalUnits = 0;
$myInquiries = [];

if ($pdo && $profileEmail !== '') {
    try {
        $oStmt = $pdo->prepare(
            "SELECT orderID, orderDetails, `date`
             FROM tbl_orderinfo
             WHERE LOWER(email) = LOWER(?)
             ORDER BY id DESC
             LIMIT 10"
        );
        $oStmt->execute([$profileEmail]);
        $myOrders = $oStmt->fetchAll();

        foreach ($myOrders as $ord) {
            if (preg_match_all('/^(\d+)\s*x\s+/im', (string)$ord['orderDetails'], $m)) {
                foreach ($m[1] as $q) {
                    $myTotalUnits += (int)$q;
                }
            }
        }
    } catch (PDOException $e) {
        $myOrders = [];
    }

    try {
        $iStmt = $pdo->prepare(
            "SELECT id, channel, topic, message, created_at
             FROM tbl_contact_messages
             WHERE LOWER(contact_value) = LOWER(?)
             ORDER BY id DESC
             LIMIT 10"
        );
        $iStmt->execute([$profileEmail]);
        $myInquiries = $iStmt->fetchAll();
    } catch (PDOException $e) {
        $myInquiries = [];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · My Profile</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="profile.css?v=<?= filemtime(__DIR__ . '/profile.css') ?>">
<link rel="stylesheet" href="profile-menu.css?v=<?= filemtime(__DIR__ . '/profile-menu.css') ?>">
<link rel="stylesheet" href="auth_modal.css?v=<?= filemtime(__DIR__ . '/auth_modal.css') ?>">
<link rel="stylesheet" href="site_footer.css?v=<?= filemtime(__DIR__ . '/site_footer.css') ?>">
</head>
<body>

<header class="site-header">
  <a class="brand" href="r88_home.php" aria-label="<?= e($siteName) ?> home">
    <img src="logo.png" alt="<?= e($siteName) ?>">
  </a>
  <nav class="site-nav" aria-label="Main navigation">
    <a href="r88_home.php">Home</a>
    <a href="r88_products.php">Products</a>
    <a href="r88_projects.php">Projects</a>
    <a href="r88_about.php">About</a>
    <a href="r88_contact.php">Contact</a>
    <a href="r88_order.php">Order</a>
  </nav>
  <?php require __DIR__ . '/r88_header_actions.php'; ?>
</header>

<main class="profile-shell">
  <section class="profile-banner">
    <div class="profile-id-wrap">
      <div class="profile-avatar" aria-hidden="true"><?= e($initial) ?></div>
      <div>
        <span class="profile-eyebrow">R88 TRADING ACCOUNT</span>
        <h1><?= e($profileEmail) ?></h1>
        <div class="profile-meta">
          <span class="role-pill <?= $isAdminUser ? 'admin' : 'user' ?>"><?= $isAdminUser ? 'Administrator' : 'Customer' ?></span>
          <span>Account #<?= $userId ?></span>
          <span>&middot;</span>
          <span>Member since <?= e($joinedLabel) ?></span>
        </div>
      </div>
    </div>

    <div class="profile-actions">
      <?php if ($isAdminUser): ?>
        <a class="btn primary" href="homedb.php">Admin Dashboard ↗</a>
        <a class="btn ghost" href="notification.php#inquiries">View Inquiries</a>
      <?php else: ?>
        <a class="btn primary" href="r88_order.php">Place an Order ↗</a>
        <a class="btn ghost" href="r88_contact.php">Contact Support</a>
      <?php endif; ?>
    </div>
  </section>

  <section class="profile-stats" aria-label="Account summary">
    <div class="p-stat">
      <span>Orders Placed</span>
      <b><?= count($myOrders) ?></b>
      <small>Linked to your account email</small>
    </div>
    <div class="p-stat">
      <span>Units Ordered</span>
      <b><?= number_format($myTotalUnits) ?></b>
      <small>Total material units requested</small>
    </div>
    <div class="p-stat">
      <span>Inquiries Sent</span>
      <b><?= count($myInquiries) ?></b>
      <small>Messages sent via Contact Us</small>
    </div>
  </section>

  <div class="profile-grid">
    <div class="profile-stack">
      <!-- My Recent Orders -->
      <section class="p-card">
        <div class="p-card-head">
          <h2>My Recent Orders</h2>
          <a class="p-card-link" href="r88_order.php">New Order ↗</a>
        </div>
        <?php if (!$myOrders): ?>
          <div class="p-empty">You haven't placed any orders with this email yet.</div>
        <?php else: ?>
          <div class="p-table-wrap">
            <table class="p-table">
              <thead>
                <tr><th>Order ID</th><th>Summary</th><th>Date</th></tr>
              </thead>
              <tbody>
              <?php foreach ($myOrders as $ord):
                  $ts = !empty($ord['date']) ? strtotime((string)$ord['date']) : false;
                  $d  = $ts ? date('M j, Y', $ts) : (string)($ord['date'] ?? '');
                  $lines = preg_split('/\r?\n/', trim((string)$ord['orderDetails']));
                  $preview = $lines ? $lines[0] : '';
                  $extra = count($lines) > 1 ? ' (+' . (count($lines) - 1) . ' more)' : '';
              ?>
                <tr>
                  <td><span class="p-badge"><?= e((string)$ord['orderID']) ?></span></td>
                  <td><?= e($preview . $extra) ?></td>
                  <td style="white-space:nowrap;" data-live-ts="<?= $ts ? (int)$ts : 0 ?>"><?= e($d) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <!-- My Inquiries -->
      <section class="p-card">
        <div class="p-card-head">
          <h2>My Sent Inquiries</h2>
          <a class="p-card-link" href="r88_contact.php">Send Message ↗</a>
        </div>
        <?php if (!$myInquiries): ?>
          <div class="p-empty">No inquiries sent from this email yet.</div>
        <?php else: ?>
          <div class="p-table-wrap">
            <table class="p-table">
              <thead>
                <tr><th>Reference</th><th>Topic &amp; Message</th><th>Date</th></tr>
              </thead>
              <tbody>
              <?php foreach ($myInquiries as $inq):
                  $ref = sprintf('INQ-%04d', (int)$inq['id']);
                  $ts  = !empty($inq['created_at']) ? strtotime((string)$inq['created_at']) : false;
                  $d   = $ts ? date('M j, Y', $ts) : (string)$inq['created_at'];
              ?>
                <tr>
                  <td style="white-space:nowrap;">
                    <span class="p-badge <?= ($inq['channel'] ?? 'email') === 'sms' ? 'sms' : '' ?>"><?= e($ref) ?></span>
                  </td>
                  <td>
                    <strong><?= e((string)$inq['topic']) ?></strong>
                    <span class="p-sub"><?= e(mb_strimwidth((string)$inq['message'], 0, 110, '…')) ?></span>
                  </td>
                  <td style="white-space:nowrap;" data-live-ts="<?= $ts ? (int)$ts : 0 ?>"><?= e($d) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <!-- Account Security (Change Password) -->
    <section class="p-card">
      <div class="p-card-head">
        <h2>Account Security</h2>
      </div>
      <div class="p-card-body">
        <p class="p-hint">Update your password regularly. Passwords must be at least 8 characters and include uppercase, lowercase, a number, and a special character.</p>

        <?php if ($pwFlash): ?>
          <div class="p-flash <?= e($pwFlash['type']) ?>" role="alert"><?= e($pwFlash['msg']) ?></div>
        <?php endif; ?>

        <form method="post" action="r88_profile.php">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="action" value="change_password">

          <div class="p-field">
            <label for="currentPassword">Current Password</label>
            <input type="password" id="currentPassword" name="current_password" autocomplete="current-password" required>
          </div>

          <div class="p-field">
            <label for="newPassword">New Password</label>
            <input type="password" id="newPassword" name="new_password" autocomplete="new-password" required>
          </div>

          <div class="p-field">
            <label for="confirmPassword">Confirm New Password</label>
            <input type="password" id="confirmPassword" name="confirm_password" autocomplete="new-password" required>
          </div>

          <button type="submit" class="btn primary" style="width:100%;">Update Password</button>
        </form>
      </div>
    </section>
  </div>
</main>

<?php require __DIR__ . '/site_footer.php'; ?>
</body>
</html>
