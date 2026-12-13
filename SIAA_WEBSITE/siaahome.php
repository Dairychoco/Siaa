<?php
session_start();
require_once "auth.php";

// Members only: not logged in -> login page
if (empty($_SESSION['user_id'])) {
    header("Location: loginpage.php");
    exit;
}
// Admins belong on the dashboard (delete these 3 lines if admins should also see this page)
if (refreshRole($pdo) === 'admin') {
    header("Location: homedb.php");
    exit;
}

// ==========================================================
// R88 Trading — siaahome.php
// Same markup/behaviour as siaahome.html, but data-driven.
// ==========================================================

$siteName = 'R88 Trading';
$tagline  = 'Better Stock Control. Faster Operations. Happier Customers.';

// Small helper for safe output
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// Hero product cards (class, label, background image, target page)
$cards = [
    ['class' => 'c1', 'label' => 'Roof',     'img' => 'pictureSiaa2.jpg', 'go' => 'Roof'],
    ['class' => 'c2', 'label' => 'Glass',    'img' => 'pictureSiaa3.jpg', 'go' => 'Glass'],
    ['class' => 'c3', 'label' => 'Aluminum', 'img' => 'pictureSiaa.jpg',  'go' => 'Aluminum'],
];

// Product catalogue: category => list of types (name, short description, swatch colours)
$catalog = [
    'Roof' => [
        ['Corrugated Sheet',   'Classic wavy profile. Light, affordable and easy to install.',        '#8e9bb5', '#c9d1dc'],
        ['Rib-Type Long Span', 'Cut to length for one-piece runs with fewer leaks.',                  '#4b5159', '#a9b0b8'],
        ['Tile-Span',          'Pre-painted sheet with a clay-tile look.',                            '#a8553a', '#d98b6a'],
        ['Insulated Panel',    'Steel skin with an insulating core to keep the heat out.',            '#6c7a89', '#dfe5ea'],
        ['Polycarbonate',      'Translucent roofing for carports, walkways and skylights.',           '#7cc3d6', '#e2f3f8'],
        ['Ridge & Accessories','Ridge rolls, flashings, gutters and fasteners.',                      '#3b4a45', '#8aa095'],
    ],
    'Glass' => [
        ['Clear Glass',     'Standard float glass for windows and doors.',                            '#b9dfe8', '#eaf6f9'],
        ['Tinted Glass',    'Reduces glare and heat. Available in bronze, grey and green.',           '#4f6b73', '#9fb8bf'],
        ['Tempered Glass',  'Heat-treated for strength. Breaks into small, safer pieces.',            '#2a7d96', '#8fd0e2'],
        ['Laminated Glass', 'Two layers bonded together. Holds in place when cracked.',               '#5d8fa3', '#cfe4ec'],
        ['Frosted Glass',   'Diffused finish for bathrooms and partitions.',                          '#c8d6da', '#f1f5f6'],
        ['Mirror',          'Silvered glass cut to size for walls and cabinets.',                     '#9aa6ad', '#e6eaec'],
    ],
    'Aluminum' => [
        ['Sliding Window & Door Frames', 'Powder-coated frames for sliding systems.',                 '#4b5159', '#c9cdd2'],
        ['Casement & Awning Frames',     'Side- or top-hinged frames with tight seals.',              '#59616b', '#b5bcc4'],
        ['Composite Panel',              'Flat panels for facades, signage and cladding.',            '#1a7d96', '#7fc4d6'],
        ['Tubes & Square Bars',          'Hollow sections for railings, frames and fabrication.',     '#8e9bb5', '#d7dde6'],
        ['Angle & Flat Bars',            'Structural sections cut to your length.',                   '#6b7280', '#c4c9d0'],
        ['Plain Sheet & Checkered Plate','Sheets for roofing, flooring and trim.',                    '#a9b0b8', '#e4e7ea'],
    ],
];

// ----------------------------------------------------------
// Live inventory from the database (same table inventory.php uses)
// ----------------------------------------------------------
require_once "db.php"; // provides $pdo (PDO instance, or null if the connection failed)

// Inventory category name => catalogue tab name
$catAlias = [
    'roof' => 'Roof', 'roofing' => 'Roof',
    'glass' => 'Glass',
    'aluminum' => 'Aluminum', 'aluminium' => 'Aluminum',
];

function stockLabel(int $qty): array {
    if ($qty > 20) return ['In Stock', 'in'];
    if ($qty > 0)  return ['Low Stock', 'low'];
    return ['Out of Stock', 'out'];
}

// Display one clean product name by removing variant sizes/thicknesses.
function productDisplayName(string $name): string {
    $name = trim($name);
    $name = preg_replace('/\s*[-–—]\s*\d+(?:\.\d+)?\s*(?:mm|cm|m|in|inch|inches|ft|feet|["”’])\s*$/iu', '', $name) ?? $name;
    $name = preg_replace('/\s+\d+(?:\.\d+)?\s*(?:mm|cm|m|in|inch|inches|ft|feet|["”’])\s*$/iu', '', $name) ?? $name;
    return trim($name);
}

$stock = ['Roof' => [], 'Glass' => [], 'Aluminum' => []];
if ($pdo) {
    try {
        $rows = $pdo->query(
            "SELECT id, itemNumber, itemName, itemDesc, itemCateg, itemQuant
             FROM tbl_inventoryinfo
             WHERE itemQuant > 0
             ORDER BY itemName"
        )->fetchAll();
        $grouped = [];
        foreach ($rows as $r) {
            $key = $catAlias[strtolower(trim((string) ($r['itemCateg'] ?? '')))] ?? null;
            if (!$key) continue;

            $displayName = productDisplayName((string) $r['itemName']);
            $variantName = (string) $r['itemName'];
            $groupKey = strtolower($displayName);
            if (!isset($grouped[$key][$groupKey])) {
                $r['itemName'] = $displayName;
                $r['itemQuant'] = (int) $r['itemQuant'];
                $r['variants'] = [[
                    'id' => (int) $r['id'],
                    'name' => $variantName,
                    'qty' => (int) $r['itemQuant'],
                ]];
                $grouped[$key][$groupKey] = $r;
            } else {
                $grouped[$key][$groupKey]['itemQuant'] += (int) $r['itemQuant'];
                $grouped[$key][$groupKey]['variants'][] = [
                    'id' => (int) $r['id'],
                    'name' => (string) $r['itemName'],
                    'qty' => (int) $r['itemQuant'],
                ];
            }
        }
        foreach ($stock as $category => $_items) {
            $stock[$category] = array_values($grouped[$category] ?? []);
        }
    } catch (PDOException $e) {
        // Leave $stock empty: the page still works without live stock
    }
}

// Keep the customer-facing catalogue in sync with products that are actually available.
$catalogSwatches = [
    'Roof' => ['#8e9bb5', '#c9d1dc'],
    'Glass' => ['#b9dfe8', '#eaf6f9'],
    'Aluminum' => ['#59616b', '#c9cdd2'],
];
foreach ($stock as $cat => $items) {
    $catalog[$cat] = [];
    foreach ($items as $item) {
        $desc = trim((string) ($item['itemDesc'] ?? ''));
        $catalog[$cat][] = [
            (string) $item['itemName'],
            $desc !== '' ? $desc : 'Available for your next project.',
            $catalogSwatches[$cat][0],
            $catalogSwatches[$cat][1],
            (string) ($item['itemNumber'] ?? ''),
        ];
    }
}

// ----------------------------------------------------------
// Orders: the customer picks products + quantities. Placing the order
// saves it in tbl_orderinfo AND subtracts the quantities from
// tbl_inventoryinfo, all inside one database transaction.
// ----------------------------------------------------------
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$orderErrors = [];
$orderOld    = ['orderName' => '', 'email' => '', 'orderNotes' => ''];
$orderItems  = []; // inventory id => quantity (also used to re-fill the form after an error)
$orderDone   = trim((string) ($_GET['ordered'] ?? '')); // order number after a successful redirect

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $orderOld['orderName']  = trim($_POST['orderName'] ?? '');
    $orderOld['email']      = trim($_POST['email'] ?? '');
    $orderOld['orderNotes'] = trim($_POST['orderNotes'] ?? '');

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
                        $orderOld['email'],
                        $details,
                        date('Y-m-d'),
                    ]);
                    $newId   = (int) $pdo->lastInsertId();
                    $orderNo = sprintf('ORD-%04d', $newId);
                    $pdo->prepare("UPDATE tbl_orderinfo SET orderID = ? WHERE id = ?")->execute([$orderNo, $newId]);
                    $pdo->commit();

                    // Post/Redirect/Get: avoids re-submitting on refresh
                    header("Location: siaahome.php?ordered=" . urlencode($orderNo));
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

// <option> list for one product row, grouped by category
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

// Feature row (icon SVG inner paths are trusted, hard-coded markup)
$features = [
    [
        'go'    => 'Inventory',
        'bg'    => '#d4e8dd',
        'title' => 'Inventory Management',
        'text'  => 'Track stock levels, manage product availability, and avoid stockouts.',
        'svg'   => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>',
    ],
    [
        'go'    => 'Orders',
        'bg'    => '#f6e5cf',
        'title' => 'Online Ordering',
        'text'  => 'Process customer orders quickly and easily, anytime, anywhere.',
        'svg'   => '<path d="M3 4h2.5l2.2 10.5h9.6L19.5 8H6.2"/><circle cx="9" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/>',
    ],
    [
        'go'    => 'Notifications',
        'bg'    => '#dcdcf5',
        'title' => 'Email & SMS Notifications',
        'text'  => 'Get instant updates for orders, stock changes, and important system alerts.',
        'svg'   => '<path d="M6 16V11a6 6 0 1112 0v5l1.5 2h-15z"/><path d="M10 21h4"/>',
    ],
    [
        'go'    => 'Reports',
        'bg'    => '#d4e8dd',
        'title' => 'Reports & Analytics',
        'text'  => 'Make better decisions with real-time sales, inventory, and business insights.',
        'svg'   => '<rect x="4" y="12" width="4" height="8"/><rect x="10" y="4" width="4" height="16"/><rect x="16" y="9" width="4" height="11"/>',
    ],
];

// Bell icon is used in the header
$bellSvg = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#10201a" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 16V11a6 6 0 1112 0v5l1.5 2h-15z"/><path d="M10 21h4"/></svg>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($siteName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="siaahome.css">
<style>
  /* Floating customer chat */
  .chat-widget {
    position: fixed;
    right: max(20px, env(safe-area-inset-right));
    bottom: max(20px, env(safe-area-inset-bottom));
    z-index: 1000;
    font-family: Poppins, sans-serif;
  }

  .chat-toggle {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    min-height: 50px;
    padding: 0 18px;
    border: 0;
    border-radius: 999px;
    background: #10201a;
    color: #fff;
    box-shadow: 0 10px 28px rgba(16, 32, 26, .24);
    cursor: pointer;
    font: 500 14px/1 Poppins, sans-serif;
    transition: transform .2s ease, background .2s ease;
  }

  .chat-toggle:hover,
  .chat-toggle:focus-visible {
    background: #1d382c;
    transform: translateY(-2px);
    outline: none;
  }

  .chat-toggle-icon {
    display: grid;
    place-items: center;
    width: 22px;
    height: 22px;
    border: 1.5px solid currentColor;
    border-radius: 50%;
    font-size: 13px;
  }

  .chat-panel {
    position: absolute;
    right: 0;
    bottom: 62px;
    width: min(330px, calc(100vw - 40px));
    padding: 20px;
    border: 1px solid rgba(16, 32, 26, .1);
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 16px 40px rgba(16, 32, 26, .2);
  }

  .chat-panel[hidden] { display: none; }
  .chat-panel h2 { margin: 0 0 10px; font-size: 18px; color: #10201a; }
  .chat-messages {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 210px;
    overflow-y: auto;
    margin-bottom: 12px;
  }
  .chat-message {
    max-width: 88%;
    padding: 9px 11px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.45;
    white-space: pre-line;
  }
  .chat-message.bot { align-self: flex-start; background: #eef3ef; color: #25382e; }
  .chat-message.user { align-self: flex-end; background: #10201a; color: #fff; }
  .chat-form { display: flex; gap: 7px; }
  .chat-input {
    min-width: 0;
    flex: 1;
    padding: 10px 11px;
    border: 1px solid #cbd5ce;
    border-radius: 9px;
    color: #10201a;
    font: 13px Poppins, sans-serif;
  }
  .chat-input:focus { border-color: #10201a; outline: 2px solid rgba(16, 32, 26, .14); }
  .chat-send {
    padding: 0 12px;
    border: 0;
    border-radius: 9px;
    background: #10201a;
    color: #fff;
    cursor: pointer;
    font: 500 13px Poppins, sans-serif;
  }
  .chat-send:hover, .chat-send:focus-visible { background: #1d382c; }

  .chat-close {
    position: absolute;
    top: 10px;
    right: 12px;
    border: 0;
    background: transparent;
    color: #52605a;
    cursor: pointer;
    font-size: 22px;
    line-height: 1;
  }

  @media (max-width: 480px) {
    .chat-toggle { min-height: 46px; padding: 0 15px; }
    .chat-toggle-label { display: none; }
  }
</style>
</head>
<body data-start="<?= e($startView) ?>">
<header>
  <button class="logo" onclick="go('Home')" aria-label="<?= e($siteName) ?> - Home"><img src="logo.png" alt="<?= e($siteName) ?>"></button>
  <nav id="nav"></nav>
  <div class="right">
    <button class="bell" aria-label="Notifications" onclick="go('Notifications')"><?= $bellSvg ?></button>
    <button class="avatar" aria-label="Account" onclick="toast('Account menu')"></button>
    <form class="logout-form" method="post" action="logout.php">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>">
      <button type="submit" class="logout-btn">Logout</button>
    </form>
  </div>
</header>

<main id="home" class="view show">
  <section class="hero">
    <div class="slides" aria-hidden="true">
      <?php foreach ($cards as $i => $c): ?>
      <div class="slide<?= $i === 0 ? ' active' : '' ?>" style="background-image:url('<?= e($c['img']) ?>')"></div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="features">
    <?php foreach ($features as $f): ?>
    <button class="feat" onclick="go('<?= e($f['go']) ?>')">
      <span class="ic" style="background:<?= e($f['bg']) ?>"><svg viewBox="0 0 24 24"><?= $f['svg'] ?></svg></span>
      <h3><?= e($f['title']) ?></h3>
      <p><?= e($f['text']) ?></p>
    </button>
    <?php endforeach; ?>
  </section>
</main>

<main id="catview" class="view">
  <div class="cat-wrap">
    <div class="cat-heading">
      <h2 class="cat-title">Products</h2>
      <input class="search product-search" id="productSearch" type="search" placeholder="Search products or SKUs" aria-label="Search products or SKUs" oninput="searchProducts(this.value)" onkeydown="if(event.key==='Enter')event.preventDefault()">
    </div>
    <div class="cat-tabs" role="tablist">
      <?php foreach ($catalog as $cat => $types): ?>
      <button class="cat-tab" role="tab" data-cat="<?= e($cat) ?>" onclick="showCategory('<?= e($cat) ?>')"><?= e($cat) ?></button>
      <?php endforeach; ?>
      <button type="button" class="stock-toggle" id="stockToggle" aria-pressed="false" onclick="toggleStockOnly()">Available in stock</button>
    </div>
    <p id="productSearchEmpty" class="stock-empty" hidden>No matching products found.</p>
    <?php foreach ($catalog as $cat => $types): ?>
    <section class="cat-group" data-cat="<?= e($cat) ?>" hidden>
      <div class="type-grid types-grid">
        <?php foreach ($types as $t): ?>
        <article class="type" data-search="<?= e(strtolower($t[0] . ' ' . $t[1] . ' ' . ($t[4] ?? ''))) ?>">
          <div class="type-swatch" style="background:linear-gradient(135deg,<?= e($t[2]) ?>,<?= e($t[3]) ?>)"></div>
          <h3><?= e($t[0]) ?></h3>
        </article>
        <?php endforeach; ?>
      </div>

      <?php if (!empty($stock[$cat])): ?>
      <h3 class="stock-title">Available in stock</h3>
      <div class="type-grid stock-grid">
        <?php foreach ($stock[$cat] as $it): ?>
        <?php [$label, $cls] = stockLabel((int) $it['itemQuant']); ?>
        <article class="type<?= $cls === 'out' ? ' is-out' : '' ?>" data-search="<?= e(strtolower($it['itemName'] . ' ' . ($it['itemNumber'] ?? '') . ' ' . ($it['itemDesc'] ?? ''))) ?>">
          <div class="type-swatch" style="background:linear-gradient(135deg,#d5e0d9,#eef3ef)"></div>
          <h3><?= e($it['itemName']) ?></h3>
          <span class="stock-badge <?= $cls ?>"><?= e($label) ?> · <?= (int) $it['itemQuant'] ?></span>
          <?php if ($cls !== 'out'): ?>
          <?php $variants = $it['variants'] ?? [[
              'id' => (int) $it['id'],
              'name' => (string) $it['itemName'],
              'qty' => (int) $it['itemQuant'],
          ]]; ?>
          <select class="variant-select" aria-label="Choose size for <?= e($it['itemName']) ?>">
            <?php foreach ($variants as $variant): ?>
            <option value="<?= (int) $variant['id'] ?>"><?= e($variant['name']) ?> — <?= (int) $variant['qty'] ?> in stock</option>
            <?php endforeach; ?>
          </select>
          <button type="button" class="stock-order" onclick="orderSelected(this)">Order this</button>
          <?php endif; ?>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <p class="stock-empty">Nothing in stock for this category yet.</p>
    </section>
    <?php endforeach; ?>
  </div>
</main>

<main id="orderview" class="view">
  <div class="order-wrap">
    <h2 class="cat-title">Place an Order</h2>
    <p class="order-sub">Pick the products and quantities you need. Stock is updated as soon as you place the order.</p>

    <?php if ($orderDone !== ''): ?>
    <div class="order-ok" role="status">Order received! Your order number is <strong><?= e($orderDone) ?></strong>.</div>
    <?php endif; ?>

    <?php if ($orderErrors): ?>
    <div class="order-errors" role="alert">
      <?php foreach ($orderErrors as $err): ?>
      <div><?= e($err) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="post" action="siaahome.php" class="order-form" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="place_order" value="1">

      <label for="o_name">Your name</label>
      <input type="text" id="o_name" name="orderName" required maxlength="255" placeholder="e.g. Juan Dela Cruz" value="<?= e($orderOld['orderName']) ?>">

      <label for="o_email">Email</label>
      <input type="email" id="o_email" name="email" required maxlength="255" placeholder="you@example.com" value="<?= e($orderOld['email']) ?>">

      <label>Products</label>
      <?php if (!$orderable): ?>
      <p class="order-sub" style="margin:0">No products are available to order right now.</p>
      <?php else: ?>
      <div id="itemRows" class="item-rows">
        <?php foreach ($orderItems ?: [0 => 1] as $pid => $pqty): ?>
        <div class="item-row">
          <select name="item_id[]" class="item-select" aria-label="Product"><?= productOptions($orderable, (int) $pid) ?></select>
          <input type="number" name="item_qty[]" class="item-qty" min="1" step="1" value="<?= (int) $pqty ?>" aria-label="Quantity">
          <button type="button" class="item-remove" aria-label="Remove this product">&times;</button>
        </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="item-add" id="addItemRow">+ Add another product</button>

      <template id="itemRowTpl">
        <div class="item-row">
          <select name="item_id[]" class="item-select" aria-label="Product"><?= productOptions($orderable) ?></select>
          <input type="number" name="item_qty[]" class="item-qty" min="1" step="1" value="1" aria-label="Quantity">
          <button type="button" class="item-remove" aria-label="Remove this product">&times;</button>
        </div>
      </template>
      <?php endif; ?>

      <label for="o_notes">Notes <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
      <textarea id="o_notes" name="orderNotes" rows="3" maxlength="500" placeholder="e.g. length needed, delivery address, contact number"><?= e($orderOld['orderNotes']) ?></textarea>

      <button type="submit" class="btn order-submit"<?= $orderable ? '' : ' disabled' ?>>Submit Order</button>
    </form>
  </div>
</main>

<main id="page" class="view"><div class="panel"><h2 id="pt"></h2><p id="pp"></p><button class="btn" onclick="go('Home')">Back to Home</button></div></main>

<footer><?= e($siteName) ?> — <?= e($tagline) ?></footer>
<div id="toast"></div>

<div class="chat-widget">
  <section class="chat-panel" id="chatPanel" role="dialog" aria-labelledby="chatTitle" hidden>
    <button type="button" class="chat-close" id="chatClose" aria-label="Close chat">&times;</button>
    <h2 id="chatTitle">R88 Trading Assistant</h2>
    <div class="chat-messages" id="chatMessages" aria-live="polite">
      <div class="chat-message bot">Hi, how can I help you?</div>
    </div>
    <form class="chat-form" id="chatForm">
      <input class="chat-input" id="chatInput" type="text" maxlength="300" autocomplete="off" placeholder="Type your question..." aria-label="Type your question" required>
      <button class="chat-send" type="submit">Send</button>
    </form>
  </section>
  <button type="button" class="chat-toggle" id="chatToggle" aria-expanded="false" aria-controls="chatPanel">
    <span class="chat-toggle-icon" aria-hidden="true">&#9679;</span>
    <span class="chat-toggle-label">Chat with us</span>
  </button>
</div>

<script src="siaaScript.js"></script>
<script>
const chatToggle = document.getElementById('chatToggle');
const chatPanel = document.getElementById('chatPanel');
const chatClose = document.getElementById('chatClose');
const chatForm = document.getElementById('chatForm');
const chatInput = document.getElementById('chatInput');
const chatMessages = document.getElementById('chatMessages');

function setChatOpen(open) {
  chatPanel.hidden = !open;
  chatToggle.setAttribute('aria-expanded', String(open));
  if (open) chatInput.focus();
}

chatToggle.addEventListener('click', function () {
  setChatOpen(chatPanel.hidden);
});

chatClose.addEventListener('click', function () {
  setChatOpen(false);
  chatToggle.focus();
});

function addChatMessage(text, sender) {
  var message = document.createElement('div');
  message.className = 'chat-message ' + sender;
  message.textContent = text;
  chatMessages.appendChild(message);
  chatMessages.scrollTop = chatMessages.scrollHeight;
}

function botReply(question) {
  var text = question.toLowerCase();
  if (/^(hi|hello|hey|good morning|good afternoon|good evening)\b/.test(text)) {
    return 'Hi! I can help with products, stock, orders, and general questions.';
  }
  if (text.includes('product') || text.includes('roof') || text.includes('glass') || text.includes('aluminum') || text.includes('aluminium')) {
    return 'We supply roofing, glass, and aluminum products. Open the Products section to browse the available catalogue.';
  }
  if (text.includes('stock') || text.includes('available') || text.includes('inventory')) {
    return 'You can see current available stock in the Products section. Stock quantities are updated from our inventory system.';
  }
  if (text.includes('order') || text.includes('buy') || text.includes('purchase')) {
    return 'To place an order, open the Orders section, choose your products and quantities, then submit the order form.';
  }
  if (text.includes('price') || text.includes('cost') || text.includes('quotation') || text.includes('quote')) {
    return 'For current pricing or a quotation, please send the product name, quantity, and your contact details through the order form.';
  }
  if (text.includes('contact') || text.includes('email') || text.includes('help') || text.includes('human')) {
    return 'Please use the order form with your question and contact email. Our team can follow up with you directly.';
  }
  if (text.includes('thank')) {
    return 'You’re welcome! Let me know if you need anything else.';
  }
  return 'I can help with products, stock availability, orders, and quotations. Please try asking about one of those topics.';
}

chatForm.addEventListener('submit', function (event) {
  event.preventDefault();
  var question = chatInput.value.trim();
  if (!question) return;
  addChatMessage(question, 'user');
  chatInput.value = '';
  window.setTimeout(function () { addChatMessage(botReply(question), 'bot'); }, 250);
});

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape' && !chatPanel.hidden) {
    setChatOpen(false);
    chatToggle.focus();
  }
});

function orderSelected(button) {
  var card = button.closest('.type');
  var select = card ? card.querySelector('.variant-select') : null;
  if (select && select.value && typeof orderItem === 'function') {
    orderItem(select.value);
  }
}

function searchProducts(value) {
  var query = String(value || '').trim().toLowerCase();
  var catView = document.getElementById('catview');
  var emptyMessage = document.getElementById('productSearchEmpty');
  var groups = document.querySelectorAll('#catview .cat-group');
  var matchesFound = false;

  if (query !== '') {
    document.querySelectorAll('.view').forEach(function (view) { view.classList.remove('show'); });
    if (catView) catView.classList.add('show');
  }

  groups.forEach(function (group) {
    var groupMatches = 0;
    group.querySelectorAll('.type').forEach(function (card) {
      var matches = query === '' || (card.dataset.search || '').indexOf(query) !== -1;
      card.hidden = !matches;
      if (matches) groupMatches++;
    });

    var categoryTab = catView.querySelector('.cat-tab[data-cat="' + group.dataset.cat + '"]');
    if (categoryTab) {
      var categoryMatches = query !== '' && groupMatches > 0;
      categoryTab.classList.toggle('search-match', categoryMatches);
      categoryTab.classList.toggle('active', query !== '' ? categoryMatches : group.dataset.cat === currentProductCategory);
    }

    if (query !== '') {
      group.hidden = groupMatches === 0;
      if (groupMatches > 0) matchesFound = true;
    } else {
      group.hidden = false;
    }
  });

  if (emptyMessage) emptyMessage.hidden = query === '' || matchesFound;
}
</script>
</body>
</html>
