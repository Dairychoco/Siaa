<?php
require_once __DIR__ . '/r88_bootstrap.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$orderErrors = [];
$orderOld    = [
    'orderName'  => '',
    'email'      => !empty($loggedIn) ? (string)($_SESSION['email'] ?? '') : '',
    'orderNotes' => '',
];
$orderItems  = [];
$orderDone   = trim((string) ($_GET['ordered'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $orderOld['orderName']  = trim($_POST['orderName'] ?? '');
    $orderOld['email']      = trim($_POST['email'] ?? '');
    $orderOld['orderNotes'] = trim($_POST['orderNotes'] ?? '');

    if (!$loggedIn) {
        $orderErrors[] = "Please sign in or create an account before placing an order.";
    } else {
        if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
            $orderErrors[] = "Your session expired. Please reload the page and try again.";
        }
        if ($orderOld['orderName'] === '' || mb_strlen($orderOld['orderName']) > 255) {
            $orderErrors[] = "Please enter your name (up to 255 characters).";
        }
        if (!filter_var($orderOld['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($orderOld['email']) > 255) {
            $orderErrors[] = "Please enter a valid email address.";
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
            $orderErrors[] = "Please choose at least one product.";
        }
    }

    if (!$orderErrors) {
        if (!$pdo) {
            $orderErrors[] = "We can't reach the database right now. Please try again later.";
        } else {
            try {
                $pdo->beginTransaction();

                ksort($orderItems);
                $sel = $pdo->prepare("SELECT itemNumber, itemName, itemQuant FROM tbl_inventoryinfo WHERE id = ? FOR UPDATE");
                $upd = $pdo->prepare("UPDATE tbl_inventoryinfo SET itemQuant = ?, itemStats = ? WHERE id = ?");

                $lines = [];
                $stockErrors = [];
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
                    $lines[] = "{$qty} x {$row['itemName']} (SKU {$row['itemNumber']})";
                }

                if ($stockErrors) {
                    $pdo->rollBack();
                    $orderErrors = array_merge($orderErrors, $stockErrors);
                } else {
                    $details = implode("\n", $lines);
                    if ($orderOld['orderNotes'] !== '') {
                        $details .= "\n\nNotes: " . $orderOld['orderNotes'];
                    }

                    $stmt = $pdo->prepare(
                        "INSERT INTO tbl_orderinfo (orderID, orderName, email, orderDetails, `date`)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([
                        bin2hex(random_bytes(4)),
                        $orderOld['orderName'],
                        $orderOld['email'],
                        $details,
                        date('Y-m-d'),
                    ]);
                    $newId   = (int) $pdo->lastInsertId();
                    $orderNo = sprintf('ORD-%04d', $newId);
                    $pdo->prepare("UPDATE tbl_orderinfo SET orderID = ? WHERE id = ?")->execute([$orderNo, $newId]);
                    $pdo->commit();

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

$orderable = [];
if ($pdo) {
    try {
        $orderable = $pdo->query(
            "SELECT id, itemNumber, itemName, itemCateg, itemQuant
             FROM tbl_inventoryinfo
             WHERE itemQuant > 0
             ORDER BY itemCateg, itemName"
        )->fetchAll();
    } catch (PDOException $e) {
        // Shows empty state
    }
}

$orderCategories = ['Glass' => [], 'Aluminum' => [], 'Roof' => []];
foreach ($orderable as $product) {
    $category = $catAlias[strtolower(trim((string) ($product['itemCateg'] ?? '')))] ?? null;
    if (!$category) continue;
    $baseName = productDisplayName((string) ($product['itemName'] ?? ''));
    $groupKey = strtolower($baseName);
    if (!isset($orderCategories[$category][$groupKey])) {
        $orderCategories[$category][$groupKey] = [
            'name'     => $baseName,
            'variants' => [],
        ];
    }
    $orderCategories[$category][$groupKey]['variants'][] = $product;
}
foreach ($orderCategories as $category => $groups) {
    $orderCategories[$category] = array_values($groups);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Order</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="order.css?v=<?= filemtime(__DIR__ . '/order.css') ?>">
<link rel="stylesheet" href="profile-menu.css">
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
    <a class="active" href="r88_order.php">Orders</a>
  </nav>
  <?php require __DIR__ . '/r88_header_actions.php'; ?>
</header>

<main class="page-shell order-page">
  <div class="page-heading">
    <div>
      <span class="eyebrow">R88 Trading Ordering</span>
      <h1>Place an Order</h1>
      <p>Choose a material, select a product size, and send your request.</p>
    </div>
  </div>

  <section class="order-steps" aria-label="How to order">
    <div class="order-step">
      <span class="step-num">01</span>
      <div>
        <strong>Sign In to Your Account</strong>
        <small>Sign in or create an account to reserve live warehouse stock.</small>
      </div>
    </div>
    <div class="order-step">
      <span class="step-num">02</span>
      <div>
        <strong>Pick a Material Category</strong>
        <small>Select Glass, Aluminum, or Roof from the tabs below.</small>
      </div>
    </div>
    <div class="order-step">
      <span class="step-num">03</span>
      <div>
        <strong>Choose Size &amp; Quantity</strong>
        <small>Pick your exact specification and enter the units needed.</small>
      </div>
    </div>
    <div class="order-step">
      <span class="step-num">04</span>
      <div>
        <strong>Review &amp; Submit</strong>
        <small>Check your Selected Items, add notes, and get your Order ID.</small>
      </div>
    </div>
  </section>

  <?php if ($orderDone !== ''): ?>
    <div class="notice success">Order received! Your order number is <strong><?= e($orderDone) ?></strong>.</div>
  <?php endif; ?>

  <?php if ($orderErrors): ?>
    <div class="notice error">
      <?php foreach ($orderErrors as $err): ?>
        <div><?= e($err) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!$loggedIn): ?>
    <section class="notice" style="background:#ffffff;border:1px solid #e0ded7;border-top:3px solid #d6a34d;padding:28px;border-radius:3px;max-width:680px;">
      <h2 style="margin:0 0 8px;font-family:'Manrope',sans-serif;font-size:22px;font-weight:800;letter-spacing:-0.03em;">Sign in required to place an order</h2>
      <p style="margin:0 0 20px;color:#687178;font-size:14px;line-height:1.6;">You can browse our products and projects freely. Sign in or create an R88 Trading account when you are ready to reserve stock and submit an order.</p>
      <div style="display:flex;flex-wrap:wrap;gap:10px;">
        <button type="button" class="btn primary" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in to complete your material order.">Sign In to Order</button>
        <button type="button" class="auth-header-btn ghost" style="min-height:46px;padding:0 20px;" data-auth-open="register" data-auth-next="r88_order.php" data-auth-reason="Create an account to reserve warehouse stock and place an order.">Create Account</button>
        <a class="auth-header-btn ghost" style="min-height:46px;padding:0 20px;" href="r88_products.php">Browse Products</a>
      </div>
    </section>
  <?php else: ?>
  <form method="post" action="r88_order.php" id="orderForm">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="place_order" value="1">

    <div class="order-field-row">
      <label>Your name
        <input type="text" name="orderName" required maxlength="255" placeholder="Juan Dela Cruz" value="<?= e($orderOld['orderName']) ?>">
      </label>

      <label>Email
        <input type="email" name="email" required maxlength="255" placeholder="name@company.com" value="<?= e($orderOld['email']) ?>">
      </label>
    </div>

    <div class="order-section-head">
      <div>
        <span class="order-step-label">Products</span>
        <p class="hint" style="margin:4px 0 0;">Start by selecting a material category below, then choose a size and quantity.</p>
      </div>
      <div class="order-search-wrap" id="orderSearchWrap" hidden>
        <input type="search" id="orderProductSearch" placeholder="Filter products in this category..." aria-label="Filter products">
      </div>
    </div>

    <?php if (!$orderable): ?>
      <p class="empty">No products are available to order right now.</p>
    <?php else: ?>
      <div class="order-tabs" role="tablist" aria-label="Material categories">
        <button type="button" class="active" data-order-category="__blank__" role="tab" aria-selected="true" onclick="showOrderCategory('__blank__')">
          Select Material
        </button>
        <?php foreach ($orderCategories as $cat => $groups): if (!$groups) continue; ?>
          <button type="button" data-order-category="<?= e($cat) ?>" role="tab" aria-selected="false" onclick="showOrderCategory('<?= e($cat) ?>')">
            <?= e($cat) ?> <span class="tab-count"><?= count($groups) ?></span>
          </button>
        <?php endforeach; ?>
      </div>

      <div id="orderSelections"></div>

      <!-- 1st Tab: Blank default state so products start at the 2nd tab -->
      <section class="order-panel order-blank-panel" data-order-panel="__blank__">
        <div class="order-blank-box">
          <strong>No material category selected yet</strong>
          <p>Choose <b>Glass</b>, <b>Aluminum</b>, or <b>Roof</b> above to view available products, sizes, and live stock counts.</p>
        </div>
      </section>

      <?php foreach ($orderCategories as $cat => $groups): if (!$groups) continue; ?>
        <section class="order-panel" data-order-panel="<?= e($cat) ?>" hidden>
          <div class="order-grid">
            <?php foreach ($groups as $group):
                $varCount = count($group['variants']);
            ?>
              <article class="order-card" data-product-name="<?= e(strtolower($group['name'])) ?>">
                <div class="order-card-head">
                  <div>
                    <h2><?= e($group['name']) ?></h2>
                    <span class="variant-meta"><?= $varCount ?> <?= $varCount === 1 ? 'size' : 'sizes' ?> available</span>
                  </div>
                  <button type="button" class="card-clear-btn" onclick="clearOrderCard(this)" hidden>Clear</button>
                </div>
                <label>Size / Specification
                  <select class="size-select" onchange="syncOrderProduct(this)" aria-label="Choose size for <?= e($group['name']) ?>">
                    <option value="">Select a size...</option>
                    <?php foreach ($group['variants'] as $variant): ?>
                      <option value="<?= (int) $variant['id'] ?>" data-label="<?= e($variant['itemName']) ?>" data-max="<?= (int) $variant['itemQuant'] ?>">
                        <?= e($variant['itemName']) ?> &middot; <?= (int) $variant['itemQuant'] ?> in stock
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="qty-label">Quantity
                  <input type="number" class="product-qty" min="1" step="1" value="1" oninput="updateOrderSummary()" disabled>
                </label>
              </article>
            <?php endforeach; ?>
          </div>
          <p class="order-no-match" hidden>No products in <?= e($cat) ?> match your filter.</p>
        </section>
      <?php endforeach; ?>

      <!-- Live Selected Items Summary -->
      <div class="order-summary" id="orderSummary" hidden>
        <div class="order-summary-head">
          <strong>Selected Items</strong>
          <span id="orderSummaryCount">0 items</span>
        </div>
        <ul class="order-summary-list" id="orderSummaryList"></ul>
      </div>
    <?php endif; ?>

    <label>Notes <span class="optional">(optional)</span>
      <textarea name="orderNotes" rows="4" maxlength="500" placeholder="Length needed, delivery address, contact number..."><?= e($orderOld['orderNotes']) ?></textarea>
    </label>

    <button class="btn primary submit" type="submit"<?= $orderable ? '' : ' disabled' ?>>Submit Order</button>
  </form>
  <?php endif; ?>
</main>

<?php if ($loggedIn): ?>
<script src="order.js?v=<?= filemtime(__DIR__ . '/order.js') ?>"></script>
<?php endif; ?>
<?php require __DIR__ . '/site_footer.php'; ?>
<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>