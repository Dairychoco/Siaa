<?php
$pageTitle = "Reports & Analytics";
$activePage = "reports";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "auth.php";
requireAdminGuard($pdo);

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// Same naming as the customer page: Roof/Roofing, Aluminium/Aluminum, etc.
function categoryName(?string $c): string {
    $c = trim((string) $c);
    $map = ['roof' => 'Roofing', 'roofing' => 'Roofing', 'glass' => 'Glass',
            'aluminum' => 'Aluminum', 'aluminium' => 'Aluminum'];
    return $map[strtolower($c)] ?? ($c !== '' ? $c : 'Other');
}

// ----------------------------------------------------------
// Load data
// ----------------------------------------------------------
$thisStart = date('Y-m-01');
$lastStart = date('Y-m-01', strtotime('first day of last month'));
$monthLabel = date('F Y');

$dbError = false;
$inventory = [];
$orders = [];

if ($pdo) {
    try {
        $inventory = $pdo->query(
            "SELECT id, itemNumber, itemName, itemCateg, itemQuant FROM tbl_inventoryinfo"
        )->fetchAll();

        $stmt = $pdo->prepare("SELECT id, orderDetails, `date` FROM tbl_orderinfo WHERE `date` >= ?");
        $stmt->execute([$lastStart]);
        $orders = $stmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = true;
    }
} else {
    $dbError = true;
}

// SKU -> product, name -> product (to find the category of each ordered line)
$bySku = [];
$byName = [];
foreach ($inventory as $it) {
    $bySku[(string) $it['itemNumber']]   = $it;
    $byName[strtolower((string) $it['itemName'])] = $it;
}

// Category table starts with every category in inventory (so 0-sales categories still show)
$cats = [];
foreach ($inventory as $it) {
    $c = categoryName($it['itemCateg'] ?? '');
    if (!isset($cats[$c])) {
        $cats[$c] = ['units' => 0, 'orders' => [], 'stock' => 0, 'items' => 0, 'low' => 0, 'out' => 0];
    }
    $qty = (int) $it['itemQuant'];
    $cats[$c]['stock'] += $qty;
    $cats[$c]['items']++;
    if ($qty <= 0)       $cats[$c]['out']++;
    elseif ($qty <= 20)  $cats[$c]['low']++;
}

// ----------------------------------------------------------
// Read the orders. Each order line looks like: "20 x Item name (SKU 01)"
// ----------------------------------------------------------
$ordersThis = 0;
$ordersLast = 0;
$unitsThis  = 0;
$products   = []; // product name => units sold this month

foreach ($orders as $o) {
    $isThis = ((string) $o['date']) >= $thisStart;
    if (!$isThis) { $ordersLast++; continue; }
    $ordersThis++;

    foreach (preg_split('/\R/', (string) $o['orderDetails']) as $line) {
        if (!preg_match('/^\s*(\d+)\s*x\s*(.+?)\s*\(SKU\s*(.*)\)\s*$/u', $line, $m)) continue; // notes / old free-text orders
        $qty  = (int) $m[1];
        $name = trim($m[2]);
        $sku  = trim($m[3]);

        $item = $bySku[$sku] ?? $byName[strtolower($name)] ?? null;
        $cat  = $item ? categoryName($item['itemCateg'] ?? '') : 'Other';
        if (!isset($cats[$cat])) {
            $cats[$cat] = ['units' => 0, 'orders' => [], 'stock' => 0, 'items' => 0, 'low' => 0, 'out' => 0];
        }
        $cats[$cat]['units'] += $qty;
        $cats[$cat]['orders'][(int) $o['id']] = true;
        $unitsThis += $qty;
        $products[$name] = ($products[$name] ?? 0) + $qty;
    }
}

// Top category / best sellers
uasort($cats, fn($a, $b) => $b['units'] <=> $a['units']);
arsort($products);
$bestSellers = array_slice($products, 0, 5, true);

$topCatName  = $unitsThis > 0 ? array_key_first($cats) : null;
$topCatShare = $topCatName ? round($cats[$topCatName]['units'] / $unitsThis * 100) : 0;

// Stock health
$lowCount = 0;
$outCount = 0;
foreach ($inventory as $it) {
    $q = (int) $it['itemQuant'];
    if ($q <= 0) $outCount++;
    elseif ($q <= 20) $lowCount++;
}

// Orders vs last month
if ($ordersLast > 0) {
    $change = round(($ordersThis - $ordersLast) / $ordersLast * 100);
    $changeText  = ($change >= 0 ? '↑ ' : '↓ ') . abs($change) . '% vs last month';
    $changeColor = $change >= 0 ? '#4ade80' : '#f87171';
} else {
    $changeText  = 'No orders last month';
    $changeColor = '#9db5ab';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - R88 TRADING</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="homedbStyle.css?v=<?php echo (int) @filemtime(__DIR__ . '/homedbStyle.css'); ?>">
</head>
<body class="adm-body">

<?php require_once "adm_nav.php"; ?>

<main class="adm">

    <div class="adm-top">
        <div>
            <h1>Reports &amp; Analytics</h1>
            <p><?php echo h($monthLabel); ?></p>
        </div>
    </div>

    <?php if ($dbError): ?>
    <section class="adm-card">
        <div class="adm-empty">Unable to load reports. Please check the database connection.</div>
    </section>
    <?php else: ?>

    <!-- Summary cards -->
    <section class="adm-stats">
        <div class="adm-stat">
            <span>Orders this month</span>
            <b class="green"><?php echo $ordersThis; ?></b>
            <small style="color: <?php echo $changeColor; ?>;"><?php echo h($changeText); ?></small>
        </div>
        <div class="adm-stat">
            <span>Units sold</span>
            <b><?php echo number_format($unitsThis); ?></b>
            <small>Across all products this month</small>
        </div>
        <div class="adm-stat">
            <span>Top category</span>
            <b class="sm"><?php echo $topCatName ? h($topCatName) . " ({$topCatShare}%)" : 'No sales yet'; ?></b>
            <small>Most units sold this month</small>
        </div>
        <div class="adm-stat">
            <span>Stock alerts</span>
            <b style="color: <?php echo ($lowCount + $outCount) > 0 ? '#fbbf24' : '#4ade80'; ?>;"><?php echo $lowCount + $outCount; ?></b>
            <small><?php echo $outCount; ?> out of stock, <?php echo $lowCount; ?> low</small>
        </div>
    </section>

    <!-- Category table -->
    <section class="adm-card">
        <div class="adm-card-h"><h2>Performance by material line &mdash; <?php echo h($monthLabel); ?></h2></div>
        <div class="adm-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Material Line</th>
                        <th>Units Sold</th>
                        <th>Share of Sales</th>
                        <th>Orders</th>
                        <th>Stock Left</th>
                        <th>Stock Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cats)): ?>
                    <tr><td colspan="6" class="adm-empty">No data yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($cats as $name => $c): ?>
                    <tr>
                        <td><strong><?php echo h($name); ?></strong></td>
                        <td><?php echo number_format($c['units']); ?> units</td>
                        <td><?php echo $unitsThis > 0 ? round($c['units'] / $unitsThis * 100) . '%' : '—'; ?></td>
                        <td><?php echo count($c['orders']); ?></td>
                        <td><?php echo number_format($c['stock']); ?> units</td>
                        <td>
                            <?php if ($c['out'] > 0): ?>
                                <span class="adm-badge danger"><?php echo $c['out']; ?> out of stock</span>
                            <?php elseif ($c['low'] > 0): ?>
                                <span class="adm-badge warning"><?php echo $c['low']; ?> low stock</span>
                            <?php else: ?>
                                <span class="adm-badge success">Healthy</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Best sellers -->
    <section class="adm-card">
        <div class="adm-card-h"><h2>Best-selling products this month</h2></div>
        <div class="adm-table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Product</th><th>Units Sold</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($bestSellers)): ?>
                    <tr><td colspan="3" class="adm-empty">No products sold this month yet.</td></tr>
                    <?php endif; ?>
                    <?php $rank = 1; foreach ($bestSellers as $pname => $punits): ?>
                    <tr>
                        <td><?php echo $rank++; ?></td>
                        <td><strong><?php echo h((string) $pname); ?></strong></td>
                        <td><?php echo number_format($punits); ?> units</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php endif; ?>

</main>

<?php require_once "footer.php"; ?>