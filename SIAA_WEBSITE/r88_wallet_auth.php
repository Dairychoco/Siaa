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
        'svg'       => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="12" r="8"/><path d="M11 12h4"/><path d="M18.5 8.5a6.5 6.5 0 0 1 0 7"/><path d="M21 6a10 10 0 0 1 0 12"/></svg>',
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

// Auto-fill from previously linked wallet or saved user phone if not provided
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

function maskAuthWallet(string $num): string {
    $d = preg_replace('/\D+/', '', $num);
    if (strlen($d) < 6) return $num;
    return substr($d, 0, 2) . str_repeat('•', max(2, strlen($d) - 6)) . substr($d, -4);
}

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
                $err = 'Unable to authorize account right now.';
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
    padding: 28px 20px 84px;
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
    max-width: 400px;
    padding: 0 18px 28px;
    margin-top: -58px;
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
    padding: 16px 20px;
    text-align: center;
    font: 800 15px/1.2 "Manrope", sans-serif;
    letter-spacing: 0.04em;
    color: #2b3440;
    text-transform: uppercase;
  }
  .wa-body {
    padding: 24px 22px 26px;
  }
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
    margin-bottom: 22px;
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
                value="<?= e($acct) ?>"
                placeholder="0917 123 4567"
                maxlength="20"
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
              <button type="submit" style="width:100%;padding:11px 16px;border:1px solid #fecaca;border-radius:999px;background:#fff5f5;color:#b91c1c;font:700 13px 'DM Sans',sans-serif;cursor:pointer;">
                Unlink <?= e($prov) ?> Account
              </button>
            </form>
          <?php endif; ?>

          <script>
            (function () {
              const editBtn = document.getElementById('waEditToggle');
              const editor = document.getElementById('waAcctEditor');
              const input = document.getElementById('waAcctInput');
              const agree = document.getElementById('waAgreeCheck');
              const btn = document.getElementById('waSubmitBtn');

              function syncBtn() {
                if (!btn) return;
                const digits = input ? input.value.replace(/\D+/g, '') : '';
                btn.disabled = !(agree && agree.checked && digits.length >= 10);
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
            })();
          </script>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$linked): ?>
      <div class="wa-cancel-wrap">
        <button type="button" class="wa-cancel-link" onclick="window.close()">Cancel</button>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
