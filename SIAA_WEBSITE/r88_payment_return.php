<?php
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/r88_bootstrap.php';
require_once __DIR__ . '/r88_paymongo.php';
require_once __DIR__ . '/r88_notify_service.php';

$orderNo = trim((string)($_GET['order'] ?? ''));
$token   = trim((string)($_GET['token'] ?? ''));
$status  = trim((string)($_GET['status'] ?? ''));

$order   = null;
$paidOk  = false;
$msg     = '';

if ($pdo && $orderNo !== '' && $token !== '') {
    try {
        $st = $pdo->prepare("SELECT * FROM tbl_orderinfo WHERE orderID = ? AND trackToken = ? LIMIT 1");
        $st->execute([$orderNo, $token]);
        $order = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        $order = null;
    }
}

if ($order) {
    $sessionId = (string)($order['paymongo_session_id'] ?? '');
    if ($status === 'success' && $sessionId !== '' && r88PaymongoConfigured()) {
        $check = r88PaymongoGetSession($sessionId);
        $attrs = $check['data']['attributes'] ?? [];
        $payments = $attrs['payments'] ?? [];
        $piStatus = (string)($attrs['payment_intent']['attributes']['status'] ?? '');

        if ($check['ok'] && (!empty($payments) || $piStatus === 'succeeded')) {
            $paidOk = true;
            $newPayStatus = 'Paid (' . $order['paymentMethod'] . ' · Verified)';
            if (stripos((string)$order['paymentStatus'], 'Paid') !== 0) {
                $pdo->prepare("UPDATE tbl_orderinfo SET paymentStatus = ? WHERE id = ?")
                    ->execute([$newPayStatus, (int)$order['id']]);
                r88NotifyOrderEvent($pdo, (int)$order['id'], 'placed');
            }
            $order['paymentStatus'] = $newPayStatus;
            $msg = 'Your ' . $order['paymentMethod'] . ' payment was verified via PayMongo.';
        } else {
            $msg = 'Your payment is being confirmed by ' . $order['paymentMethod'] . '. Your Order Tracker will update automatically.';
        }
    } elseif ($status === 'cancel') {
        $pdo->prepare("UPDATE tbl_orderinfo SET paymentStatus = 'Payment Cancelled' WHERE id = ? AND paymentStatus NOT LIKE 'Paid%'")
            ->execute([(int)$order['id']]);
        $order['paymentStatus'] = 'Payment Cancelled';
        $msg = 'You cancelled the ' . $order['paymentMethod'] . ' payment authorization.';
    } else {
        $paidOk = stripos((string)$order['paymentStatus'], 'Paid') === 0;
        $msg = $paidOk
            ? 'Payment confirmed for your order.'
            : 'Order recorded. Complete payment to proceed.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($siteName) ?> · Payment <?= $paidOk ? 'Confirmed' : 'Status' ?></title>
<link rel="icon" type="image/png" href="favicon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; }
  body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f4f3ef; font-family: "DM Sans", sans-serif; color: #171b1e; }
  .pr-card { width: 100%; max-width: 460px; background: #ffffff; border: 1px solid #e2dfd7; border-top: 4px solid <?= $paidOk ? '#1f6e43' : '#d6a34d' ?>; border-radius: 6px; padding: 30px 28px; box-shadow: 0 20px 50px rgba(13,16,18,.1); text-align: center; }
  .pr-ic { width: 60px; height: 60px; margin: 0 auto 14px; border-radius: 50%; display: grid; place-items: center; font-size: 28px; font-weight: 800; background: <?= $paidOk ? '#e7f6ed' : '#fef5e7' ?>; color: <?= $paidOk ? '#1f6e43' : '#9a6b1f' ?>; }
  .pr-card h1 { margin: 0 0 8px; font: 800 22px/1.2 "Manrope", sans-serif; }
  .pr-card p { margin: 0 0 20px; font-size: 14px; color: #5b6572; line-height: 1.55; }
  .pr-summary { text-align: left; background: #faf9f6; border: 1px solid #eceae3; border-radius: 4px; padding: 14px 16px; margin-bottom: 22px; font-size: 13px; display: grid; gap: 8px; }
  .pr-row { display: flex; justify-content: space-between; gap: 12px; }
  .pr-row span { color: #687178; }
  .pr-row strong { color: #171b1e; }
  .pr-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
  .pr-btn { display: inline-flex; align-items: center; justify-content: center; padding: 12px 20px; border-radius: 4px; font: 700 13px "DM Sans", sans-serif; text-decoration: none; }
  .pr-btn.primary { background: #171b1e; color: #edc77f; }
  .pr-btn.ghost { border: 1px solid #d7d4cc; color: #171b1e; background: #ffffff; }
</style>
</head>
<body>
  <div class="pr-card">
    <div class="pr-ic"><?= $paidOk ? '&#10003;' : '!' ?></div>
    <h1><?= $paidOk ? 'Payment Confirmed' : ($status === 'cancel' ? 'Payment Cancelled' : 'Payment Status') ?></h1>
    <p><?= e($msg ?: 'Unable to find that order record.') ?></p>

    <?php if ($order): ?>
      <div class="pr-summary">
        <div class="pr-row"><span>Order Reference</span><strong><?= e($order['orderID']) ?></strong></div>
        <div class="pr-row"><span>Payment Method</span><strong><?= e($order['paymentMethod']) ?></strong></div>
        <div class="pr-row"><span>Payment Status</span><strong><?= e($order['paymentStatus']) ?></strong></div>
        <div class="pr-row"><span>Total Amount</span><strong>&#8369;<?= number_format((float)$order['orderTotal'], 2) ?></strong></div>
      </div>
      <div class="pr-actions">
        <a class="pr-btn primary" href="r88_track.php?order=<?= rawurlencode($order['orderID']) ?>&token=<?= rawurlencode($order['trackToken']) ?>">Track My Order</a>
        <a class="pr-btn ghost" href="r88_order.php">Back to Store</a>
      </div>
    <?php else: ?>
      <div class="pr-actions">
        <a class="pr-btn primary" href="r88_order.php">Return to Order Page</a>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
