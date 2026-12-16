<?php
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/r88_bootstrap.php';
require_once __DIR__ . '/r88_notify_service.php';
require_once __DIR__ . '/r88_paymongo.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$allowedPayments = [
    'Cash on Delivery' => [
        'hint'   => 'Pay cash upon warehouse delivery or pickup',
        'badge'  => 'COD',
        'cls'    => 'cod',
        'wallet' => false,
    ],
    'GCash' => [
        'hint'   => 'Link & pay via GCash app',
        'badge'  => 'G',
        'svg'    => '<svg width="24" height="22" viewBox="0 0 36 32" fill="none" aria-hidden="true"><path d="M23.2 8.2A11.5 11.5 0 1 0 23.2 23.8" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/><path d="M19.8 11.9A5.9 5.9 0 1 0 20.6 16.5H15.6" stroke="#FFFFFF" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M25.4 10.6a8.2 8.2 0 0 1 0 10.8" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/><path d="M29.4 7.6a12.5 12.5 0 0 1 0 16.8" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/></svg>',
        'cls'    => 'gcash',
        'wallet' => true,
        'appUrl' => 'r88_wallet_auth.php?provider=GCash',
    ],
    'Maya' => [
        'hint'   => 'Link & pay via Maya app',
        'badge'  => 'M',
        'cls'    => 'maya',
        'wallet' => true,
        'appUrl' => 'r88_wallet_auth.php?provider=Maya',
    ],
    'ShopeePay' => [
        'hint'   => 'Link & pay via ShopeePay app',
        'badge'  => 'S',
        'cls'    => 'shopeepay',
        'wallet' => true,
        'appUrl' => 'r88_wallet_auth.php?provider=ShopeePay',
    ],
];

function maskWalletNum(string $num): string {
    $d = preg_replace('/\D+/', '', $num);
    if (strlen($d) < 6) return $num;
    return substr($d, 0, 2) . str_repeat('•', max(2, strlen($d) - 6)) . substr($d, -4);
}

// Load linked E-Wallets for signed-in user
$linkedWallets = [];
$curUid = !empty($loggedIn) ? (int)($_SESSION['user_id'] ?? 0) : 0;
if ($pdo && $curUid > 0) {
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
        $wStmt = $pdo->prepare("SELECT provider, account_number FROM tbl_user_wallets WHERE user_id = ?");
        $wStmt->execute([$curUid]);
        foreach ($wStmt->fetchAll() as $wRow) {
            $linkedWallets[(string)$wRow['provider']] = (string)$wRow['account_number'];
        }
    } catch (PDOException $e) {}
}

// AJAX: Link an E-Wallet account (GCash / Maya / ShopeePay)
if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'link_wallet') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$loggedIn || $curUid < 1) {
        echo json_encode(['ok' => false, 'msg' => 'Please sign in to link an e-wallet.']);
        exit;
    }
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        echo json_encode(['ok' => false, 'msg' => 'Session expired. Please reload and try again.']);
        exit;
    }
    $prov = trim((string)($_POST['provider'] ?? ''));
    $acct = trim((string)($_POST['account_number'] ?? ''));
    $digits = preg_replace('/\D+/', '', $acct);
    if (empty($allowedPayments[$prov]['wallet'])) {
        echo json_encode(['ok' => false, 'msg' => 'Unsupported e-wallet provider.']);
        exit;
    }
    if (strlen($digits) < 10 || strlen($digits) > 15) {
        echo json_encode(['ok' => false, 'msg' => "Please enter a valid {$prov} mobile number (10–15 digits)."]);
        exit;
    }
    try {
        $pdo->prepare(
            "INSERT INTO tbl_user_wallets (user_id, provider, account_number)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE account_number = VALUES(account_number), linked_at = CURRENT_TIMESTAMP"
        )->execute([$curUid, $prov, $acct]);
        echo json_encode([
            'ok'       => true,
            'provider' => $prov,
            'account'  => $acct,
            'masked'   => maskWalletNum($acct),
            'msg'      => "{$prov} account linked successfully.",
        ]);
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'msg' => 'Unable to link e-wallet right now.']);
    }
    exit;
}

$orderErrors = [];
$orderOld    = [
    'orderName'       => '',
    'email'           => !empty($loggedIn) ? (string)($_SESSION['email'] ?? '') : '',
    'contactPhone'    => '',
    'deliveryAddress' => '',
    'paymentMethod'   => 'Cash on Delivery',
    'notifyChannel'   => 'email',
    'orderNotes'      => '',
];
$orderItems  = [];
$orderDone   = trim((string) ($_GET['ordered'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $orderOld['orderName']       = trim($_POST['orderName'] ?? '');
    $orderOld['email']           = trim($_POST['email'] ?? '');
    $orderOld['contactPhone']    = trim($_POST['contactPhone'] ?? '');
    $orderOld['deliveryAddress'] = trim($_POST['deliveryAddress'] ?? '');
    $orderOld['paymentMethod']   = trim($_POST['paymentMethod'] ?? 'Cash on Delivery');
    $orderOld['notifyChannel']   = (($_POST['notifyChannel'] ?? 'email') === 'sms') ? 'sms' : 'email';
    $orderOld['orderNotes']      = trim($_POST['orderNotes'] ?? '');

    if (!$loggedIn) {
        $orderErrors[] = "Please sign in or create an account before placing an order.";
    } else {
        if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
            $orderErrors[] = "Your session expired. Please reload the page and try again.";
        }
        $lastOrderTs = (int)($_SESSION['last_order_ts'] ?? 0);
        if ($lastOrderTs > 0 && (time() - $lastOrderTs) < 20) {
            $waitOrd = 20 - (time() - $lastOrderTs);
            $orderErrors[] = "Please wait {$waitOrd} seconds before submitting another order.";
        }
        if ($orderOld['orderName'] === '' || mb_strlen($orderOld['orderName']) > 255) {
            $orderErrors[] = "Please enter your full name (up to 255 characters).";
        }
        if (!filter_var($orderOld['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($orderOld['email']) > 255) {
            $orderErrors[] = "Please enter a valid email address.";
        }
        $phoneDigits = preg_replace('/\D+/', '', $orderOld['contactPhone']);
        if (strlen($phoneDigits) !== 11) {
            $orderErrors[] = "Please enter a valid 11-digit mobile number (e.g., 09171234567).";
        } else {
            $orderOld['contactPhone'] = $phoneDigits;
        }
        if (mb_strlen($orderOld['deliveryAddress']) < 8 || mb_strlen($orderOld['deliveryAddress']) > 400) {
            $orderErrors[] = "Please enter your complete delivery address (at least 8 characters).";
        }
        if (!array_key_exists($orderOld['paymentMethod'], $allowedPayments)) {
            $orderErrors[] = "Please choose a valid payment method.";
            $orderOld['paymentMethod'] = 'Cash on Delivery';
        } elseif (!empty($allowedPayments[$orderOld['paymentMethod']]['wallet']) && empty($linkedWallets[$orderOld['paymentMethod']])) {
            $orderErrors[] = "Please link your {$orderOld['paymentMethod']} account first before placing your order.";
        }
        if (mb_strlen($orderOld['orderNotes']) > 500) {
            $orderErrors[] = "Notes can be up to 500 characters.";
        }

        $ids  = $_POST['item_id']  ?? [];
        $qtys = $_POST['item_qty'] ?? [];
        $badQty = false;
        if (is_array($ids) && is_array($qtys)) {
            foreach ($ids as $k => $rawId) {
                if (!is_scalar($rawId) || trim((string) $rawId) === '') continue;
                $id  = filter_var($rawId, FILTER_VALIDATE_INT);
                $qty = filter_var($qtys[$k] ?? '', FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) continue;
                if ($qty === false || $qty < 1) { $badQty = true; continue; }
                $orderItems[$id] = ($orderItems[$id] ?? 0) + $qty;
            }
        }
        if ($badQty) {
            $orderErrors[] = "Each quantity must be a whole number of at least 1.";
        }
        if (!$orderItems && !$badQty) {
            $orderErrors[] = "Your cart is empty. Please add at least one product before submitting.";
        }
    }

    if (!$orderErrors) {
        if (!$pdo) {
            $orderErrors[] = "We can't reach the database right now. Please try again later.";
        } else {
            try {
                $pdo->beginTransaction();

                ksort($orderItems);
                $sel = $pdo->prepare("SELECT itemNumber, itemName, itemQuant, itemPrice, itemUnit FROM tbl_inventoryinfo WHERE id = ? FOR UPDATE");
                $upd = $pdo->prepare("UPDATE tbl_inventoryinfo SET itemQuant = ?, itemStats = ? WHERE id = ?");

                $lines = [];
                $pmItems = [];
                $stockErrors = [];
                $grandTotal = 0.0;
                foreach ($orderItems as $id => $qty) {
                    $sel->execute([$id]);
                    $row = $sel->fetch();
                    if (!$row) {
                        $stockErrors[] = "One of the selected products is no longer available.";
                        continue;
                    }
                    $have = (int) $row['itemQuant'];
                    if ($qty > $have) {
                        $stockErrors[] = $have > 0
                            ? "Only {$have} left of {$row['itemName']}. Please lower the quantity."
                            : "{$row['itemName']} is now out of stock.";
                        continue;
                    }
                    $left = $have - $qty;
                    $upd->execute([$left, stockLabel($left)[0], $id]);
                    $unitPrice = (float)($row['itemPrice'] ?? 0);
                    $lineTotal = $unitPrice * $qty;
                    $grandTotal += $lineTotal;
                    $priceTag = $unitPrice > 0 ? ' @ PHP ' . number_format($unitPrice, 2) : '';
                    $lines[] = "{$qty} x {$row['itemName']} (SKU {$row['itemNumber']}){$priceTag}";
                    $pmItems[] = [
                        'name'  => (string)$row['itemName'],
                        'sku'   => (string)$row['itemNumber'],
                        'qty'   => (int)$qty,
                        'price' => $unitPrice,
                    ];
                }

                if ($stockErrors) {
                    $pdo->rollBack();
                    $orderErrors = array_merge($orderErrors, $stockErrors);
                } else {
                    $details = implode("\n", $lines);
                    $metaLines = [];
                    if ($grandTotal > 0) {
                        $metaLines[] = "Estimated Total: PHP " . number_format($grandTotal, 2);
                    }
                    $metaLines[] = "Payment: " . $orderOld['paymentMethod'];
                    $metaLines[] = "Contact: " . $orderOld['contactPhone'];
                    $metaLines[] = "Address: " . $orderOld['deliveryAddress'];
                    if ($orderOld['orderNotes'] !== '') {
                        $metaLines[] = "Remarks: " . $orderOld['orderNotes'];
                    }
                    $details .= "\n\nNotes: " . implode(" | ", $metaLines);

                    $nowStr        = date('Y-m-d H:i:s');
                    $trackToken    = bin2hex(random_bytes(8));
                    $isWalletOrder = !empty($allowedPayments[$orderOld['paymentMethod']]['wallet']);
                    $usePaymongo   = $isWalletOrder && r88PaymongoConfigured();
                    $payStatus     = $usePaymongo
                        ? ('Pending Payment (' . $orderOld['paymentMethod'] . ')')
                        : ($isWalletOrder ? 'Paid (E-Wallet)' : 'Pending (COD)');
                    $stmt = $pdo->prepare(
                        "INSERT INTO tbl_orderinfo (orderID, orderName, email, orderDetails, `date`, orderStatus, paymentMethod, paymentStatus, notifyChannel, contactPhone, trackToken, orderTotal, statusUpdatedAt)
                         VALUES (?, ?, ?, ?, ?, 'Order Received', ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([
                        bin2hex(random_bytes(4)),
                        $orderOld['orderName'],
                        $orderOld['email'],
                        $details,
                        $nowStr,
                        $orderOld['paymentMethod'],
                        $payStatus,
                        $orderOld['notifyChannel'],
                        $orderOld['contactPhone'],
                        $trackToken,
                        round($grandTotal, 2),
                        $nowStr,
                    ]);
                    $newId   = (int) $pdo->lastInsertId();
                    $orderNo = sprintf('ORD-%04d', $newId);
                    $pdo->prepare("UPDATE tbl_orderinfo SET orderID = ? WHERE id = ?")->execute([$orderNo, $newId]);
                    $pdo->commit();
                    $_SESSION['last_order_ts'] = time();

                    // Official PayMongo Checkout Session redirect (GCash / Maya / QRPh)
                    if ($usePaymongo) {
                        $pmRes = r88PaymongoCreateCheckoutSession([
                            'orderId'       => $newId,
                            'orderNo'       => $orderNo,
                            'trackToken'    => $trackToken,
                            'orderName'     => $orderOld['orderName'],
                            'email'         => $orderOld['email'],
                            'contactPhone'  => $orderOld['contactPhone'],
                            'paymentMethod' => $orderOld['paymentMethod'],
                            'grandTotal'    => $grandTotal,
                            'items'         => $pmItems,
                        ]);
                        if (!empty($pmRes['ok']) && !empty($pmRes['checkout_url'])) {
                            try {
                                $pdo->prepare("UPDATE tbl_orderinfo SET paymongo_session_id = ? WHERE id = ?")
                                    ->execute([(string)($pmRes['session_id'] ?? ''), $newId]);
                            } catch (PDOException $e) {
                                // Auto-add column if missing, then retry save
                                try {
                                    $pdo->exec("ALTER TABLE tbl_orderinfo ADD COLUMN paymongo_session_id VARCHAR(120) NULL AFTER paymentStatus");
                                    $pdo->prepare("UPDATE tbl_orderinfo SET paymongo_session_id = ? WHERE id = ?")
                                        ->execute([(string)($pmRes['session_id'] ?? ''), $newId]);
                                } catch (PDOException $e2) {}
                            }
                            header('Location: ' . $pmRes['checkout_url']);
                            exit;
                        }
                    }

                    // Dispatch automated Email or SMS notification with live tracker link & real-time timestamp
                    r88NotifyOrderEvent($pdo, $newId, 'placed');

                    header("Location: r88_order.php?ordered=" . urlencode($orderNo));
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $orderErrors[] = "Sorry, we couldn't save your order. Please try again.";
            }
        }
    }
}

// Load orderable inventory with descriptions & prices for Shopee-style product sheet
$orderable = [];
if ($pdo) {
    try {
        $orderable = $pdo->query(
            "SELECT id, itemNumber, itemName, itemDesc, itemCateg, itemQuant, itemPrice, itemUnit
             FROM tbl_inventoryinfo
             WHERE itemQuant > 0
             ORDER BY itemCateg, itemName"
        )->fetchAll();
    } catch (PDOException $e) {
        $orderable = [];
    }
}

$orderCategories = ['Glass' => [], 'Aluminum' => [], 'Roof' => []];
$catalogProducts = [];

foreach ($orderable as $product) {
    $category = $catAlias[strtolower(trim((string) ($product['itemCateg'] ?? '')))] ?? null;
    if (!$category || !isset($orderCategories[$category])) continue;

    $rawName  = (string) ($product['itemName'] ?? '');
    $baseName = productDisplayName($rawName);
    $groupKey = $category . '::' . strtolower($baseName);
    $price    = (float)($product['itemPrice'] ?? 0);
    $unit     = trim((string)($product['itemUnit'] ?? ''));

    if (!isset($orderCategories[$category][$groupKey])) {
        $orderCategories[$category][$groupKey] = [
            'key'        => $groupKey,
            'name'       => $baseName,
            'category'   => $category,
            'desc'       => trim((string)($product['itemDesc'] ?? '')) ?: 'Quality construction material from R88 Trading warehouse stock.',
            'image'      => productImagePath($rawName, $category),
            'totalStock' => 0,
            'minPrice'   => $price > 0 ? $price : null,
            'maxPrice'   => $price > 0 ? $price : null,
            'unit'       => $unit,
            'variants'   => [],
        ];
    }

    $qty = (int)($product['itemQuant'] ?? 0);
    $orderCategories[$category][$groupKey]['totalStock'] += $qty;
    if ($price > 0) {
        $curMin = $orderCategories[$category][$groupKey]['minPrice'];
        $curMax = $orderCategories[$category][$groupKey]['maxPrice'];
        $orderCategories[$category][$groupKey]['minPrice'] = $curMin === null ? $price : min($curMin, $price);
        $orderCategories[$category][$groupKey]['maxPrice'] = $curMax === null ? $price : max($curMax, $price);
    }
    $orderCategories[$category][$groupKey]['variants'][] = [
        'id'    => (int)$product['id'],
        'sku'   => (string)$product['itemNumber'],
        'name'  => $rawName,
        'qty'   => $qty,
        'price' => $price,
        'unit'  => $unit,
        'desc'  => trim((string)($product['itemDesc'] ?? '')),
        'image' => productImagePath($rawName, $category),
    ];
}

foreach ($orderCategories as $category => $groups) {
    $orderCategories[$category] = array_values($groups);
    foreach ($orderCategories[$category] as $g) {
        $catalogProducts[$g['key']] = $g;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Order</title>
<link rel="icon" type="image/png" href="favicon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="order.css?v=<?= filemtime(__DIR__ . '/order.css') ?>">
<link rel="stylesheet" href="profile-menu.css?v=<?= filemtime(__DIR__ . '/profile-menu.css') ?>">
<link rel="stylesheet" href="auth_modal.css?v=<?= filemtime(__DIR__ . '/auth_modal.css') ?>">
<link rel="stylesheet" href="site_footer.css?v=<?= filemtime(__DIR__ . '/site_footer.css') ?>">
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
    <a class="active" href="r88_order.php">Order</a>
  </nav>
  <?php require __DIR__ . '/r88_header_actions.php'; ?>
</header>

<main class="page-shell order-page">
  <div class="page-heading order-top-bar">
    <div>
      <span class="eyebrow">R88 Trading Ordering</span>
      <h1>Place an Order</h1>
    </div>
  </div>

  <section class="order-steps three-steps" aria-label="How to order">
    <div class="order-step">
      <span class="step-num">01</span>
      <div>
        <strong>Browse Materials</strong>
        <small>Filter by Glass, Aluminum, or Roof and view live prices.</small>
      </div>
    </div>
    <div class="order-step">
      <span class="step-num">02</span>
      <div>
        <strong>Tap Product &amp; Choose Size</strong>
        <small>Open the slide-up sheet to check details, price, size, and quantity.</small>
      </div>
    </div>
    <div class="order-step">
      <span class="step-num">03</span>
      <div>
        <strong>Order Now &amp; Enter Address</strong>
        <small>Click <b>Order Now</b> to checkout directly—or optionally add multiple items to Cart.</small>
      </div>
    </div>
  </section>

  <?php if ($orderDone !== ''): ?>
    <script>
      window.R88_NEW_ORDER_NO = <?= json_encode($orderDone, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    </script>
  <?php endif; ?>

  <?php if ($orderErrors): ?>
    <div class="notice error" role="alert">
      <?php foreach ($orderErrors as $err): ?>
        <div><?= e($err) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!$loggedIn): ?>
    <section class="notice" style="background:#ffffff;border:1px solid #e0ded7;border-top:3px solid #d6a34d;padding:28px;border-radius:3px;max-width:680px;margin-top:24px;">
      <h2 style="margin:0 0 8px;font-family:'Manrope',sans-serif;font-size:22px;font-weight:800;letter-spacing:-0.03em;">Sign in required to place an order</h2>
      <p style="margin:0 0 20px;color:#687178;font-size:14px;line-height:1.6;">You can browse our products and projects freely. Sign in or create an R88 Trading account when you are ready to add items to your cart and submit an order.</p>
      <div style="display:flex;flex-wrap:wrap;gap:10px;">
        <button type="button" class="btn primary" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in to complete your material order.">Sign In to Order</button>
        <button type="button" class="auth-header-btn ghost" style="min-height:46px;padding:0 20px;" data-auth-open="register" data-auth-next="r88_order.php" data-auth-reason="Create an account to reserve warehouse stock and place an order.">Create Account</button>
        <a class="auth-header-btn ghost" style="min-height:46px;padding:0 20px;" href="r88_products.php">Browse Products</a>
      </div>
    </section>
  <?php else: ?>

    <!-- Shopee-Style Catalog Controls -->
    <section class="shop-controls">
      <div class="order-tabs" role="tablist" aria-label="Material categories">
        <button type="button" class="active" data-order-category="All" role="tab" aria-selected="true" onclick="filterShopCategory('All')">
          All <span class="tab-count"><?= count($catalogProducts) ?></span>
        </button>
        <?php foreach ($orderCategories as $cat => $groups): if (!$groups) continue; ?>
          <button type="button" data-order-category="<?= e($cat) ?>" role="tab" aria-selected="false" onclick="filterShopCategory('<?= e($cat) ?>')">
            <?= e($cat) ?> <span class="tab-count"><?= count($groups) ?></span>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="order-search-wrap">
        <input type="search" id="orderProductSearch" placeholder="Search product, size, or SKU..." aria-label="Search products">
      </div>
    </section>

    <!-- Shopee-Style Visual Product Grid -->
    <?php if (!$catalogProducts): ?>
      <p class="empty">No products are available to order right now.</p>
    <?php else: ?>
      <section class="shop-grid" id="shopGrid" aria-label="Orderable products">
        <?php foreach ($catalogProducts as $prod):
            $varCount = count($prod['variants']);
            $searchIdx = strtolower($prod['name'] . ' ' . $prod['category'] . ' ' . $prod['desc'] . ' ' . implode(' ', array_column($prod['variants'], 'name')) . ' ' . implode(' ', array_column($prod['variants'], 'sku')));
        ?>
          <article
            class="shop-card"
            data-product-key="<?= e($prod['key']) ?>"
            data-category="<?= e($prod['category']) ?>"
            data-search="<?= e($searchIdx) ?>"
            tabindex="0"
            role="button"
            aria-label="Select options for <?= e($prod['name']) ?>"
            onclick="openProductSheet('<?= e($prod['key']) ?>')"
            onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openProductSheet('<?= e($prod['key']) ?>');}"
          >
            <div class="shop-card-media">
              <img src="<?= e($prod['image']) ?>" alt="<?= e($prod['name']) ?>" loading="lazy">
              <span class="shop-cat-badge"><?= e($prod['category']) ?></span>
            </div>
            <div class="shop-card-body">
              <h2><?= e($prod['name']) ?></h2>
              <?php if ($prod['minPrice'] !== null): ?>
                <div class="shop-card-price">
                  <?php if (abs($prod['maxPrice'] - $prod['minPrice']) < 0.01): ?>
                    &#8369;<?= number_format($prod['minPrice'], 2) ?>
                    <?php if ($prod['unit'] !== ''): ?><span>/ <?= e($prod['unit']) ?></span><?php endif; ?>
                  <?php else: ?>
                    &#8369;<?= number_format($prod['minPrice'], 2) ?> &ndash; &#8369;<?= number_format($prod['maxPrice'], 2) ?>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <p class="shop-card-desc"><?= e($prod['desc']) ?></p>
              <div class="shop-card-meta">
                <span><?= $varCount ?> <?= $varCount === 1 ? 'size' : 'sizes' ?></span>
                <span>&middot;</span>
                <span><?= number_format($prod['totalStock']) ?> in stock</span>
              </div>
              <span class="shop-card-cta">Order Now / Select Size <span>↗</span></span>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
      <p class="order-no-match" id="shopNoMatch" hidden>No products match your search or category filter.</p>
    <?php endif; ?>

    <!-- Always-Visible Floating Cart Button (visible while scrolling when cart is empty) -->
    <button type="button" class="floating-cart-fab" id="floatingCartFab" onclick="openCartDrawer()" aria-label="Open shopping cart">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.5l2.2 10.5h9.6L19.5 8H6.2"/><circle cx="9" cy="19" r="1.4"/><circle cx="16.5" cy="19" r="1.4"/></svg>
      <span>Cart</span>
      <span class="cart-badge" id="fabCartBadge">0</span>
    </button>

    <!-- Floating Bottom Cart Checkout Bar (appears when 1+ items are in cart) -->
    <div class="floating-cart-bar" id="floatingCartBar" hidden>
      <div class="floating-cart-info">
        <strong id="floatingCartCount">0 items in cart</strong>
        <small id="floatingCartUnits">0 total units</small>
      </div>
      <button type="button" class="btn primary floating-cart-cta" onclick="openCartDrawer()">Review Cart &amp; Checkout ↗</button>
    </div>

    <!-- Shopee-Style Bottom Slide-Up Product Sheet -->
    <div class="sheet-overlay" id="productSheet" role="dialog" aria-modal="true" aria-labelledby="sheetTitle" hidden>
      <div class="sheet-backdrop" onclick="closeProductSheet()"></div>
      <div class="sheet-panel">
        <div class="sheet-handle" aria-hidden="true"></div>
        <button type="button" class="sheet-close" onclick="closeProductSheet()" aria-label="Close product options">&times;</button>

        <div class="sheet-header">
          <img id="sheetImg" src="" alt="" class="sheet-thumb">
          <div class="sheet-head-info">
            <span class="sheet-cat" id="sheetCat"></span>
            <h2 id="sheetTitle"></h2>
            <p class="sheet-price" id="sheetPrice"></p>
            <p class="sheet-stock" id="sheetStock"></p>
            <p class="sheet-sku" id="sheetSku"></p>
          </div>
        </div>

        <div class="sheet-body">
          <div class="sheet-block">
            <span class="sheet-label">Product Details</span>
            <p class="sheet-desc" id="sheetDesc"></p>
          </div>

          <div class="sheet-block">
            <span class="sheet-label">Select Size / Specification</span>
            <div class="variant-chips" id="sheetVariants" role="radiogroup" aria-label="Choose product size"></div>
          </div>

          <div class="sheet-block sheet-qty-row">
            <div>
              <span class="sheet-label" style="margin:0;">Quantity</span>
              <small class="sheet-qty-hint" id="sheetQtyHint">Select a size first</small>
            </div>
            <div class="qty-stepper">
              <button type="button" id="sheetQtyMinus" onclick="stepSheetQty(-1)" aria-label="Decrease quantity">&minus;</button>
              <input type="number" id="sheetQtyInput" min="1" value="1" aria-label="Quantity">
              <button type="button" id="sheetQtyPlus" onclick="stepSheetQty(1)" aria-label="Increase quantity">+</button>
            </div>
          </div>
        </div>

        <div class="sheet-footer-wrap">
          <div class="sheet-subtotal-bar" id="sheetSubtotalBar" hidden>
            <span>Estimated Subtotal</span>
            <strong id="sheetSubtotalVal">&#8369;0.00</strong>
          </div>
          <div class="sheet-footer">
            <button type="button" class="btn sheet-add-btn" id="sheetAddCartBtn" onclick="addSheetToCart(false)">Add to Cart</button>
            <button type="button" class="btn primary sheet-buy-btn" id="sheetOrderNowBtn" onclick="orderDirectNow()">Order Now ↗</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Cart & Delivery Address Checkout Slide-Over Drawer -->
    <div class="cart-overlay" id="cartDrawer" role="dialog" aria-modal="true" aria-labelledby="cartDrawerTitle" hidden>
      <div class="cart-backdrop" onclick="closeCartDrawer()"></div>
      <div class="cart-panel">
        <div class="cart-head">
          <div>
            <span class="eyebrow">CHECKOUT</span>
            <h2 id="cartDrawerTitle">Your Order Cart</h2>
          </div>
          <button type="button" class="sheet-close" style="position:static;" onclick="closeCartDrawer()" aria-label="Close cart">&times;</button>
        </div>

        <div class="cart-scroll">
          <div id="cartEmptyState" class="cart-empty">
            <strong>Your cart is empty</strong>
            <p>Tap any product on the page to choose a size and add it to your cart.</p>
          </div>

          <ul class="cart-items-list" id="cartItemsList"></ul>

          <div class="cart-total-bar" id="cartTotalBar" hidden>
            <span>Estimated Total</span>
            <strong id="cartTotalVal">&#8369;0.00</strong>
          </div>

          <form method="post" action="r88_order.php" id="orderForm" class="checkout-form" hidden>
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="place_order" value="1">
            <div id="orderSelections"></div>

            <div class="checkout-section-title">Order Details &amp; Delivery Address</div>

            <div class="checkout-field">
              <label for="orderNameInput">Full Name</label>
              <input type="text" id="orderNameInput" name="orderName" required maxlength="255" placeholder="Juan Dela Cruz" value="<?= e($orderOld['orderName']) ?>">
            </div>

            <div class="checkout-row">
              <div class="checkout-field">
                <label for="orderEmailInput">Email</label>
                <input type="email" id="orderEmailInput" name="email" required maxlength="255" placeholder="name@company.com" value="<?= e($orderOld['email']) ?>">
              </div>
              <div class="checkout-field">
                <label for="orderPhoneInput">Contact Number</label>
                <input type="tel" id="orderPhoneInput" name="contactPhone" required maxlength="11" inputmode="numeric" pattern="[0-9]{11}" placeholder="09171234567" oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)" value="<?= e(substr(preg_replace('/\D+/', '', $orderOld['contactPhone']), 0, 11)) ?>">
              </div>
            </div>

            <div class="checkout-field">
              <label for="orderAddressInput">Delivery Address</label>
              <textarea id="orderAddressInput" name="deliveryAddress" rows="2" required minlength="8" maxlength="400" style="resize:none;overflow-y:hidden;" oninput="this.style.height='auto';this.style.height=Math.max(64,this.scrollHeight)+'px';" placeholder="House/Bldg No., Street, Barangay, City, Province"><?= e($orderOld['deliveryAddress']) ?></textarea>
            </div>

            <div class="checkout-field">
              <label>Payment Method</label>
              <div class="payment-options" role="radiogroup" aria-label="Payment method">
                <?php foreach ($allowedPayments as $pmLabel => $pmCfg):
                    $pmChecked = ($orderOld['paymentMethod'] === $pmLabel);
                    $isWallet  = !empty($pmCfg['wallet']);
                    $linkedNum = $isWallet ? ($linkedWallets[$pmLabel] ?? '') : '';
                ?>
                  <label class="payment-option">
                    <input
                      type="radio"
                      name="paymentMethod"
                      value="<?= e($pmLabel) ?>"
                      data-is-wallet="<?= $isWallet ? '1' : '0' ?>"
                      data-app-url="<?= e($pmCfg['appUrl'] ?? '') ?>"
                      <?= $pmChecked ? 'checked' : '' ?>
                      required
                    >
                    <span class="payment-option-card has-brand">
                      <span class="pay-brand-ic <?= e($pmCfg['cls']) ?>" aria-hidden="true"><?= !empty($pmCfg['svg']) ? $pmCfg['svg'] : e($pmCfg['badge']) ?></span>
                      <span class="pay-card-copy">
                        <strong>
                          <?= e($pmLabel) ?>
                          <?php if ($isWallet): ?>
                            <span class="wallet-status-pill<?= $linkedNum !== '' ? ' is-linked' : '' ?>" data-wallet-pill="<?= e($pmLabel) ?>" title="Authorize or change <?= e($pmLabel) ?> account">
                              <?= $linkedNum !== '' ? 'Linked ✓ ' . e(maskWalletNum($linkedNum)) : 'Link App' ?>
                            </span>
                          <?php endif; ?>
                        </strong>
                        <small><?= e($pmCfg['hint']) ?></small>
                      </span>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>

              <div class="wallet-link-feedback" id="walletLinkFeedback" hidden style="margin-top:8px;"></div>
            </div>

            <div class="checkout-field">
              <label>Order Notification Preference</label>
              <div class="payment-options" role="radiogroup" aria-label="Order notification channel" style="grid-template-columns:1fr 1fr;">
                <label class="payment-option">
                  <input type="radio" name="notifyChannel" value="email" <?= $orderOld['notifyChannel'] !== 'sms' ? 'checked' : '' ?> required>
                  <span class="payment-option-card">
                    <strong>Email Alert</strong>
                    <small>Order details &amp; tracker link via Email</small>
                  </span>
                </label>
                <label class="payment-option">
                  <input type="radio" name="notifyChannel" value="sms" <?= $orderOld['notifyChannel'] === 'sms' ? 'checked' : '' ?> required>
                  <span class="payment-option-card">
                    <strong>SMS Alert</strong>
                    <small>Order details &amp; tracker link via SMS</small>
                  </span>
                </label>
              </div>
            </div>

            <div class="checkout-field">
              <label for="orderNotesInput">Order Notes <span class="optional">(optional)</span></label>
              <textarea id="orderNotesInput" name="orderNotes" rows="2" maxlength="500" style="resize:none;overflow-y:hidden;" oninput="this.style.height='auto';this.style.height=Math.max(64,this.scrollHeight)+'px';" placeholder="Preferred delivery schedule, custom cut instructions..."><?= e($orderOld['orderNotes']) ?></textarea>
            </div>

            <button class="btn primary checkout-submit" type="submit" id="checkoutSubmitBtn" disabled>
              Place Order
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- Quick Toast Notification -->
    <div class="shop-toast" id="shopToast" role="status" aria-live="polite" hidden></div>

    <script>
      window.R88_CATALOG = <?= json_encode($catalogProducts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
      window.R88_LINKED_WALLETS = <?= json_encode($linkedWallets, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    </script>
  <?php endif; ?>
</main>

<?php if ($loggedIn): ?>
<script src="order.js?v=<?= filemtime(__DIR__ . '/order.js') ?>"></script>
<?php endif; ?>
<?php require __DIR__ . '/site_footer.php'; ?>
<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>
