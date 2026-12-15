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

function trackHeadline(string $norm): array {
    switch ($norm) {
        case 'Processing':
            return ['Order is being prepared', 'Our warehouse team is preparing and inspecting your materials for dispatch.'];
        case 'To Receive':
            return ['Out for delivery / ready to receive', 'Your materials are on the way or ready for scheduled pickup.'];
        case 'Completed':
            return ['Order delivered & completed', 'Thank you for choosing R88 Trading! You can rate this order in your Profile.'];
        default:
            return ['Order placed', 'We have received your order and reserved your warehouse stock.'];
    }
}

$order = null;
if ($pdo && $orderCode !== '' && $token !== '') {
    try {
        $st = $pdo->prepare(
            "SELECT id, orderID, orderName, email, orderDetails, `date`, orderStatus, paymentMethod, paymentStatus, notifyChannel, contactPhone, orderTotal, statusUpdatedAt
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

$trackSteps = [
    [
        'key'   => 'Order Received',
        'label' => 'Order placed',
        'svg'   => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>',
    ],
    [
        'key'   => 'Processing',
        'label' => 'Processing',
        'svg'   => '<rect x="5" y="4" width="14" height="16" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>',
    ],
    [
        'key'   => 'To Receive',
        'label' => 'To receive',
        'svg'   => '<path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
    ],
    [
        'key'   => 'Completed',
        'label' => 'Order delivered',
        'svg'   => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.3 2.3 4.7-5.1"/>',
    ],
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
    $hl   = trackHeadline($norm);
    echo json_encode([
        'ok'        => true,
        'orderID'   => (string)$order['orderID'],
        'status'    => $norm,
        'title'     => $hl[0],
        'subtitle'  => $hl[1],
        'ts'        => $act,
        'dateLabel' => $act ? date('M j, Y', $act) . ' | ' . date('g:i A', $act) . ' PHT' : '',
    ]);
    exit;
}

$normStatus = $order ? trackNormStatus((string)$order['orderStatus']) : 'Order Received';
$activeStep = 0;
foreach ($trackSteps as $idx => $tsItem) {
    if ($tsItem['key'] === $normStatus) { $activeStep = $idx; break; }
}
$progressPct = $activeStep === 0 ? 0 : (int)round(($activeStep / 3) * 100);
$headline    = trackHeadline($normStatus);

$createdTs = ($order && !empty($order['date'])) ? (int)strtotime((string)$order['date']) : 0;
$updatedTs = ($order && !empty($order['statusUpdatedAt'])) ? (int)strtotime((string)$order['statusUpdatedAt']) : 0;
$actTs     = max($createdTs, $updatedTs);

// Parse itemized lines + delivery address/contact/remarks cleanly
$parsedItems   = [];
$deliveryAddr  = '';
$contactPhone  = $order ? trim((string)($order['contactPhone'] ?? '')) : '';
$orderRemarks  = '';

if ($order) {
    $rawDet    = trim((string)$order['orderDetails']);
    $itemBlock = explode("\n\nNotes:", $rawDet)[0];
    $lines     = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $itemBlock))));
    foreach ($lines as $ln) {
        if (preg_match('/^(\d+)\s*x\s*(.+?)(?:\s*\(SKU\s+([^)]+)\))?(?:\s*@\s*PHP\s*([0-9,]+\.\d{2}))?$/i', $ln, $lm)) {
            $name = trim($lm[2]);
            $sku  = isset($lm[3]) ? trim($lm[3]) : '';
            $catHint = stripos($sku, 'GL') === 0 ? 'Glass' : (stripos($sku, 'AL') === 0 ? 'Aluminum' : (stripos($sku, 'ST') === 0 ? 'Stainless' : 'Roof'));
            $parsedItems[] = [
                'qty'   => (int)$lm[1],
                'name'  => $name,
                'sku'   => $sku,
                'price' => isset($lm[4]) ? (float)str_replace(',', '', $lm[4]) : 0.0,
                'image' => function_exists('productImagePath') ? productImagePath($name, $catHint) : 'logo.png',
            ];
        } else {
            $parsedItems[] = [
                'qty'   => 1,
                'name'  => $ln,
                'sku'   => '',
                'price' => 0.0,
                'image' => 'logo.png',
            ];
        }
    }
    if (preg_match('/Address:\s*([^|\r\n]+)/i', $rawDet, $am)) {
        $deliveryAddr = trim($am[1]);
    }
    if ($contactPhone === '' && preg_match('/Contact:\s*([^|\r\n]+)/i', $rawDet, $cm)) {
        $contactPhone = trim($cm[1]);
    }
    if (preg_match('/Remarks:\s*([^|\r\n]+)/i', $rawDet, $rm)) {
        $orderRemarks = trim($rm[1]);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Order Tracker<?= $order ? ' (' . e($order['orderID']) . ')' : '' ?></title>
<link rel="icon" type="image/png" href="favicon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="order.css?v=<?= (int)@filemtime(__DIR__ . '/order.css') ?>">
<link rel="stylesheet" href="profile-menu.css?v=<?= (int)@filemtime(__DIR__ . '/profile-menu.css') ?>">
<link rel="stylesheet" href="auth_modal.css?v=<?= (int)@filemtime(__DIR__ . '/auth_modal.css') ?>">
<link rel="stylesheet" href="site_footer.css?v=<?= (int)@filemtime(__DIR__ . '/site_footer.css') ?>">
<style>
  .tt-track-shell { max-width: 680px; margin: 28px auto 76px; padding: 0 14px; display: grid; gap: 14px; }
  .tt-hero-card { background: #171b1e; color: #ffffff; border-top: 4px solid #d6a34d; border-radius: 6px; padding: 22px 24px 24px; box-shadow: 0 16px 38px rgba(13,16,18,.18); }
  .tt-hero-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px; }
  .tt-back-link { display: inline-flex; align-items: center; gap: 6px; color: #c7ced2; font-size: 12px; font-weight: 600; text-decoration: none; }
  .tt-back-link:hover { color: #edc77f; }
  .tt-live-pill { padding: 4px 10px; border-radius: 999px; background: rgba(214,163,77,.16); border: 1px solid rgba(214,163,77,.45); color: #edc77f; font: 700 10px "DM Sans", sans-serif; text-transform: uppercase; letter-spacing: .08em; }
  .tt-live-pill.done { background: rgba(31,110,67,.28); border-color: rgba(112,216,158,.5); color: #9ff0bf; }
  .tt-hero-card h1 { margin: 0 0 4px; font: 800 24px/1.2 "Manrope", sans-serif; letter-spacing: -0.03em; color: #ffffff; }
  .tt-hero-sub { margin: 0; font-size: 13px; color: #b7c0c5; line-height: 1.5; }
  .tt-hero-ts { margin-top: 8px; font-size: 12px; color: #edc77f; font-weight: 600; }

  /* TikTok Shop Connected Horizontal Timeline */
  .tt-timeline-card { background: #ffffff; border: 1px solid #e3e1da; border-radius: 6px; padding: 22px 22px 18px; }
  .tt-timeline-track-wrap { position: relative; padding: 4px 0 6px; }
  .tt-timeline-rail { position: absolute; top: 22px; left: 12.5%; right: 12.5%; height: 3px; background: #e8e5dd; border-radius: 999px; overflow: hidden; }
  .tt-timeline-fill { height: 100%; background: #d6a34d; transition: width 0.35s ease; }
  .tt-timeline-nodes { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; }
  .tt-node { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; }
  .tt-node-ic { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; background: #f4f3ef; border: 2px solid #dfdcd3; color: #8c9499; transition: 0.25s; }
  .tt-node-ic svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
  .tt-node.done .tt-node-ic { background: #171b1e; border-color: #d6a34d; color: #edc77f; }
  .tt-node.current .tt-node-ic { background: #d6a34d; border-color: #d6a34d; color: #171b1e; box-shadow: 0 0 0 4px rgba(214,163,77,.24); }
  .tt-node-lbl { font: 700 11px/1.3 "DM Sans", sans-serif; color: #8c9499; }
  .tt-node.done .tt-node-lbl, .tt-node.current .tt-node-lbl { color: #171b1e; }

  .tt-status-banner { display: flex; align-items: flex-start; gap: 10px; margin-top: 18px; padding: 12px 14px; background: #fbf8f1; border: 1px solid #ece2c9; border-radius: 4px; font-size: 12px; line-height: 1.5; color: #5b4721; }
  .tt-status-banner svg { width: 17px; height: 17px; flex: 0 0 17px; margin-top: 1px; fill: none; stroke: #a77a31; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

  .tt-addr-row { display: flex; align-items: flex-start; gap: 11px; margin-top: 14px; padding-top: 14px; border-top: 1px solid #efede7; }
  .tt-addr-row svg { width: 18px; height: 18px; flex: 0 0 18px; margin-top: 2px; fill: none; stroke: #171b1e; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
  .tt-addr-name { font: 700 13px "Manrope", sans-serif; color: #171b1e; }
  .tt-addr-name span { font-weight: 500; color: #687178; margin-left: 6px; font-size: 12px; }
  .tt-addr-text { margin: 3px 0 0; font-size: 12px; color: #555e65; line-height: 1.5; }

  /* Store & Product Card */
  .tt-card { background: #ffffff; border: 1px solid #e3e1da; border-radius: 6px; overflow: hidden; }
  .tt-shop-head { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; border-bottom: 1px solid #efede7; }
  .tt-shop-name { display: inline-flex; align-items: center; gap: 8px; font: 800 14px "Manrope", sans-serif; color: #171b1e; }
  .tt-shop-tag { padding: 2px 7px; border-radius: 2px; background: #171b1e; color: #edc77f; font: 700 10px "DM Sans", sans-serif; letter-spacing: .05em; }
  .tt-shop-link { font: 700 12px "DM Sans", sans-serif; color: #a77a31; text-decoration: none; }
  .tt-shop-link:hover { text-decoration: underline; }

  .tt-item-list { padding: 6px 18px; }
  .tt-item-row { display: flex; align-items: center; gap: 14px; padding: 12px 0; border-bottom: 1px solid #f2f0ea; }
  .tt-item-row:last-child { border-bottom: 0; }
  .tt-item-thumb { width: 62px; height: 62px; flex: 0 0 62px; border-radius: 4px; object-fit: cover; border: 1px solid #e5e2da; background: #f4f3ef; }
  .tt-item-info { flex: 1; min-width: 0; }
  .tt-item-title { font: 700 13px/1.35 "Manrope", sans-serif; color: #171b1e; }
  .tt-item-sku { margin-top: 3px; font-size: 11px; color: #687178; }
  .tt-item-right { text-align: right; flex: 0 0 auto; }
  .tt-item-price { font: 800 13px "Manrope", sans-serif; color: #171b1e; }
  .tt-item-qty { margin-top: 2px; font-size: 12px; color: #687178; }

  .tt-summary-rows { padding: 14px 18px; background: #faf9f6; border-top: 1px solid #efede7; display: grid; gap: 9px; font-size: 13px; }
  .tt-sum-line { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
  .tt-sum-line span.k { color: #687178; font-size: 12px; }
  .tt-copy-btn { border: 1px solid #d7d4cc; background: #ffffff; color: #171b1e; border-radius: 3px; padding: 2px 8px; font: 700 11px "DM Sans", sans-serif; cursor: pointer; margin-left: 6px; }
  .tt-copy-btn:hover { border-color: #171b1e; }
  .tt-pay-chip { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 2px; background: #e7f6ed; color: #1f6e43; font: 700 11px "DM Sans", sans-serif; }
  .tt-grand-total { font: 800 17px "Manrope", sans-serif; color: #171b1e; }

  /* Bottom Support Links */
  .tt-action-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; border-bottom: 1px solid #efede7; color: #171b1e; text-decoration: none; font: 600 13px "DM Sans", sans-serif; background: #ffffff; width: 100%; border-left: 0; border-right: 0; border-top: 0; cursor: pointer; text-align: left; }
  .tt-action-row:last-child { border-bottom: 0; }
  .tt-action-row:hover { background: #faf9f6; }
  .tt-action-left { display: inline-flex; align-items: center; gap: 10px; }
  .tt-action-left svg { width: 17px; height: 17px; fill: none; stroke: #687178; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }

  @media (max-width: 520px) {
    .tt-hero-card { padding: 18px 16px; }
    .tt-hero-card h1 { font-size: 20px; }
    .tt-timeline-card { padding: 18px 12px 14px; }
    .tt-node-ic { width: 34px; height: 34px; }
    .tt-node-lbl { font-size: 10px; }
    .tt-item-thumb { width: 52px; height: 52px; flex: 0 0 52px; }
  }
</style>
</head>
<body>
<header class="site-header">
  <a class="brand" href="landingpage.php" aria-label="<?= e($siteName) ?> landing page">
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

<main class="tt-track-shell">
  <?php if (!$order): ?>
    <section class="tt-timeline-card" style="text-align:center;padding:36px 24px;">
      <span class="eyebrow">ORDER TRACKING</span>
      <h1 style="margin:8px 0 10px;font:800 22px 'Manrope',sans-serif;">Order not found</h1>
      <p style="color:#687178;font-size:13px;margin:0 0 18px;">This tracking link is invalid or the order record is no longer available.</p>
      <a class="btn primary" href="r88_order.php">Go to Order Page</a>
    </section>
  <?php else: ?>
    <!-- Top Dark Status Banner -->
    <section class="tt-hero-card">
      <div class="tt-hero-top">
        <a href="r88_order.php" class="tt-back-link">&larr; Back to Store</a>
        <span class="tt-live-pill<?= $normStatus === 'Completed' ? ' done' : '' ?>" id="liveTrackPill">
          <?= e($normStatus === 'Order Received' ? 'To Confirm' : $normStatus) ?>
        </span>
      </div>
      <h1 id="liveTrackTitle"><?= e($headline[0]) ?></h1>
      <p class="tt-hero-sub" id="liveTrackSub"><?= e($headline[1]) ?></p>
      <div class="tt-hero-ts">
        Updated <span id="liveTrackRel" data-live-ts="<?= $actTs ?>"><?= $actTs ? e(date('M j, Y', $actTs)) : '—' ?></span>
        &middot; <span id="liveTrackAbs"><?= $actTs ? e(date('M j, Y', $actTs) . ' | ' . date('g:i A', $actTs) . ' PHT') : '' ?></span>
      </div>
    </section>

    <!-- TikTok Shop-Style 4-Step Connected Timeline + Address -->
    <section class="tt-timeline-card">
      <div class="tt-timeline-track-wrap">
        <div class="tt-timeline-rail" aria-hidden="true">
          <div class="tt-timeline-fill" id="liveTrackFill" style="width: <?= $progressPct ?>%;"></div>
        </div>
        <div class="tt-timeline-nodes" id="liveTrackStepper">
          <?php foreach ($trackSteps as $i => $stNode):
              $cls = $i < $activeStep ? 'done' : ($i === $activeStep ? 'current' : '');
          ?>
            <div class="tt-node <?= $cls ?>" data-step-key="<?= e($stNode['key']) ?>">
              <span class="tt-node-ic" aria-hidden="true">
                <svg viewBox="0 0 24 24"><?= $stNode['svg'] ?></svg>
              </span>
              <span class="tt-node-lbl"><?= e($stNode['label']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="tt-status-banner">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        <div>
          <strong>Live Warehouse Tracking</strong> &mdash; Order updates are sent automatically via
          <strong><?= ($order['notifyChannel'] ?? 'email') === 'sms' ? 'SMS' : 'Email' ?></strong> whenever our team updates your order stage.
        </div>
      </div>

      <div class="tt-addr-row">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6-5.3-6-10a6 6 0 1112 0c0 4.7-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
        <div>
          <div class="tt-addr-name">
            <?= e($order['orderName']) ?>
            <?php if ($contactPhone !== ''): ?><span><?= e($contactPhone) ?></span><?php endif; ?>
          </div>
          <p class="tt-addr-text">
            <?= $deliveryAddr !== '' ? e($deliveryAddr) : e($order['email']) ?>
          </p>
        </div>
      </div>
    </section>

    <!-- Store & Ordered Products Card -->
    <section class="tt-card">
      <div class="tt-shop-head">
        <span class="tt-shop-name">
          <span class="tt-shop-tag">R88</span>
          R88 Trading Supply
        </span>
        <a href="r88_products.php" class="tt-shop-link">Browse products &rsaquo;</a>
      </div>

      <div class="tt-item-list">
        <?php foreach ($parsedItems as $it): ?>
          <div class="tt-item-row">
            <img class="tt-item-thumb" src="<?= e($it['image']) ?>" alt="<?= e($it['name']) ?>" loading="lazy">
            <div class="tt-item-info">
              <div class="tt-item-title"><?= e($it['name']) ?></div>
              <?php if ($it['sku'] !== ''): ?>
                <div class="tt-item-sku">SKU: <?= e($it['sku']) ?></div>
              <?php endif; ?>
            </div>
            <div class="tt-item-right">
              <?php if ($it['price'] > 0): ?>
                <div class="tt-item-price">&#8369;<?= number_format($it['price'] * $it['qty'], 2) ?></div>
              <?php endif; ?>
              <div class="tt-item-qty">x<?= (int)$it['qty'] ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="tt-summary-rows">
        <div class="tt-sum-line">
          <span class="k">Order number</span>
          <span>
            <strong id="trackOrderCode"><?= e($order['orderID']) ?></strong>
            <button type="button" class="tt-copy-btn" id="copyOrderCodeBtn">Copy</button>
          </span>
        </div>
        <div class="tt-sum-line">
          <span class="k">Payment method</span>
          <span class="tt-pay-chip">
            <?= e($order['paymentMethod'] ?: 'Cash on Delivery') ?>
            <?php if (!empty($order['paymentStatus'])): ?> &middot; <?= e($order['paymentStatus']) ?><?php endif; ?>
          </span>
        </div>
        <?php if ($orderRemarks !== ''): ?>
          <div class="tt-sum-line">
            <span class="k">Order notes</span>
            <span style="text-align:right;max-width:65%;font-size:12px;color:#3f474d;"><?= e($orderRemarks) ?></span>
          </div>
        <?php endif; ?>
        <div class="tt-sum-line" style="padding-top:8px;border-top:1px dashed #dfdcd3;">
          <span class="k" style="font-weight:700;color:#171b1e;">Total</span>
          <span class="tt-grand-total"><?= (float)$order['orderTotal'] > 0 ? '&#8369;' . number_format((float)$order['orderTotal'], 2) : 'Quote on review' ?></span>
        </div>
      </div>
    </section>

    <!-- Support & Help Links -->
    <section class="tt-card">
      <a href="r88_contact.php" class="tt-action-row">
        <span class="tt-action-left">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
          Contact R88 Trading
        </span>
        <span>&rsaquo;</span>
      </a>
      <button type="button" class="tt-action-row" data-info-open="faq">
        <span class="tt-action-left">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          Help &amp; FAQs
        </span>
        <span>&rsaquo;</span>
      </button>
    </section>

    <script>
    (function () {
      var copyBtn = document.getElementById('copyOrderCodeBtn');
      var codeEl  = document.getElementById('trackOrderCode');
      if (copyBtn && codeEl) {
        copyBtn.addEventListener('click', function () {
          var txt = codeEl.textContent.trim();
          if (navigator.clipboard) navigator.clipboard.writeText(txt).catch(function () {});
          copyBtn.textContent = 'Copied!';
          setTimeout(function () { copyBtn.textContent = 'Copy'; }, 1800);
        });
      }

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
          var titleEl = document.getElementById('liveTrackTitle');
          var subEl   = document.getElementById('liveTrackSub');
          if (titleEl && data.title) titleEl.textContent = data.title;
          if (subEl && data.subtitle) subEl.textContent = data.subtitle;

          var fill = document.getElementById('liveTrackFill');
          if (fill) fill.style.width = Math.round((idx / 3) * 100) + '%';

          document.querySelectorAll('#liveTrackStepper .tt-node').forEach(function (n, i) {
            n.classList.toggle('done', i < idx);
            n.classList.toggle('current', i === idx);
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
</main>

<?php require __DIR__ . '/site_footer.php'; ?>
<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>
