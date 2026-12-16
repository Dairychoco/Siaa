<?php
date_default_timezone_set('Asia/Manila');
$requireAuth = true;
require_once __DIR__ . '/r88_bootstrap.php';

$providers = [
    'GCash' => [
        'bg'        => '#0057e7',
        'bgHover'   => '#0047c2',
        'softBg'    => '#eef3fb',
        'linkColor' => '#0057e7',
        'termsUrl'  => 'https://www.gcash.com/terms-and-conditions',
        'official'  => 'https://www.gcash.com/',
        'svg'       => '<svg width="34" height="30" viewBox="0 0 36 32" fill="none" aria-hidden="true"><path d="M23.2 8.2A11.5 11.5 0 1 0 23.2 23.8" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/><path d="M19.8 11.9A5.9 5.9 0 1 0 20.6 16.5H15.6" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M25.4 10.6a8.2 8.2 0 0 1 0 10.8" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"/><path d="M29.4 7.6a12.5 12.5 0 0 1 0 16.8" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"/></svg>',
    ],
    'Maya' => [
        'bg'        => '#00b14f',
        'bgHover'   => '#009643',
        'softBg'    => '#edf9f2',
        'linkColor' => '#009643',
        'termsUrl'  => 'https://www.maya.ph/terms-and-conditions',
        'official'  => 'https://www.maya.ph/',
        'svg'       => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M7 15V9l5 4 5-4v6"/></svg>',
    ],
    'ShopeePay' => [
        'bg'        => '#ee4d2d',
        'bgHover'   => '#d73c1e',
        'softBg'    => '#fef1ee',
        'linkColor' => '#d73c1e',
        'termsUrl'  => 'https://shopee.ph/docs/3602',
        'official'  => 'https://shopee.ph/m/shopeepay',
        'svg'       => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>',
    ],
];

$prov   = trim((string)($_GET['provider'] ?? $_POST['provider'] ?? 'GCash'));
if (!isset($providers[$prov])) $prov = 'GCash';
$cfg    = $providers[$prov];
$curUid = (int)($_SESSION['user_id'] ?? 0);
$acct   = trim((string)($_GET['account'] ?? $_POST['account_number'] ?? ''));

function maskAuthWallet(string $num): string {
    $d = preg_replace('/\D+/', '', $num);
    if (strlen($d) < 6) return $num;
    return substr($d, 0, 2) . str_repeat('•', max(2, strlen($d) - 6)) . substr($d, -4);
}

// Live polling endpoint for Steam-style PC QR code scan detection
if (isset($_GET['check_linked']) && $_GET['check_linked'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $since = (int)($_GET['since'] ?? 0);
    if ($pdo && $curUid > 0) {
        try {
            $st = $pdo->prepare('SELECT account_number, UNIX_TIMESTAMP(linked_at) AS ts FROM tbl_user_wallets WHERE user_id = ? AND provider = ? LIMIT 1');
            $st->execute([$curUid, $prov]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row && (int)$row['ts'] >= $since) {
                echo json_encode([
                    'linked'   => true,
                    'provider' => $prov,
                    'account'  => $row['account_number'],
                    'masked'   => maskAuthWallet($row['account_number']),
                ]);
                exit;
            }
        } catch (PDOException $e) {}
    }
    echo json_encode(['linked' => false]);
    exit;
}

// Auto-fill from previously linked wallet or saved user phone
$isCurrentlyLinked = false;
if ($pdo && $curUid > 0) {
    try {
        $st = $pdo->prepare('SELECT account_number FROM tbl_user_wallets WHERE user_id = ? AND provider = ? LIMIT 1');
        $st->execute([$curUid, $prov]);
        $savedWallet = (string)$st->fetchColumn();
        if ($savedWallet !== '') {
            $isCurrentlyLinked = true;
            if ($acct === '') $acct = $savedWallet;
        } elseif ($acct === '') {
            $st2 = $pdo->prepare('SELECT phone FROM users WHERE id = ? LIMIT 1');
            $st2->execute([$curUid]);
            $savedPhone = trim((string)$st2->fetchColumn());
            if ($savedPhone !== '') $acct = $savedPhone;
        }
    } catch (PDOException $e) {}
}

$err      = '';
$linked   = false;
$unlinked = false;
$masked   = '';

$hasInitialAcct = strlen(preg_replace('/\D+/', '', $acct)) >= 10;
$displayMasked  = $hasInitialAcct ? maskAuthWallet($acct) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unlink_wallet'])) {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $err = 'Session expired. Please close this window and try again.';
    } elseif ($pdo && $curUid > 0) {
        try {
            $pdo->prepare('DELETE FROM tbl_user_wallets WHERE user_id = ? AND provider = ?')->execute([$curUid, $prov]);
            $unlinked = true;
            $isCurrentlyLinked = false;
        } catch (PDOException $e) {
            $err = 'Unable to unlink account right now.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_link'])) {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $err = 'Session expired. Please close this window and try again.';
    } elseif (empty($_POST['agree_terms'])) {
        $err = "Please accept the {$prov} Terms and Conditions to authorize.";
    } else {
        $digits = preg_replace('/\D+/', '', $acct);
        if (strlen($digits) !== 11) {
            $err = "Please enter a valid 11-digit {$prov} mobile number (e.g., 09171234567).";
        } elseif (!$pdo || $curUid < 1) {
            $err = 'Database unavailable. Please try again.';
        } else {
            try {
                $pdo->exec(
                    "CREATE TABLE IF NOT EXISTS tbl_user_wallets (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        provider VARCHAR(32) NOT NULL,
                        account_number VARCHAR(30) NOT NULL,
                        linked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        UNIQUE KEY uniq_user_provider (user_id, provider)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
                );
                $pdo->prepare(
                    "INSERT INTO tbl_user_wallets (user_id, provider, account_number)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE account_number = VALUES(account_number), linked_at = CURRENT_TIMESTAMP"
                )->execute([$curUid, $prov, $digits]);
                $acct   = $digits;
                $linked = true;
                $masked = maskAuthWallet($digits);
            } catch (PDOException $e) {
                $err = 'Unable to authorize account right now.';
            }
        }
    }
}

// Build mobile authorization URL encoded into the Steam-style PC QR code
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'r88-website-production.up.railway.app';
$dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$mobileAuthUrl = $scheme . '://' . $host . ($dir !== '' ? $dir : '') . '/r88_wallet_auth.php?provider=' . rawurlencode($prov) . '&mode=mobile';
$qrImgUrl      = 'https://api.qrserver.com/v1/create-qr-code/?size=196x196&margin=8&data=' . rawurlencode($mobileAuthUrl);

$ua          = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$isMobileUA  = (bool)preg_match('/android|iphone|ipad|ipod|mobile|blackberry|iemobile|opera mini/', $ua);
$forceMobile = (($_GET['mode'] ?? '') === 'mobile') || $isMobileUA || $err !== '' || $isCurrentlyLinked;
$pollSince   = time();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($prov) ?> · Authorize R88 Trading</title>
<link rel="icon" type="image/png" href="favicon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    min-height: 100vh;
    background: #f2f4f8;
    font-family: "DM Sans", sans-serif;
    color: #2c3540;
    display: flex;
    flex-direction: column;
    align-items: center;
  }
  .wa-banner {
    width: 100%;
    background: <?= e($cfg['bg']) ?>;
    color: #ffffff;
    padding: 26px 20px 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
  }
  .wa-brand-name {
    font: 800 22px/1 "Manrope", sans-serif;
    letter-spacing: -0.02em;
  }
  .wa-wrap {
    width: 100%;
    max-width: 410px;
    padding: 0 18px 28px;
    margin-top: -54px;
  }
  .wa-card {
    background: #ffffff;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 14px 36px rgba(15, 23, 42, 0.12);
    border: 1px solid rgba(15, 23, 42, 0.05);
  }
  .wa-merchant-bar {
    background: #f7f8fa;
    border-bottom: 1px solid #edf0f5;
    padding: 15px 20px;
    text-align: center;
    font: 800 15px/1.2 "Manrope", sans-serif;
    letter-spacing: 0.04em;
    color: #2b3440;
    text-transform: uppercase;
  }
  .wa-mode-tabs {
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #f7f8fa;
    border-bottom: 1px solid #edf0f5;
  }
  .wa-mode-tab {
    border: 0;
    background: transparent;
    padding: 11px 10px;
    font: 700 12px "DM Sans", sans-serif;
    color: #6b7280;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    transition: color .15s, border-color .15s;
  }
  .wa-mode-tab.active {
    color: <?= e($cfg['bg']) ?>;
    border-bottom-color: <?= e($cfg['bg']) ?>;
    background: #ffffff;
  }
  .wa-body {
    padding: 22px 22px 24px;
  }
  /* Steam-style PC QR Scan Panel */
  .wa-qr-panel {
    text-align: center;
  }
  .wa-qr-title {
    margin: 0 0 4px;
    font: 800 16px "Manrope", sans-serif;
    color: #1c2430;
  }
  .wa-qr-sub {
    margin: 0 0 16px;
    font-size: 13px;
    color: #5b6572;
  }
  .wa-qr-box {
    position: relative;
    display: inline-flex;
    padding: 10px;
    background: #ffffff;
    border: 2px solid <?= e($cfg['softBg']) ?>;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
    margin-bottom: 12px;
  }
  .wa-qr-box img {
    display: block;
    width: 184px;
    height: 184px;
    border-radius: 6px;
  }
  .wa-qr-timer {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 999px;
    background: <?= e($cfg['softBg']) ?>;
    color: <?= e($cfg['linkColor']) ?>;
    font: 700 12px "DM Sans", sans-serif;
    margin-bottom: 14px;
  }
  .wa-qr-steps {
    text-align: left;
    margin: 0 0 16px;
    padding: 12px 14px 12px 30px;
    background: #f8fafc;
    border-radius: 10px;
    font-size: 12.5px;
    line-height: 1.65;
    color: #4b5563;
  }
  .wa-switch-btn {
    width: 100%;
    padding: 12px 16px;
    border: 1.5px solid <?= e($cfg['bg']) ?>;
    border-radius: 999px;
    background: #ffffff;
    color: <?= e($cfg['bg']) ?>;
    font: 700 13px "DM Sans", sans-serif;
    cursor: pointer;
    transition: background .15s, color .15s;
  }
  .wa-switch-btn:hover {
    background: <?= e($cfg['softBg']) ?>;
  }
  /* Mobile App Authorization Panel */
  .wa-access-copy {
    text-align: center;
    font-size: 14px;
    line-height: 1.55;
    color: #5b6572;
    margin: 0 0 18px;
  }
  .wa-access-acct {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #1c2430;
    font-weight: 700;
  }
  .wa-change-btn {
    border: 0;
    background: none;
    padding: 0;
    color: <?= e($cfg['linkColor']) ?>;
    font: 600 12px "DM Sans", sans-serif;
    text-decoration: underline;
    cursor: pointer;
  }
  .wa-acct-editor {
    margin: 0 0 16px;
  }
  .wa-acct-editor label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #46505c;
    margin-bottom: 6px;
    text-align: left;
  }
  .wa-acct-editor input {
    width: 100%;
    padding: 11px 13px;
    border: 1.5px solid #d5dce6;
    border-radius: 8px;
    font: 600 15px "DM Sans", sans-serif;
    color: #1c2430;
    text-align: center;
    letter-spacing: 0.03em;
  }
  .wa-acct-editor input:focus {
    outline: none;
    border-color: <?= e($cfg['bg']) ?>;
    box-shadow: 0 0 0 3px <?= e($cfg['softBg']) ?>;
  }
  .wa-notice {
    background: <?= e($cfg['softBg']) ?>;
    border-radius: 10px;
    padding: 14px 16px;
    font-size: 13px;
    line-height: 1.55;
    color: #4b5563;
    margin-bottom: 20px;
  }
  .wa-notice strong {
    color: #1f2937;
  }
  .wa-terms {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.45;
    color: #5b6572;
    cursor: pointer;
    user-select: none;
  }
  .wa-terms input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin: 2px 0 0;
    accent-color: <?= e($cfg['bg']) ?>;
    cursor: pointer;
    flex: 0 0 auto;
  }
  .wa-terms a {
    color: <?= e($cfg['linkColor']) ?>;
    font-weight: 700;
    text-decoration: underline;
  }
  .wa-btn {
    width: 100%;
    padding: 14px 18px;
    border: 0;
    border-radius: 999px;
    background: <?= e($cfg['bg']) ?>;
    color: #ffffff;
    font: 800 14px/1 "Manrope", sans-serif;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    cursor: pointer;
    transition: background .18s, opacity .18s;
  }
  .wa-btn:hover:not(:disabled) {
    background: <?= e($cfg['bgHover']) ?>;
  }
  .wa-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
  }
  .wa-unlink-btn {
    width: 100%;
    padding: 11px 16px;
    border: 1px solid #fecaca;
    border-radius: 999px;
    background: #fff5f5;
    color: #b91c1c;
    font: 700 13px "DM Sans", sans-serif;
    cursor: pointer;
  }
  .wa-unlink-btn:hover {
    background: #fee2e2;
  }
  .wa-cancel-wrap {
    text-align: center;
    margin-top: 16px;
  }
  .wa-cancel-link {
    border: 0;
    background: none;
    color: #6b7280;
    font: 600 13px "DM Sans", sans-serif;
    cursor: pointer;
  }
  .wa-cancel-link:hover {
    color: #1f2937;
    text-decoration: underline;
  }
  .wa-err {
    margin-bottom: 14px;
    padding: 10px 12px;
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 8px;
    color: #b91c1c;
    font-size: 12.5px;
    font-weight: 600;
    text-align: center;
  }
  .wa-ok {
    text-align: center;
    padding: 8px 4px;
  }
  .wa-ok-ic {
    width: 58px;
    height: 58px;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: #e7f6ed;
    color: #16a34a;
    display: grid;
    place-items: center;
    font-size: 28px;
    font-weight: 800;
  }
</style>
</head>
<body>
  <header class="wa-banner">
    <?= $cfg['svg'] ?>
    <span class="wa-brand-name"><?= e($prov) ?></span>
  </header>

  <main class="wa-wrap">
    <div class="wa-card">
      <div class="wa-merchant-bar">R88 TRADING</div>

      <?php if (!$linked && !$unlinked && !$isMobileUA): ?>
        <div class="wa-mode-tabs" role="tablist">
          <button type="button" class="wa-mode-tab<?= !$forceMobile ? ' active' : '' ?>" id="tabQrMode" role="tab">
            Scan QR (PC)
          </button>
          <button type="button" class="wa-mode-tab<?= $forceMobile ? ' active' : '' ?>" id="tabMobileMode" role="tab">
            Mobile Number
          </button>
        </div>
      <?php endif; ?>

      <div class="wa-body">
        <?php if ($unlinked): ?>
          <div class="wa-ok">
            <div class="wa-ok-ic" style="background:#fef2f2;color:#dc2626;">&#10005;</div>
            <h2 style="margin:0 0 8px;font:800 18px 'Manrope',sans-serif;color:#1c2430;"><?= e($prov) ?> Unlinked</h2>
            <p style="margin:0 0 20px;font-size:13.5px;color:#5b6572;line-height:1.5;">
              Your <?= e($prov) ?> account has been unlinked from <strong>R88 Trading</strong>.
            </p>
            <button type="button" class="wa-btn" onclick="finishUnlink()">Return to Checkout</button>
          </div>
          <script>
            function finishUnlink() {
              if (window.opener && !window.opener.closed) {
                window.opener.postMessage({
                  type: 'r88_wallet_unlinked',
                  provider: <?= json_encode($prov) ?>
                }, window.location.origin);
                window.close();
              } else {
                window.location.href = 'r88_order.php';
              }
            }
            if (window.opener && !window.opener.closed) {
              window.opener.postMessage({
                type: 'r88_wallet_unlinked',
                provider: <?= json_encode($prov) ?>
              }, window.location.origin);
            }
          </script>
        <?php elseif ($linked): ?>
          <div class="wa-ok">
            <div class="wa-ok-ic">&#10003;</div>
            <h2 style="margin:0 0 8px;font:800 18px 'Manrope',sans-serif;color:#1c2430;"><?= e($prov) ?> Authorized</h2>
            <p style="margin:0 0 20px;font-size:13.5px;color:#5b6572;line-height:1.5;">
              Your <?= e($prov) ?> account <strong><?= e($masked) ?></strong> is now linked to <strong>R88 Trading</strong>.
            </p>
            <button type="button" class="wa-btn" onclick="finishAndClose()">Return to Checkout</button>
          </div>
          <script>
            function finishAndClose() {
              if (window.opener && !window.opener.closed) {
                window.opener.postMessage({
                  type: 'r88_wallet_linked',
                  provider: <?= json_encode($prov) ?>,
                  account: <?= json_encode($acct) ?>,
                  masked: <?= json_encode($masked) ?>
                }, window.location.origin);
                window.close();
              } else {
                window.location.href = 'r88_order.php';
              }
            }
            if (window.opener && !window.opener.closed) {
              window.opener.postMessage({
                type: 'r88_wallet_linked',
                provider: <?= json_encode($prov) ?>,
                account: <?= json_encode($acct) ?>,
                masked: <?= json_encode($masked) ?>
              }, window.location.origin);
            }
          </script>
        <?php else: ?>
          <!-- Steam-Style PC QR Code Authorization Panel -->
          <div class="wa-qr-panel" id="waQrPanel" <?= $forceMobile ? 'hidden' : '' ?>>
            <h2 class="wa-qr-title">Scan with your <?= e($prov) ?> App</h2>
            <p class="wa-qr-sub">Use your phone to securely authorize <strong>R88 Trading</strong></p>

            <div class="wa-qr-box">
              <img src="<?= e($qrImgUrl) ?>" alt="Scan QR code with <?= e($prov) ?> app" width="184" height="184">
            </div>

            <div>
              <span class="wa-qr-timer">QR expires in <strong id="waQrCountdown">05:00</strong></span>
            </div>

            <ol class="wa-qr-steps">
              <li>Open the <strong><?= e($prov) ?></strong> app or camera on your mobile phone.</li>
              <li>Scan this QR code to open the mobile authorization screen.</li>
              <li>Tap <strong>Authorize</strong> — this PC window updates automatically.</li>
            </ol>

            <button type="button" class="wa-switch-btn" id="waSwitchToMobile">
              Or authorize with mobile number &rarr;
            </button>
          </div>

          <!-- Mobile App / Direct Number Authorization Panel -->
          <div id="waMobilePanel" <?= !$forceMobile ? 'hidden' : '' ?>>
            <p class="wa-access-copy">
              This merchant would like to access your<br>
              <span class="wa-access-acct">
                <?= e($prov) ?> account
                <?php if ($hasInitialAcct && $err === ''): ?>
                  <span id="waMaskedDisplay"><?= e($displayMasked) ?></span>
                  <button type="button" class="wa-change-btn" id="waEditToggle">Change</button>
                <?php endif; ?>
              </span>
            </p>

            <?php if ($err !== ''): ?>
              <div class="wa-err"><?= e($err) ?></div>
            <?php endif; ?>

            <form method="post" action="r88_wallet_auth.php" id="waAuthForm">
              <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
              <input type="hidden" name="provider" value="<?= e($prov) ?>">
              <input type="hidden" name="confirm_link" value="1">

              <div class="wa-acct-editor" id="waAcctEditor" <?= ($hasInitialAcct && $err === '') ? 'hidden' : '' ?>>
                <label for="waAcctInput"><?= e($prov) ?> Mobile Number</label>
                <input
                  type="tel"
                  id="waAcctInput"
                  name="account_number"
                  value="<?= e(substr(preg_replace('/\D+/', '', $acct), 0, 11)) ?>"
                  placeholder="09171234567"
                  maxlength="11"
                  inputmode="numeric"
                  pattern="[0-9]{11}"
                  oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)"
                  required
                >
              </div>

              <div class="wa-notice">
                By <strong>linking <?= e($prov) ?></strong>, your account will be authorized for your confirmed R88 Trading purchases.
              </div>

              <label class="wa-terms">
                <input type="checkbox" name="agree_terms" value="1" id="waAgreeCheck" checked>
                <span>
                  I have read and understood the
                  <a href="<?= e($cfg['termsUrl']) ?>" target="_blank" rel="noopener noreferrer"><?= e($prov) ?> Terms and Conditions.</a>
                </span>
              </label>

              <button type="submit" class="wa-btn" id="waSubmitBtn">Authorize</button>
            </form>

            <?php if ($isCurrentlyLinked): ?>
              <form method="post" action="r88_wallet_auth.php" style="margin-top:10px;">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="provider" value="<?= e($prov) ?>">
                <input type="hidden" name="unlink_wallet" value="1">
                <button type="submit" class="wa-unlink-btn">
                  Unlink <?= e($prov) ?> Account
                </button>
              </form>
            <?php endif; ?>
          </div>

          <script>
            (function () {
              const qrPanel = document.getElementById('waQrPanel');
              const mobPanel = document.getElementById('waMobilePanel');
              const tabQr = document.getElementById('tabQrMode');
              const tabMob = document.getElementById('tabMobileMode');
              const switchBtn = document.getElementById('waSwitchToMobile');
              const editBtn = document.getElementById('waEditToggle');
              const editor = document.getElementById('waAcctEditor');
              const input = document.getElementById('waAcctInput');
              const agree = document.getElementById('waAgreeCheck');
              const btn = document.getElementById('waSubmitBtn');
              const countdownEl = document.getElementById('waQrCountdown');

              function setMode(mode) {
                const isQr = mode === 'qr';
                if (qrPanel) qrPanel.hidden = !isQr;
                if (mobPanel) mobPanel.hidden = isQr;
                if (tabQr) tabQr.classList.toggle('active', isQr);
                if (tabMob) tabMob.classList.toggle('active', !isQr);
              }

              if (tabQr) tabQr.addEventListener('click', () => setMode('qr'));
              if (tabMob) tabMob.addEventListener('click', () => setMode('mobile'));
              if (switchBtn) switchBtn.addEventListener('click', () => setMode('mobile'));

              function syncBtn() {
                if (!btn) return;
                const digits = input ? input.value.replace(/\D+/g, '') : '';
                btn.disabled = !(agree && agree.checked && digits.length === 11);
              }

              if (editBtn && editor) {
                editBtn.addEventListener('click', () => {
                  editor.hidden = !editor.hidden;
                  if (!editor.hidden && input) {
                    input.focus();
                    input.select();
                  }
                });
              }
              if (agree) agree.addEventListener('change', syncBtn);
              if (input) input.addEventListener('input', syncBtn);
              syncBtn();

              // Steam-style 5-minute QR countdown + live poll for phone authorization
              let secs = 300;
              const pollSince = <?= (int)$pollSince ?>;
              const provName = <?= json_encode($prov) ?>;

              if (qrPanel && !qrPanel.hidden && countdownEl) {
                const timer = setInterval(() => {
                  secs--;
                  if (secs <= 0) {
                    clearInterval(timer);
                    countdownEl.textContent = 'Expired';
                    return;
                  }
                  const m = String(Math.floor(secs / 60)).padStart(2, '0');
                  const s = String(secs % 60).padStart(2, '0');
                  countdownEl.textContent = m + ':' + s;
                }, 1000);

                const poller = setInterval(async () => {
                  if (qrPanel.hidden) return;
                  try {
                    const res = await fetch('r88_wallet_auth.php?check_linked=1&provider=' + encodeURIComponent(provName) + '&since=' + pollSince, { cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data && data.linked) {
                      clearInterval(poller);
                      clearInterval(timer);
                      if (window.opener && !window.opener.closed) {
                        window.opener.postMessage({
                          type: 'r88_wallet_linked',
                          provider: data.provider,
                          account: data.account,
                          masked: data.masked
                        }, window.location.origin);
                        window.close();
                      } else {
                        window.location.href = 'r88_order.php';
                      }
                    }
                  } catch (e) {}
                }, 2500);
              }
            })();
          </script>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$linked && !$unlinked): ?>
      <div class="wa-cancel-wrap">
        <button type="button" class="wa-cancel-link" onclick="window.close()">Cancel</button>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
