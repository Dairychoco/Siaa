<?php
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/r88_bootstrap.php';

$orderCode = trim((string)($_GET['order'] ?? ''));
$token     = trim((string)($_GET['token'] ?? ''));
$isAjax    = !empty($_GET['ajax']);

function trackNormStatus(string $raw): string {
    $s = trim($raw);
    if ($s === 'Ready for Delivery' || $s === 'To Receive') return 'To Receive';
    if ($s === 'Processing') return 'Processing';
    if ($s === 'Completed') return 'Completed';
    return 'Order Received';
}

$order = null;
if ($pdo && $orderCode !== '' && $token !== '') {
    try {
        $st = $pdo->prepare(
            "SELECT id, orderID, orderName, email, orderDetails, `date`, orderStatus, paymentMethod, notifyChannel, contactPhone, orderTotal, statusUpdatedAt
             FROM tbl_orderinfo
             WHERE orderID = ? AND trackToken = ?
             LIMIT 1"
        );
        $st->execute([$orderCode, $token]);
        $order = $st->fetch() ?: null;
    } catch (PDOException $e) {
        $order = null;
    }
}

$steps = [
    ['key' => 'Order Received', 'label' => 'To Confirm'],
    ['key' => 'Processing',     'label' => 'Processing'],
    ['key' => 'To Receive',     'label' => 'To Receive'],
    ['key' => 'Completed',      'label' => 'Completed'],
];

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    if (!$order) {
        echo json_encode(['ok' => false]);
        exit;
    }
    $norm = trackNormStatus((string)$order['orderStatus']);
    $uTs  = !empty($order['statusUpdatedAt']) ? (int)strtotime((string)$order['statusUpdatedAt']) : 0;
    $cTs  = !empty($order['date']) ? (int)strtotime((string)$order['date']) : 0;
    $act  = max($uTs, $cTs);
    echo json_encode([
        'ok'        => true,
        'orderID'   => (string)$order['orderID'],
        'status'    => $norm,
        'ts'        => $act,
        'dateLabel' => $act ? date('M j, Y · g:i A', $act) . ' PHT' : '',
    ]);
    exit;
}

$normStatus = $order ? trackNormStatus((string)$order['orderStatus']) : 'Order Received';
$activeStep = 0;
foreach ($steps as $idx => $s) {
    if ($s['key'] === $normStatus) { $activeStep = $idx; break; }
}
$createdTs = ($order && !empty($order['date'])) ? (int)strtotime((string)$order['date']) : 0;
$updatedTs = ($order && !empty($order['statusUpdatedAt'])) ? (int)strtotime((string)$order['statusUpdatedAt']) : 0;
$actTs     = max($createdTs, $updatedTs);

$itemLines = [];
if ($order) {
    $itemBlock = explode("\n\nNotes:", trim((string)$order['orderDetails']))[0];
    $itemLines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $itemBlock))));
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Order Tracker<?= $order ? ' (' . e($order['orderID']) . ')' : '' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="order.css?v=<?= (int)@filemtime(__DIR__ . '/order.css') ?>">
<link rel="stylesheet" href="profile-menu.css?v=<?= (int)@filemtime(__DIR__ . '/profile-menu.css') ?>">
<link rel="stylesheet" href="auth_modal.css?v=<?= (int)@filemtime(__DIR__ . '/auth_modal.css') ?>">
<link rel="stylesheet" href="site_footer.css?v=<?= (int)@filemtime(__DIR__ . '/site_footer.css') ?>">
<style>
  .track-shell { max-width: 780px; margin: 40px auto 80px; padding: 0 18px; }
  .track-card-main { background: #fff; border: 1px solid #e3e1da; border-top: 4px solid #d6a34d; border-radius: 4px; padding: 28px; box-shadow: 0 14px 36px rgba(13,16,18,.08); }
  .track-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 18px; border-bottom: 1px solid #efede7; }
  .track-top h1 { margin: 4px 0 0; font: 800 26px/1.15 "Manrope", sans-serif; letter-spacing: -0.04em; color: #171b1e; }
  .track-pill { padding: 6px 12px; border-radius: 3px; background: #171b1e; color: #edc77f; font: 700 12px "DM Sans", sans-serif; text-transform: uppercase; letter-spacing: .06em; }
  .track-pill.done { background: #e7f6ed; color: #1f6e43; }
  .track-stepper { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 24px 0; }
  .track-node { text-align: center; padding: 12px 8px; border: 1px solid #e5e2da; border-radius: 4px; background: #faf9f6; }
  .track-node.done { border-color: #d6a34d; background: #fbf5e9; }
  .track-node-num { width: 28px; height: 28px; margin: 0 auto 6px; border-radius: 50%; display: grid; place-items: center; background: #e8e5dd; color: #687178; font: 800 12px "Manrope", sans-serif; }
  .track-node.done .track-node-num { background: #171b1e; color: #edc77f; }
  .track-node span { display: block; font: 700 12px "DM Sans", sans-serif; color: #171b1e; }
  .track-meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 18px; padding-top: 18px; border-top: 1px solid #efede7; font-size: 13px; }
  .track-meta-box { padding: 12px 14px; background: #faf9f6; border: 1px solid #eceae4; border-radius: 3px; }
  .track-meta-box small { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: #687178; margin-bottom: 4px; }
  .track-items-box { margin-top: 16px; padding: 14px 16px; background: #faf9f6; border: 1px solid #eceae4; border-radius: 3px; }
  .track-items-box ul { margin: 8px 0 0; padding-left: 18px; font-size: 13px; line-height: 1.7; color: #171b1e; }
  @media (max-width: 600px) { .track-stepper { grid-template-columns: repeat(2, 1fr); } .track-meta-grid { grid-template-columns: 1fr; } }
</style>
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

<main class="track-shell">
  <div class="track-card-main">
    <?php if (!$order): ?>
      <span class="eyebrow">ORDER TRACKING</span>
      <h1 style="margin:8px 0 10px;font:800 24px 'Manrope',sans-serif;">Order not found</h1>
      <p style="color:#687178;font-size:14px;">This tracking link is invalid or the order record is no longer available.</p>
      <a class="btn primary" href="r88_order.php" style="margin-top:12px;">Go to Order Page</a>
    <?php else: ?>
      <div class="track-top">
        <div>
          <span class="eyebrow">R88 TRADING ORDER TRACKER</span>
          <h1><?= e($order['orderID']) ?></h1>
        </div>
        <span class="track-pill<?= $normStatus === 'Completed' ? ' done' : '' ?>" id="liveTrackPill">
          <?= e($normStatus === 'Order Received' ? 'To Confirm' : $normStatus) ?>
        </span>
      </div>

      <div class="track-stepper" id="liveTrackStepper">
        <?php foreach ($steps as $i => $s): ?>
          <div class="track-node<?= $i <= $activeStep ? ' done' : '' ?>" data-step-key="<?= e($s['key']) ?>">
            <div class="track-node-num"><?= $i + 1 ?></div>
            <span><?= e($s['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="track-meta-grid">
        <div class="track-meta-box">
          <small>Last Updated</small>
          <strong id="liveTrackRel" data-live-ts="<?= $actTs ?>"><?= $actTs ? e(date('M j, Y · g:i A', $actTs)) : '—' ?></strong>
          <div id="liveTrackAbs" style="font-size:11px;color:#687178;margin-top:2px;"><?= $actTs ? e(date('M j, Y · g:i A', $actTs)) . ' PHT' : '' ?></div>
        </div>
        <div class="track-meta-box">
          <small>Total &amp; Payment</small>
          <strong><?= (float)$order['orderTotal'] > 0 ? '&#8369;' . number_format((float)$order['orderTotal'], 2) : 'Quote on review' ?></strong>
          <div style="font-size:11px;color:#687178;margin-top:2px;"><?= e($order['paymentMethod'] ?: 'Cash on Delivery') ?></div>
        </div>
        <div class="track-meta-box">
          <small>Customer</small>
          <strong><?= e($order['orderName']) ?></strong>
        </div>
        <div class="track-meta-box">
          <small>Alert Channel</small>
          <strong><?= ($order['notifyChannel'] ?? 'email') === 'sms' ? 'SMS Notifications' : 'Email Notifications' ?></strong>
        </div>
      </div>

      <div class="track-items-box">
        <small style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#687178;">Ordered Items</small>
        <ul>
          <?php foreach ($itemLines as $ln): ?>
            <li><?= e($ln) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <script>
      (function () {
        var orderKeys = ['Order Received', 'Processing', 'To Receive', 'Completed'];
        var labels = { 'Order Received': 'To Confirm', 'Processing': 'Processing', 'To Receive': 'To Receive', 'Completed': 'Completed' };
        async function pollTrack() {
          try {
            var res = await fetch(window.location.pathname + window.location.search + '&ajax=1&t=' + Date.now(), { cache: 'no-store' });
            var data = await res.json();
            if (!data || !data.ok) return;
            var idx = Math.max(0, orderKeys.indexOf(data.status));
            var pill = document.getElementById('liveTrackPill');
            if (pill) {
              pill.textContent = labels[data.status] || data.status;
              pill.classList.toggle('done', data.status === 'Completed');
            }
            document.querySelectorAll('#liveTrackStepper .track-node').forEach(function (n, i) {
              n.classList.toggle('done', i <= idx);
            });
            var rel = document.getElementById('liveTrackRel');
            var abs = document.getElementById('liveTrackAbs');
            if (rel && data.ts) rel.setAttribute('data-live-ts', String(data.ts));
            if (abs && data.dateLabel) abs.textContent = data.dateLabel;
            if (typeof window.r88RefreshTimestamps === 'function') window.r88RefreshTimestamps();
          } catch (e) {}
        }
        setInterval(pollTrack, 8000);
      })();
      </script>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/site_footer.php'; ?>
<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>
