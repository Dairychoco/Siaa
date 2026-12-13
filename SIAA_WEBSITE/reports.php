<?php
$pageTitle = "Reports & Analytics";
$activePage = "reports";
require_once "header.php";
require_once "db.php"; // provides $pdo (PDO instance, or null if the connection failed)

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
    $changeColor = $change >= 0 ? '#2ecc71' : '#e74c3c';
} else {
    $changeText  = 'No orders last month';
    $changeColor = 'var(--text-muted)';
}

$cardStyle  = 'background: var(--card-bg); border: 1px solid var(--card-border); padding: 1.5rem; border-radius: 12px;';
$labelStyle = 'color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 0.5rem;';
$noteStyle  = 'font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem;';
?>

<main class="page-container">
    <div class="page-header">
        <h1 class="page-title">Reports &amp; Analytics</h1>
        <span style="color: var(--text-muted); font-size: 0.9rem;"><?php echo h($monthLabel); ?></span>
    </div>

    <?php if ($dbError): ?>
        <div class="data-table-container">
            <p style="padding: 1.5rem; text-align: center;">Unable to load reports. Please check the database connection.</p>
        </div>
    <?php else: ?>

    <!-- Analytics Cards Grid -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2.5rem;">
        <div style="<?php echo $cardStyle; ?>">
            <div style="<?php echo $labelStyle; ?>">Orders This Month</div>
            <div style="font-size: 1.8rem; font-weight: 700; color: var(--accent-green);"><?php echo $ordersThis; ?></div>
            <div style="font-size: 0.75rem; color: <?php echo $changeColor; ?>; margin-top: 0.5rem;"><?php echo h($changeText); ?></div>
        </div>

        <div style="<?php echo $cardStyle; ?>">
            <div style="<?php echo $labelStyle; ?>">Units Sold</div>
            <div style="font-size: 1.8rem; font-weight: 700;"><?php echo number_format($unitsThis); ?></div>
            <div style="<?php echo $noteStyle; ?>">Across all products this month</div>
        </div>

        <div style="<?php echo $cardStyle; ?>">
            <div style="<?php echo $labelStyle; ?>">Top Category</div>
            <div style="font-size: 1.1rem; font-weight: 700; margin-top: 0.2rem;">
                <?php echo $topCatName ? h($topCatName) . " ({$topCatShare}%)" : 'No sales yet'; ?>
            </div>
            <div style="<?php echo $noteStyle; ?>">Most units sold this month</div>
        </div>

        <div style="<?php echo $cardStyle; ?>">
            <div style="<?php echo $labelStyle; ?>">Stock Alerts</div>
            <div style="font-size: 1.8rem; font-weight: 700; color: <?php echo ($lowCount + $outCount) > 0 ? '#e67e22' : '#3498db'; ?>;"><?php echo $lowCount + $outCount; ?></div>
            <div style="<?php echo $noteStyle; ?>"><?php echo $outCount; ?> out of stock, <?php echo $lowCount; ?> low</div>
        </div>
    </div>

    <!-- Category table -->
    <div class="data-table-container" style="margin-bottom: 2rem;">
        <h3 style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--card-border); font-size: 1.1rem;">Performance by Material Line &mdash; <?php echo h($monthLabel); ?></h3>
        <table class="data-table">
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
                <tr><td colspan="6" style="text-align:center;">No data yet.</td></tr>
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
                            <span class="status-badge badge-danger"><?php echo $c['out']; ?> out of stock</span>
                        <?php elseif ($c['low'] > 0): ?>
                            <span class="status-badge badge-warning"><?php echo $c['low']; ?> low stock</span>
                        <?php else: ?>
                            <span class="status-badge badge-success">Healthy</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Best sellers -->
    <div class="data-table-container">
        <h3 style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--card-border); font-size: 1.1rem;">Best-Selling Products This Month</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>Units Sold</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bestSellers)): ?>
                <tr><td colspan="3" style="text-align:center;">No products sold this month yet.</td></tr>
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

    <?php endif; ?>
</main>

<?php require_once "footer.php"; ?>