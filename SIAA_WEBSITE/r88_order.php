<?php
require_once __DIR__ . '/r88_bootstrap.php';

$profileName = trim((string) ($_SESSION['user_name'] ?? $_SESSION['name'] ?? $_SESSION['username'] ?? ''));
$profileEmail = trim((string) ($_SESSION['email'] ?? $_SESSION['user_email'] ?? $_SESSION['userEmail'] ?? ''));

// ----------------------------------------------------------
// Orders: the customer picks products + quantities. Placing the order
// saves it in tbl_orderinfo AND subtracts the quantities from
// tbl_inventoryinfo, all inside one database transaction.
// ----------------------------------------------------------
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$orderErrors = [];
$orderOld    = ['orderName' => $profileName, 'orderNotes' => ''];
$orderItems  = []; // inventory id => quantity (also used to re-fill the form after an error)
$orderDone   = trim((string) ($_GET['ordered'] ?? '')); // order number after a successful redirect

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $orderOld['orderName']  = trim($_POST['orderName'] ?? '');
    $orderOld['orderNotes'] = trim($_POST['orderNotes'] ?? '');

    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $orderErrors[] = "Your session expired. Please reload the page and try again.";
    }
    if ($orderOld['orderName'] === '' || mb_strlen($orderOld['orderName']) > 255) {
        $orderErrors[] = "Please enter your name (up to 255 characters).";
    }
    if ($profileEmail === '' || !filter_var($profileEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($profileEmail) > 255) {
        $orderErrors[] = "Please add a valid email address to your Profile before ordering.";
    }
    if (mb_strlen($orderOld['orderNotes']) > 500) {
        $orderErrors[] = "Notes can be up to 500 characters.";
    }

    // Read the chosen products (item_id[] + item_qty[]); duplicates are merged
    $ids  = $_POST['item_id']  ?? [];
    $qtys = $_POST['item_qty'] ?? [];
    $badQty = false;
    if (is_array($ids) && is_array($qtys)) {
        foreach ($ids as $k => $rawId) {
            if (!is_scalar($rawId) || trim((string) $rawId) === '') continue; // empty row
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

    if (!$orderErrors) {
        if (!$pdo) {
            $orderErrors[] = "We can't reach the database right now. Please try again later.";
        } else {
            try {
                $pdo->beginTransaction();

                // Lock each product row so two customers can't buy the same last pieces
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
                    // Undo any stock already subtracted for this order
                    $pdo->rollBack();
                    $orderErrors = array_merge($orderErrors, $stockErrors);
                } else {
                    $details = implode("\n", $lines);
                    if ($orderOld['orderNotes'] !== '') {
                        $details .= "\n\nNotes: " . $orderOld['orderNotes'];
                    }

                    // Temporary orderID, replaced below by a readable number built from the row id
                    $stmt = $pdo->prepare(
                        "INSERT INTO tbl_orderinfo (orderID, orderName, email, orderDetails, `date`)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([
                        bin2hex(random_bytes(4)),
                        $orderOld['orderName'],
                        $profileEmail,
                        $details,
                        date('Y-m-d'),
                    ]);
                    $newId   = (int) $pdo->lastInsertId();
                    $orderNo = sprintf('ORD-%04d', $newId);
                    $pdo->prepare("UPDATE tbl_orderinfo SET orderID = ? WHERE id = ?")->execute([$orderNo, $newId]);
                    $pdo->commit();

                    // Post/Redirect/Get: avoids re-submitting on refresh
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

// Products the customer can pick (loaded after the order is processed, so the numbers are fresh)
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
        // The form will show "no products available"
    }
}

// Group orderable inventory into customer-facing material tabs and product-size choices.
$orderCategories = ['Glass' => [], 'Aluminum' => [], 'Roof' => []];
foreach ($orderable as $product) {
    $category = $catAlias[strtolower(trim((string) ($product['itemCateg'] ?? '')))] ?? null;
    if (!$category) continue;
    $baseName = productDisplayName((string) ($product['itemName'] ?? ''));
    $groupKey = strtolower($baseName);
    if (!isset($orderCategories[$category][$groupKey])) {
        $orderCategories[$category][$groupKey] = [
            'name' => $baseName,
            'variants' => [],
        ];
    }
    $orderCategories[$category][$groupKey]['variants'][] = $product;
}
foreach ($orderCategories as $category => $groups) {
    $orderCategories[$category] = array_values($groups);
}

// <option> list retained for compatibility with any older scripts/templates.
function productOptions(array $orderable, int $selectedId = 0): string {
    $out = '<option value="">Choose a product…</option>';
    $groups = [];
    foreach ($orderable as $p) {
        $groups[(string) ($p['itemCateg'] ?? 'Other')][] = $p;
    }
    foreach ($groups as $cat => $items) {
        $out .= '<optgroup label="' . e($cat) . '">';
        foreach ($items as $p) {
            $sel = ((int) $p['id'] === $selectedId) ? ' selected' : '';
            $out .= '<option value="' . (int) $p['id'] . '" data-max="' . (int) $p['itemQuant'] . '"' . $sel . '>'
                  . e($p['itemName']) . ' — ' . (int) $p['itemQuant'] . ' in stock</option>';
        }
        $out .= '</optgroup>';
    }
    return $out;
}

// Which view to open when the page loads
$startView = ($orderErrors || $orderDone !== '') ? 'Orders' : 'Home';

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($siteName) ?> · Order</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="order.css"><link rel="stylesheet" href="profile-menu.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="r88_home.php"><img src="logo.png" alt="<?= e($siteName) ?>"></a>
  <nav class="site-nav" aria-label="Main navigation">
    <a href="r88_home.php">Home</a><a href="r88_products.php">Products</a><a href="r88_order.php">Orders</a>
  </nav>
  <?php require __DIR__ . '/profile_menu.php'; ?>
  <form class="logout-form" method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>"><button class="logout-btn" type="submit">Logout</button></form>
</header>
<main class="page-shell order-page"><div class="page-heading"><div><span class="eyebrow">R88 Trading ordering</span><h1>Place an Order</h1><p>Choose a material, select a product size, and send your request.</p></div></div><?php if ($orderDone !== ''): ?><div class="notice success">Order received! Your order number is <strong><?= e($orderDone) ?></strong>.</div><?php endif; ?><?php if ($orderErrors): ?><div class="notice error"><?php foreach ($orderErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div><?php endif; ?><form method="post" action="r88_order.php" id="orderForm"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="place_order" value="1"><label>Your name<input type="text" name="orderName" required maxlength="255" value="<?= e($orderOld['orderName']) ?>"></label><label>Products</label><?php if (!$orderable): ?><p class="empty">No products are available to order right now.</p><?php else: ?><p class="hint">Choose a material tab, then select a product size and quantity.</p><div class="order-tabs" role="tablist"><?php foreach ($orderCategories as $cat => $groups): if (!$groups) continue; ?><button type="button" data-order-category="<?= e($cat) ?>" onclick="showOrderCategory('<?= e($cat) ?>')"><?= e($cat) ?></button><?php endforeach; ?></div><div id="orderSelections"></div><?php foreach ($orderCategories as $cat => $groups): if (!$groups) continue; ?><section class="order-panel" data-order-panel="<?= e($cat) ?>" hidden><div class="order-grid"><?php foreach ($groups as $group): $firstId=(int)$group['variants'][0]['id']; ?><article class="order-card"><h2><?= e($group['name']) ?></h2><label>Size<select class="size-select" onchange="syncOrderProduct(this)" aria-label="Choose size for <?= e($group['name']) ?>"><option value="">Select a size...</option><?php foreach ($group['variants'] as $variant): ?><option value="<?= (int)$variant['id'] ?>"><?= e($variant['itemName']) ?> · <?= (int)$variant['itemQuant'] ?> in stock</option><?php endforeach; ?></select></label><label class="qty-label">Quantity<input type="number" class="product-qty" min="1" step="1" value="1" disabled></label></article><?php endforeach; ?></div></section><?php endforeach; ?><p class="hint">Select a size on at least one product before submitting.</p><?php endif; ?><label>Notes <span class="optional">(optional)</span><textarea name="orderNotes" rows="4" maxlength="500" placeholder="Length needed, delivery address, contact number..."><?= e($orderOld['orderNotes']) ?></textarea></label><button class="btn primary submit" type="submit"<?= $orderable ? '' : ' disabled' ?>>Submit Order</button></form></main><script src="order.js"></script>

<footer><?= e($siteName) ?> <span>·</span> Construction materials made easier to source.</footer>
</body></html>
