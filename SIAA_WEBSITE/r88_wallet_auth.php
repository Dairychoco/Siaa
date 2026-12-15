<?php
date_default_timezone_set('Asia/Manila');
$requireAuth = true;
require_once __DIR__ . '/r88_bootstrap.php';

$providers = [
    'GCash' => [
        'bg'       => '#007dfe',
        'badge'    => 'G',
        'tagline'  => 'GCash E-Wallet Authorization',
        'official' => 'https://www.gcash.com/',
    ],
    'Maya' => [
        'bg'       => '#00b259',
        'badge'    => 'M',
        'tagline'  => 'Maya Wallet Authorization',
        'official' => 'https://www.maya.ph/',
    ],
    'ShopeePay' => [
        'bg'       => '#ee4d2d',
        'badge'    => 'S',
        'tagline'  => 'ShopeePay Wallet Authorization',
        'official' => 'https://shopee.ph/m/shopeepay',
    ],
];

$prov   = trim((string)($_GET['provider'] ?? $_POST['provider'] ?? 'GCash'));
if (!isset($providers[$prov])) $prov = 'GCash';
$cfg    = $providers[$prov];
$acct   = trim((string)($_GET['account'] ?? $_POST['account_number'] ?? ''));
$curUid = (int)($_SESSION['user_id'] ?? 0);
$err    = '';
$linked = false;
$masked = '';

function maskAuthWallet(string $num): string {
    $d = preg_replace('/\D+/', '', $num);
    if (strlen($d) < 6) return $num;
    return substr($d, 0, 2) . str_repeat('•', max(2, strlen($d) - 6)) . substr($d, -4);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_link'])) {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $err = 'Session expired. Please close this window and try again.';
    } else {
        $digits = preg_replace('/\D+/', '', $acct);
        if (strlen($digits) < 10 || strlen($digits) > 15) {
            $err = "Please enter a valid {$prov} mobile number (10–15 digits).";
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
                )->execute([$curUid, $prov, $acct]);
                $linked = true;
                $masked = maskAuthWallet($acct);
            } catch (PDOException $e) {
                $err = 'Unable to link account right now.';
            }
        }
    }
}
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
  body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; background: #f4f3ef; font-family: "DM Sans", sans-serif; color: #171b1e; }
  .wa-card { width: 100%; max-width: 420px; background: #ffffff; border: 1px solid #e3e0d7; border-radius: 10px; overflow: hidden; box-shadow: 0 20px 50px rgba(13,16,18,.14); }
  .wa-head { background: <?= e($cfg['bg']) ?>; color: #ffffff; padding: 22px 24px; display: flex; align-items: center; gap: 14px; }
  .wa-logo { width: 44px; height: 44px; border-radius: 10px; background: rgba(255,255,255,.22); display: grid; place-items: center; font: 800 22px "Manrope", sans-serif; }
  .wa-head h1 { margin: 0; font: 800 18px/1.2 "Manrope", sans-serif; }
  .wa-head p { margin: 3px 0 0; font-size: 12px; opacity: .9; }
  .wa-body { padding: 22px 24px 24px; }
  .wa-merchant { display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; background: #faf9f6; border: 1px solid #eceae4; border-radius: 6px; margin-bottom: 16px; }
  .wa-merchant strong { font: 800 14px "Manrope", sans-serif; }
  .wa-merchant span { font-size: 11px; color: #687178; display: block; }
  .wa-tag { padding: 3px 8px; border-radius: 3px; background: #171b1e; color: #edc77f; font-size: 10px; font-weight: 700; }
  .wa-perms { margin: 0 0 18px; padding-left: 18px; font-size: 12px; color: #4d555c; line-height: 1.7; }
  .wa-field { margin-bottom: 16px; }
  .wa-field label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 6px; }
  .wa-field input { width: 100%; padding: 11px 12px; border: 1px solid #d7d4cc; border-radius: 5px; font: 600 15px "DM Sans", sans-serif; }
  .wa-field input:focus { outline: none; border-color: <?= e($cfg['bg']) ?>; box-shadow: 0 0 0 3px rgba(0,0,0,.08); }
  .wa-btn { width: 100%; padding: 12px 16px; border: 0; border-radius: 5px; background: <?= e($cfg['bg']) ?>; color: #ffffff; font: 700 14px "DM Sans", sans-serif; cursor: pointer; }
  .wa-btn:hover { opacity: .92; }
  .wa-cancel { width: 100%; margin-top: 8px; padding: 10px; border: 1px solid #dedad0; border-radius: 5px; background: #ffffff; color: #555e65; font: 700 12px "DM Sans", sans-serif; cursor: pointer; }
  .wa-err { margin-bottom: 14px; padding: 10px 12px; background: #fdecec; border: 1px solid #f3c5c5; border-radius: 4px; color: #b42318; font-size: 12px; font-weight: 600; }
  .wa-ok { text-align: center; padding: 10px 0; }
  .wa-ok-ic { width: 54px; height: 54px; margin: 0 auto 12px; border-radius: 50%; background: #e7f6ed; color: #1f6e43; display: grid; place-items: center; font-size: 26px; font-weight: 800; }
  .wa-foot { margin-top: 14px; text-align: center; font-size: 11px; color: #7a8288; }
  .wa-foot a { color: #555e65; }
</style>
</head>
<body>
  <div class="wa-card">
    <div class="wa-head">
      <div class="wa-logo"><?= e($cfg['badge']) ?></div>
      <div>
        <h1><?= e($prov) ?></h1>
        <p><?= e($cfg['tagline']) ?></p>
      </div>
    </div>

    <div class="wa-body">
      <?php if ($linked): ?>
        <div class="wa-ok">
          <div class="wa-ok-ic">&#10003;</div>
          <h2 style="margin:0 0 6px;font:800 18px 'Manrope',sans-serif;"><?= e($prov) ?> Linked!</h2>
          <p style="margin:0 0 18px;font-size:13px;color:#555e65;">
            Account <strong><?= e($masked) ?></strong> is now authorized for R88 Trading checkout.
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
          // Notify opener immediately so checkout updates live behind the popup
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
        <div class="wa-merchant">
          <div>
            <strong>R88 Trading</strong>
            <span>Verified Construction Supply Merchant</span>
          </div>
          <span class="wa-tag">R88</span>
        </div>

        <p style="margin:0 0 8px;font-size:12px;font-weight:700;color:#171b1e;">Linking allows R88 Trading to:</p>
        <ul class="wa-perms">
          <li>Process your confirmed material order payments via <?= e($prov) ?></li>
          <li>Attach payment confirmation to your live Order Tracker</li>
        </ul>

        <?php if ($err !== ''): ?>
          <div class="wa-err"><?= e($err) ?></div>
        <?php endif; ?>

        <form method="post" action="r88_wallet_auth.php">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="provider" value="<?= e($prov) ?>">
          <input type="hidden" name="confirm_link" value="1">

          <div class="wa-field">
            <label for="waAcctInput"><?= e($prov) ?> Mobile Number</label>
            <input type="tel" id="waAcctInput" name="account_number" value="<?= e($acct) ?>" placeholder="0917-123-4567" maxlength="20" required autofocus>
          </div>

          <button type="submit" class="wa-btn">Authorize &amp; Link <?= e($prov) ?></button>
          <button type="button" class="wa-cancel" onclick="window.close()">Cancel</button>
        </form>

        <div class="wa-foot">
          Need the <?= e($prov) ?> app? <a href="<?= e($cfg['official']) ?>" target="_blank" rel="noopener noreferrer">Visit official <?= e($prov) ?> website ↗</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
