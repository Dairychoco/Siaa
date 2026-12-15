<?php
date_default_timezone_set('Asia/Manila');
$pageTitle  = "Customer Orders";
$activePage = "orders";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "auth.php";
requireAdminGuard($pdo);
require_once __DIR__ . "/r88_notify_service.php";

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function ordEsc($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function normalizeOrderStatus(string $raw): string {
    $s = trim($raw);
    if ($s === 'Ready for Delivery' || $s === 'To Receive') return 'To Receive';
    if ($s === 'Processing') return 'Processing';
    if ($s === 'Completed') return 'Completed';
    return 'Order Received';
}

/**
 * Parse raw orderDetails text into structured item lines, total units, and SEPARATED customer metadata
 * (Contact, Delivery Address, Payment, Remarks) so every detail is easy to identify.
 */
function parseOrderDetails(string $raw): array {
    $raw = str_replace(["\r\n", "\r"], "\n", trim($raw));
    $notesRaw = '';
    if (preg_match('/\n*Notes:\s*(.*)$/is', $raw, $m)) {
        $notesRaw = trim($m[1]);
        $raw      = trim(substr($raw, 0, -strlen($m[0])));
    }

    $items = [];
    $units = 0;
    foreach (preg_split('/\n+/', $raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (preg_match('/^(\d+)\s*x\s*(.+?)(?:\s*\(SKU\s+([^)]+)\))?(?:\s*@\s*PHP\s*([0-9,]+\.\d{2}))?$/i', $line, $lm)) {
            $qty = (int)$lm[1];
            $units += $qty;
            $items[] = [
                'qty'   => $qty,
                'name'  => trim($lm[2]),
                'sku'   => isset($lm[3]) ? trim($lm[3]) : '',
                'price' => isset($lm[4]) ? trim($lm[4]) : '',
            ];
        } else {
            $items[] = [
                'qty'   => 0,
                'name'  => $line,
                'sku'   => '',
                'price' => '',
            ];
        }
    }

    // Separate structured pipe-delimited notes
    $meta = [
        'contact' => '',
        'address' => '',
        'remarks' => '',
        'other'   => [],
    ];
    if ($notesRaw !== '') {
        $parts = array_map('trim', explode('|', $notesRaw));
        foreach ($parts as $p) {
            if ($p === '') continue;
            if (stripos($p, 'Estimated Total:') === 0 || stripos($p, 'Payment:') === 0) {
                continue; // Displayed cleanly in the dedicated Total & Payment column
            } elseif (stripos($p, 'Contact:') === 0) {
                $meta['contact'] = trim(substr($p, 8));
            } elseif (stripos($p, 'Address:') === 0) {
                $meta['address'] = trim(substr($p, 8));
            } elseif (stripos($p, 'Remarks:') === 0) {
                $meta['remarks'] = trim(substr($p, 8));
            } else {
                $meta['other'][] = $p;
            }
        }
    }

    return [
        'items'   => $items,
        'units'   => $units,
        'contact' => $meta['contact'],
        'address' => $meta['address'],
        'remarks' => trim($meta['remarks'] . ($meta['other'] ? ' ' . implode(' · ', $meta['other']) : '')),
    ];
}

// ------------------------------------------------------------
// Actions (Update order tracking status / Delete order record)
// ------------------------------------------------------------
$allowedStatuses = [
    'Order Received' => 'To Confirm',
    'Processing'     => 'Processing',
    'To Receive'     => 'To Receive',
    'Completed'      => 'Completed',
];

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $ok = false;
    $msg = 'Your session changed (e.g. you signed into another account in another tab). Please refresh this page as Admin and try again.';
    $status = normalizeOrderStatus((string)($_POST['orderStatus'] ?? 'Order Received'));
    if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $updId = (int)($_POST['id'] ?? 0);
        if ($updId > 0 && array_key_exists($status, $allowedStatuses)) {
            try {
                $pdo->prepare("UPDATE tbl_orderinfo SET orderStatus = ?, statusUpdatedAt = NOW() WHERE id = ?")
                    ->execute([$status, $updId]);
                $notifRes = r88NotifyOrderEvent($pdo, $updId, 'status_updated');
                $via = strtoupper((string)($notifRes['channel'] ?? 'email'));
                $ok  = true;
                $msg = "Order status saved as '{$allowedStatuses[$status]}' — automated {$via} notification sent.";
            } catch (PDOException $e) {
                $msg = 'Unable to update order status right now.';
            }
        } else {
            $msg = 'Invalid order ID or status.';
        }
    }
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode(['ok' => $ok, 'msg' => $msg, 'status' => $status, 'label' => $allowedStatuses[$status] ?? $status]);
        exit;
    }
    $_SESSION['order_flash'] = ['type' => $ok ? 'ok' : 'err', 'msg' => $msg];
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
$statusCounts = [
    'Order Received' => 0,
    'Processing'     => 0,
    'To Receive'     => 0,
    'Completed'      => 0,
];

if ($pdo) {
    try {
        $rows = $pdo->query(
            "SELECT o.id, o.orderID, o.orderName, o.email, o.orderDetails, o.`date`, o.orderStatus, o.paymentMethod, o.paymentStatus, o.orderTotal,
                    r.rating AS userRating, r.review AS userReview
             FROM tbl_orderinfo o
             LEFT JOIN tbl_order_ratings r ON r.order_id = o.id
             ORDER BY o.id DESC"
        )->fetchAll();

        foreach ($rows as $row) {
            $parsed = parseOrderDetails((string)($row['orderDetails'] ?? ''));
            $row['parsed'] = $parsed;
            $row['normStatus'] = normalizeOrderStatus((string)($row['orderStatus'] ?? 'Order Received'));
            $statusCounts[$row['normStatus']]++;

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
<link rel="icon" type="image/svg+xml" href="favicon.svg">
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
            <p>Update order status to automatically notify customers and sync their live order tracker.</p>
        </div>
        <div class="adm-top-actions">
            <a href="inventory.php" class="adm-btn alt">Manage Inventory</a>
            <a href="reports.php" class="adm-btn">View Reports</a>
        </div>
    </div>

    <div class="adm-flash ok" id="liveOrderToast" role="status" style="display:none;"></div>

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
            <div>
                <h2>Order Records <span class="adm-count" id="orderCount"></span></h2>
                <p class="adm-card-sub">Items, delivery details, payment, and live fulfillment status are separated below.</p>
            </div>
            <div class="adm-tools">
                <input type="search" id="orderSearch" placeholder="Search order ID, customer, item, SKU, or address..." aria-label="Search orders">
                <select id="dateFilter" aria-label="Filter by timeframe">
                    <option value="all">All dates</option>
                    <option value="month">This month</option>
                    <option value="30d">Last 30 days</option>
                </select>
            </div>
        </div>

        <div class="adm-filter-bar" id="orderStatusTabs" role="tablist" aria-label="Filter orders by status">
            <button type="button" class="adm-pill active" data-status-filter="all" role="tab" aria-selected="true">
                All <span data-tab-cnt="all"><?= $totalOrders ?></span>
            </button>
            <?php foreach ($allowedStatuses as $stVal => $stLbl): ?>
                <button type="button" class="adm-pill" data-status-filter="<?= ordEsc($stVal) ?>" role="tab" aria-selected="false">
                    <?= ordEsc($stLbl) ?> <span data-tab-cnt="<?= ordEsc($stVal) ?>"><?= (int)$statusCounts[$stVal] ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="adm-table-wrap">
            <?php if (!$orders): ?>
                <div class="adm-empty">No customer orders have been placed yet.</div>
            <?php else: ?>
                <table id="ordersTable">
                    <thead>
                        <tr>
                            <th>Order &amp; Placed</th>
                            <th>Customer &amp; Delivery</th>
                            <th>Ordered Items</th>
                            <th>Total &amp; Payment</th>
                            <th>Fulfillment Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $ord):
                        $parsed     = $ord['parsed'];
                        $curStatus  = $ord['normStatus'];
                        $rawDate    = (string)($ord['date'] ?? '');
                        $ts         = $rawDate !== '' ? strtotime($rawDate) : false;
                        $fmtDate    = $ts ? date('M j, Y · g:i A', $ts) : $rawDate;
                        $isoDate    = $ts ? date('Y-m-d', $ts) : '';
                        $oAmt       = (float)($ord['orderTotal'] ?? 0);
                        $oPay       = trim((string)($ord['paymentMethod'] ?? 'Cash on Delivery')) ?: 'Cash on Delivery';
                        $searchText = strtolower(
                            ($ord['orderID'] ?? '') . ' ' .
                            ($ord['orderName'] ?? '') . ' ' .
                            ($ord['email'] ?? '') . ' ' .
                            ($ord['orderDetails'] ?? '') . ' ' .
                            $oPay . ' ' . $curStatus
                        );
                    ?>
                        <tr data-search="<?= ordEsc($searchText) ?>" data-date="<?= ordEsc($isoDate) ?>" data-status="<?= ordEsc($curStatus) ?>">
                            <td class="adm-nowrap">
                                <span class="adm-badge admin"><?= ordEsc($ord['orderID']) ?></span>
                                <div class="adm-order-meta-time" title="<?= ordEsc($fmtDate) ?>">
                                    <strong data-live-ts="<?= $ts ? (int)$ts : 0 ?>"><?= ordEsc($fmtDate) ?></strong>
                                    <span class="adm-sub"><?= ordEsc($fmtDate) ?></span>
                                </div>
                            </td>
                            <td class="adm-customer-cell">
                                <strong><?= ordEsc($ord['orderName']) ?></strong>
                                <span class="adm-sub"><?= ordEsc($ord['email']) ?></span>
                                <?php if ($parsed['contact'] !== ''): ?>
                                    <div class="adm-meta-line"><span>Phone:</span> <?= ordEsc($parsed['contact']) ?></div>
                                <?php endif; ?>
                                <?php if ($parsed['address'] !== ''): ?>
                                    <div class="adm-meta-line"><span>Address:</span> <?= ordEsc($parsed['address']) ?></div>
                                <?php endif; ?>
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
                                <div class="adm-units-sub"><?= (int)$parsed['units'] ?> total unit<?= (int)$parsed['units'] === 1 ? '' : 's' ?></div>
                                <?php if ($parsed['remarks'] !== ''): ?>
                                    <div class="adm-order-note"><strong>Remarks:</strong> <?= ordEsc($parsed['remarks']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="adm-nowrap">
                                <?php
                                    $oPaySt = trim((string)($ord['paymentStatus'] ?? ''));
                                    $isPaid = stripos($oPaySt, 'Paid') === 0;
                                ?>
                                <strong class="adm-price-val"><?= $oAmt > 0 ? '&#8369;' . number_format($oAmt, 2) : 'Quote' ?></strong>
                                <span class="adm-pay-tag"><?= ordEsc($oPay) ?></span>
                                <?php if ($oPaySt !== ''): ?>
                                    <span class="adm-sub" style="color:<?= $isPaid ? '#1f6e43' : '#8a621c' ?>;font-weight:700;"><?= ordEsc($oPaySt) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="adm-nowrap">
                                <form method="post" action="order.php" class="adm-status-form" style="margin:0;">
                                    <input type="hidden" name="csrf" value="<?= ordEsc($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="id" value="<?= (int)$ord['id'] ?>">
                                    <select name="orderStatus" class="adm-status-select" data-order-id="<?= ordEsc($ord['orderID']) ?>" aria-label="Order status for <?= ordEsc($ord['orderID']) ?>">
                                        <?php foreach ($allowedStatuses as $stVal => $stLbl): ?>
                                            <option value="<?= ordEsc($stVal) ?>"<?= $curStatus === $stVal ? ' selected' : '' ?>><?= ordEsc($stLbl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="adm-status-saved" hidden>Synced</span>
                                </form>
                                <?php
                                    $oRating = (int)($ord['userRating'] ?? 0);
                                    $oReview = trim((string)($ord['userReview'] ?? ''));
                                ?>
                                <div class="adm-rating-cell">
                                    <?php if ($oRating > 0): ?>
                                        <span class="adm-stars" title="<?= ordEsc($oReview ?: $oRating . '/5 stars') ?>">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <span class="<?= $s <= $oRating ? 'adm-star-on' : 'adm-star-off' ?>">&#9733;</span>
                                            <?php endfor; ?>
                                        </span>
                                        <span class="adm-rating-num"><?= $oRating ?>/5</span>
                                        <?php if ($oReview !== ''): ?>
                                            <span class="adm-rating-note">&ldquo;<?= ordEsc(mb_strimwidth($oReview, 0, 56, '…')) ?>&rdquo;</span>
                                        <?php endif; ?>
                                    <?php elseif ($curStatus === 'Completed'): ?>
                                        <span class="adm-sub">Awaiting customer rating</span>
                                    <?php endif; ?>
                                </div>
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
    var statusTabs = document.querySelectorAll('#orderStatusTabs [data-status-filter]');
    var rows = document.querySelectorAll('#ordersTable tbody tr');
    var countEl = document.getElementById('orderCount');
    var emptyEl = document.getElementById('noOrderRows');
    var toastEl = document.getElementById('liveOrderToast');
    var activeStatus = 'all';

    function showToast(msg, isErr) {
        if (!toastEl) return;
        toastEl.className = 'adm-flash ' + (isErr ? 'err' : 'ok');
        toastEl.textContent = msg;
        toastEl.style.display = 'block';
        clearTimeout(toastEl._t);
        toastEl._t = setTimeout(function () { toastEl.style.display = 'none'; }, 3500);
    }

    function recalcStatusCounts() {
        var counts = { all: rows.length, 'Order Received': 0, 'Processing': 0, 'To Receive': 0, 'Completed': 0 };
        rows.forEach(function (tr) {
            var st = tr.getAttribute('data-status') || 'Order Received';
            if (counts[st] !== undefined) counts[st]++;
        });
        Object.keys(counts).forEach(function (k) {
            var sp = document.querySelector('[data-tab-cnt="' + k + '"]');
            if (sp) sp.textContent = String(counts[k]);
        });
    }

    function applyFilter() {
        var q = search ? search.value.trim().toLowerCase() : '';
        var mode = dateFilter ? dateFilter.value : 'all';
        var now = new Date();
        var monthPrefix = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
        var cutoff30 = new Date(now.getTime() - 30 * 86400000).toISOString().slice(0, 10);

        var shown = 0;
        rows.forEach(function (tr) {
            var hay = tr.getAttribute('data-search') || '';
            var d = tr.getAttribute('data-date') || '';
            var st = tr.getAttribute('data-status') || 'Order Received';

            var matchQ = !q || hay.indexOf(q) !== -1;
            var matchS = activeStatus === 'all' || st === activeStatus;
            var matchD = true;
            if (mode === 'month') matchD = d.indexOf(monthPrefix) === 0;
            else if (mode === '30d') matchD = d >= cutoff30;

            var visible = matchQ && matchS && matchD;
            tr.style.display = visible ? '' : 'none';
            if (visible) shown++;
        });

        if (countEl) {
            countEl.textContent = shown === rows.length
                ? '(' + rows.length + ')'
                : '(' + shown + ' of ' + rows.length + ')';
        }
        if (emptyEl) {
            emptyEl.style.display = shown === 0 ? '' : 'none';
        }
    }

    statusTabs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeStatus = btn.getAttribute('data-status-filter') || 'all';
            statusTabs.forEach(function (b) {
                var act = b === btn;
                b.classList.toggle('active', act);
                b.setAttribute('aria-selected', String(act));
            });
            applyFilter();
        });
    });

    if (search) search.addEventListener('input', applyFilter);
    if (dateFilter) dateFilter.addEventListener('change', applyFilter);

    // Live AJAX order status update (auto-notifies customer immediately)
    document.querySelectorAll('.adm-status-select').forEach(function (sel) {
        sel.addEventListener('change', async function () {
            var form = sel.closest('form');
            var tr = sel.closest('tr');
            var savedBadge = form ? form.querySelector('.adm-status-saved') : null;
            var prevStatus = tr ? (tr.getAttribute('data-status') || 'Order Received') : 'Order Received';
            var newStatus = sel.value;

            // Build FormData BEFORE disabling the select (disabled fields are excluded from FormData!)
            var fd = new FormData(form);
            fd.set('orderStatus', newStatus);
            sel.disabled = true;

            try {
                var res = await fetch('order.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: fd
                });
                var data = await res.json();
                if (data && data.ok) {
                    sel.value = data.status;
                    if (tr) tr.setAttribute('data-status', data.status);
                    recalcStatusCounts();
                    applyFilter();
                    showToast(data.msg, false);
                    if (savedBadge) {
                        savedBadge.hidden = false;
                        setTimeout(function () { savedBadge.hidden = true; }, 2200);
                    }
                } else {
                    sel.value = prevStatus;
                    showToast((data && data.msg) || 'Unable to update status.', true);
                }
            } catch (e) {
                sel.value = prevStatus;
                showToast('Connection error — please refresh the page and try again.', true);
            } finally {
                sel.disabled = false;
            }
        });
    });

    applyFilter();
})();
</script>

<?php include "footer.php"; ?>
</body>
</html>
