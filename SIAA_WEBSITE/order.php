<?php
date_default_timezone_set('Asia/Manila');
$pageTitle  = "Customer Orders";
$activePage = "orders";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "db.php";

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function ordEsc($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/**
 * Parse raw orderDetails text into structured item lines, total units, and optional customer note.
 */
function parseOrderDetails(string $raw): array {
    $raw = str_replace(["\r\n", "\r"], "\n", trim($raw));
    $notes = '';
    if (preg_match('/\n*Notes:\s*(.*)$/is', $raw, $m)) {
        $notes = trim($m[1]);
        $raw   = trim(substr($raw, 0, -strlen($m[0])));
    }

    $items = [];
    $units = 0;
    foreach (preg_split('/\n+/', $raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (preg_match('/^(\d+)\s*x\s*(.+?)(?:\s*\(SKU\s+([^)]+)\))?$/i', $line, $lm)) {
            $qty = (int)$lm[1];
            $units += $qty;
            $items[] = [
                'qty'  => $qty,
                'name' => trim($lm[2]),
                'sku'  => isset($lm[3]) ? trim($lm[3]) : '',
            ];
        } else {
            $items[] = [
                'qty'  => 0,
                'name' => $line,
                'sku'  => '',
            ];
        }
    }

    return ['items' => $items, 'units' => $units, 'notes' => $notes];
}

// ------------------------------------------------------------
// Actions (Update order tracking status / Delete order record)
// ------------------------------------------------------------
$allowedStatuses = ['Order Received', 'Processing', 'Ready for Delivery', 'Completed'];

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $flash = ['type' => 'err', 'msg' => 'Invalid request. Please try again.'];
    if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $updId  = (int)($_POST['id'] ?? 0);
        $status = trim((string)($_POST['orderStatus'] ?? 'Order Received'));
        if ($updId > 0 && in_array($status, $allowedStatuses, true)) {
            try {
                $pdo->prepare("UPDATE tbl_orderinfo SET orderStatus = ?, statusUpdatedAt = NOW() WHERE id = ?")->execute([$status, $updId]);
                $flash = ['type' => 'ok', 'msg' => "Order status updated to '{$status}'."];
            } catch (PDOException $e) {
                $flash = ['type' => 'err', 'msg' => 'Unable to update order status right now.'];
            }
        }
    }
    $_SESSION['order_flash'] = $flash;
    header("Location: order.php");
    exit;
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_order') {
    $flash = ['type' => 'err', 'msg' => 'Invalid request. Please try again.'];
    if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM tbl_orderinfo WHERE id = ?");
                $stmt->execute([$delId]);
                $flash = $stmt->rowCount() > 0
                    ? ['type' => 'ok', 'msg' => 'Order record deleted.']
                    : ['type' => 'err', 'msg' => 'Order not found.'];
            } catch (PDOException $e) {
                $flash = ['type' => 'err', 'msg' => 'Unable to delete order right now.'];
            }
        }
    }
    $_SESSION['order_flash'] = $flash;
    header("Location: order.php");
    exit;
}

$flash = $_SESSION['order_flash'] ?? null;
unset($_SESSION['order_flash']);

// ------------------------------------------------------------
// Load orders & summary metrics
// ------------------------------------------------------------
$orders = [];
$dbError = false;
$totalUnits = 0;
$totalRevenue = 0.0;
$thisMonthCount = 0;
$uniqueEmails = [];
$monthPrefix = date('Y-m');

if ($pdo) {
    try {
        $rows = $pdo->query(
            "SELECT id, orderID, orderName, email, orderDetails, `date`, orderStatus, paymentMethod, orderTotal
             FROM tbl_orderinfo
             ORDER BY id DESC"
        )->fetchAll();

        foreach ($rows as $row) {
            $parsed = parseOrderDetails((string)($row['orderDetails'] ?? ''));
            $row['parsed'] = $parsed;
            $totalUnits += $parsed['units'];
            $totalRevenue += (float)($row['orderTotal'] ?? 0);

            $dateStr = (string)($row['date'] ?? '');
            if (strpos($dateStr, $monthPrefix) === 0) {
                $thisMonthCount++;
            }
            $em = strtolower(trim((string)($row['email'] ?? '')));
            if ($em !== '') {
                $uniqueEmails[$em] = true;
            }
            $orders[] = $row;
        }
    } catch (PDOException $e) {
        $dbError = true;
    }
} else {
    $dbError = true;
}

$totalOrders = count($orders);
$cssFile = __DIR__ . '/homedbStyle.css';
$cssVer  = is_file($cssFile) ? filemtime($cssFile) : time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#171b1e">
    <title><?= ordEsc($pageTitle) ?> · R88 Trading</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="homedbStyle.css?v=<?= (int)$cssVer ?>">
</head>
<body class="adm-body">

<?php require_once "adm_nav.php"; ?>

<main class="adm">
    <div class="adm-top">
        <div>
            <span class="adm-kicker"><span class="adm-kicker-line"></span> R88 TRADING / ORDER MANAGEMENT</span>
            <h1>Customer Orders</h1>
            <p>Review incoming material orders, inspect item quantities, and manage order records.</p>
        </div>
        <div class="adm-top-actions">
            <a href="inventory.php" class="adm-btn alt">Manage Inventory</a>
            <a href="reports.php" class="adm-btn">View Reports</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="adm-flash <?= ordEsc($flash['type']) ?>" role="alert"><?= ordEsc($flash['msg']) ?></div>
    <?php endif; ?>

    <?php if ($dbError): ?>
        <div class="adm-flash err" role="alert">Unable to load orders from the database right now.</div>
    <?php endif; ?>

    <!-- KPI Summary -->
    <section class="adm-stats" aria-label="Order summary">
        <div class="adm-stat">
            <span>Total Orders</span>
            <b><?= $totalOrders ?></b>
            <small>All recorded customer orders</small>
        </div>
        <div class="adm-stat stat-gold">
            <span>Total Order Value</span>
            <b>&#8369;<?= number_format($totalRevenue, 2) ?></b>
            <small>Combined revenue across orders</small>
        </div>
        <div class="adm-stat">
            <span>Total Units Ordered</span>
            <b><?= number_format($totalUnits) ?></b>
            <small>Across all order line items</small>
        </div>
        <div class="adm-stat">
            <span>Orders This Month</span>
            <b><?= $thisMonthCount ?></b>
            <small><?= ordEsc(date('F Y')) ?> &middot; <?= count($uniqueEmails) ?> customers</small>
        </div>
    </section>

    <!-- Orders Table -->
    <section class="adm-card">
        <div class="adm-card-h">
            <h2>Order Records <span class="adm-count" id="orderCount"></span></h2>
            <div class="adm-tools">
                <input type="search" id="orderSearch" placeholder="Search order ID, customer, item, or SKU..." aria-label="Search orders">
                <select id="dateFilter" aria-label="Filter by timeframe">
                    <option value="all">All dates</option>
                    <option value="month">This month</option>
                    <option value="30d">Last 30 days</option>
                </select>
            </div>
        </div>

        <div class="adm-table-wrap">
            <?php if (!$orders): ?>
                <div class="adm-empty">No customer orders have been placed yet.</div>
            <?php else: ?>
                <table id="ordersTable">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Ordered Items</th>
                            <th>Total &amp; Payment</th>
                            <th>Status</th>
                            <th>Units</th>
                            <th>Placed</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $ord):
                        $parsed   = $ord['parsed'];
                        $rawDate  = (string)($ord['date'] ?? '');
                        $ts       = $rawDate !== '' ? strtotime($rawDate) : false;
                        $fmtDate  = $ts ? date('M j, Y', $ts) : $rawDate;
                        $isoDate  = $ts ? date('Y-m-d', $ts) : '';
                        $searchText = strtolower(
                            ($ord['orderID'] ?? '') . ' ' .
                            ($ord['orderName'] ?? '') . ' ' .
                            ($ord['email'] ?? '') . ' ' .
                            ($ord['orderDetails'] ?? '')
                        );
                    ?>
                        <tr data-search="<?= ordEsc($searchText) ?>" data-date="<?= ordEsc($isoDate) ?>">
                            <td class="adm-nowrap">
                                <span class="adm-badge admin"><?= ordEsc($ord['orderID']) ?></span>
                            </td>
                            <td>
                                <strong><?= ordEsc($ord['orderName']) ?></strong>
                                <span class="adm-sub"><?= ordEsc($ord['email']) ?></span>
                            </td>
                            <td class="adm-details">
                                <?php if (!$parsed['items']): ?>
                                    <span class="adm-sub">No line items recorded</span>
                                <?php else: ?>
                                    <ul class="adm-order-items">
                                        <?php foreach ($parsed['items'] as $it): ?>
                                            <li>
                                                <?php if ($it['qty'] > 0): ?>
                                                    <span class="adm-qty-pill"><?= (int)$it['qty'] ?>&times;</span>
                                                <?php endif; ?>
                                                <span><?= ordEsc($it['name']) ?></span>
                                                <?php if ($it['sku'] !== ''): ?>
                                                    <span class="adm-sku-tag"><?= ordEsc($it['sku']) ?></span>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <?php if ($parsed['notes'] !== ''): ?>
                                    <div class="adm-order-note"><strong>Note:</strong> <?= ordEsc($parsed['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="adm-nowrap">
                                <?php
                                    $oAmt = (float)($ord['orderTotal'] ?? 0);
                                    $oPay = trim((string)($ord['paymentMethod'] ?? 'Cash on Delivery')) ?: 'Cash on Delivery';
                                ?>
                                <strong><?= $oAmt > 0 ? '&#8369;' . number_format($oAmt, 2) : 'Quote' ?></strong>
                                <span class="adm-sub"><?= ordEsc($oPay) ?></span>
                            </td>
                            <td class="adm-nowrap">
                                <?php $curStatus = trim((string)($ord['orderStatus'] ?? 'Order Received')) ?: 'Order Received'; ?>
                                <form method="post" action="order.php" style="margin:0;">
                                    <input type="hidden" name="csrf" value="<?= ordEsc($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="id" value="<?= (int)$ord['id'] ?>">
                                    <select name="orderStatus" onchange="this.form.submit()" aria-label="Order status for <?= ordEsc($ord['orderID']) ?>" style="padding:6px 9px;font-size:12px;">
                                        <?php foreach ($allowedStatuses as $stOpt): ?>
                                            <option value="<?= ordEsc($stOpt) ?>"<?= $curStatus === $stOpt ? ' selected' : '' ?>><?= ordEsc($stOpt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td class="adm-nowrap">
                                <strong><?= (int)$parsed['units'] ?></strong>
                            </td>
                            <td class="adm-nowrap" title="<?= ordEsc($fmtDate) ?>">
                                <strong data-live-ts="<?= $ts ? (int)$ts : 0 ?>"><?= ordEsc($fmtDate) ?></strong>
                                <span class="adm-sub"><?= ordEsc($fmtDate) ?></span>
                            </td>
                            <td class="adm-nowrap">
                                <div class="adm-actions">
                                    <form method="post" action="order.php" onsubmit="return confirm('Delete order <?= ordEsc($ord['orderID']) ?>?');">
                                        <input type="hidden" name="csrf" value="<?= ordEsc($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="delete_order">
                                        <input type="hidden" name="id" value="<?= (int)$ord['id'] ?>">
                                        <button type="submit" class="adm-btn red sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="adm-empty" id="noOrderRows" style="display:none">No orders match your search or filter.</div>
            <?php endif; ?>
        </div>
    </section>
</main>

<script>
(function () {
    var search = document.getElementById('orderSearch');
    var dateFilter = document.getElementById('dateFilter');
    var rows = document.querySelectorAll('#ordersTable tbody tr');
    var countEl = document.getElementById('orderCount');
    var emptyEl = document.getElementById('noOrderRows');
    if (!search || !rows.length) return;

    var now = new Date();
    var monthPrefix = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
    var cutoff30 = new Date(now.getTime() - 30 * 86400000);

    function applyFilter() {
        var term = search.value.trim().toLowerCase();
        var mode = dateFilter.value;
        var shown = 0;

        rows.forEach(function (row) {
            var textOk = !term || (row.dataset.search || '').indexOf(term) !== -1;
            var d = row.dataset.date || '';
            var dateOk = true;
            if (mode === 'month') {
                dateOk = d.indexOf(monthPrefix) === 0;
            } else if (mode === '30d') {
                dateOk = d !== '' && new Date(d + 'T00:00:00') >= cutoff30;
            }

            var ok = textOk && dateOk;
            row.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });

        if (countEl) countEl.textContent = '(' + shown + ' of ' + rows.length + ')';
        if (emptyEl) emptyEl.style.display = shown ? 'none' : 'block';
    }

    search.addEventListener('input', applyFilter);
    dateFilter.addEventListener('change', applyFilter);
    applyFilter();
})();
</script>

<?php require_once "footer.php"; ?>
