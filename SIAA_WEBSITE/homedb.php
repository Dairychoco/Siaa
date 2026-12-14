<?php
date_default_timezone_set('Asia/Manila');
session_start();
require_once "auth.php";

// Admin-only page: not logged in -> landing page; logged in but not admin -> home page
if (empty($_SESSION['user_id'])) {
    header("Location: landingpage.php");
    exit;
}
if (!$pdo || refreshRole($pdo) !== 'admin') {
    header("Location: r88_home.php");
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$me = (int)$_SESSION['user_id'];

function adminEsc($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function formatRelativeTime(int $ts): string {
    if ($ts <= 0) return '—';
    $diff = time() - $ts;
    if ($diff < 10)     return 'Just now';
    if ($diff < 60)     return $diff . 's ago';
    if ($diff < 3600) {
        $m = (int)floor($diff / 60);
        return $m === 1 ? '1 min ago' : $m . ' mins ago';
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $h === 1 ? '1 hr ago' : $h . ' hrs ago';
    }
    if ($diff < 604800) {
        $d = (int)floor($diff / 86400);
        return $d === 1 ? '1 day ago' : $d . ' days ago';
    }
    return date('M j, Y', $ts);
}

// ------------------------------------------------------------
// Actions (Add account)
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'err', 'msg' => 'Invalid request. Please try again.'];

    if (hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $email = trim($_POST['email'] ?? '');
            $pass  = $_POST['password'] ?? '';
            $role  = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $flash = ['type' => 'err', 'msg' => 'Please enter a valid email address.'];
            } elseif (
                strlen($pass) < 8
                || !preg_match('/[A-Z]/', $pass)
                || !preg_match('/[a-z]/', $pass)
                || !preg_match('/[0-9]/', $pass)
                || !preg_match('/[^A-Za-z0-9]/', $pass)
            ) {
                $flash = ['type' => 'err', 'msg' => 'Password must be 8+ characters with uppercase, lowercase, a number and a special character.'];
            } else {
                $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $chk->execute([$email]);
                if ($chk->fetch()) {
                    $flash = ['type' => 'err', 'msg' => 'An account with that email already exists.'];
                } else {
                    $pdo->prepare("INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)")
                        ->execute([$email, password_hash($pass, PASSWORD_DEFAULT), $role]);
                    $flash = ['type' => 'ok', 'msg' => "Account $email added."];
                }
            }
        }
    }
    $_SESSION['flash'] = $flash;
    header("Location: homedb.php");
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ------------------------------------------------------------
// Dashboard Data
// ------------------------------------------------------------
$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(role = 'admin'), 0) AS admins,
            COALESCE(SUM(role <> 'admin'), 0) AS members,
            COALESCE(SUM(created_at >= (NOW() - INTERVAL 7 DAY)), 0) AS recent
     FROM users"
)->fetch();

try {
    $users = $pdo->query(
        "SELECT u.id, u.email, u.role, u.created_at,
                COUNT(o.id) AS order_count,
                MAX(o.date) AS last_order_date
         FROM users u
         LEFT JOIN tbl_orderinfo o ON LOWER(o.email) = LOWER(u.email)
         GROUP BY u.id, u.email, u.role, u.created_at
         ORDER BY u.created_at DESC, u.id DESC"
    )->fetchAll();
} catch (PDOException $e) {
    $users = $pdo->query(
        "SELECT id, email, role, created_at, 0 AS order_count, NULL AS last_order_date
         FROM users
         ORDER BY created_at DESC, id DESC"
    )->fetchAll();
}

// Separate Admins and Customer accounts cleanly
$adminAccounts = [];
$customerAccounts = [];
$buyersCount = 0;

foreach ($users as $uRow) {
    if (($uRow['role'] ?? 'user') === 'admin') {
        $adminAccounts[] = $uRow;
    } else {
        $customerAccounts[] = $uRow;
        if ((int)($uRow['order_count'] ?? 0) > 0) {
            $buyersCount++;
        }
    }
}

$invStats = ['skus' => 0, 'units' => 0, 'low' => 0, 'out' => 0];
$stockAlerts = [];
try {
    $invRow = $pdo->query(
        "SELECT COUNT(*) AS skus,
                COALESCE(SUM(itemQuant), 0) AS units,
                COALESCE(SUM(itemQuant > 0 AND itemQuant <= 20), 0) AS low,
                COALESCE(SUM(itemQuant <= 0), 0) AS out_cnt
         FROM tbl_inventoryinfo"
    )->fetch();
    if ($invRow) {
        $invStats = [
            'skus'  => (int)$invRow['skus'],
            'units' => (int)$invRow['units'],
            'low'   => (int)$invRow['low'],
            'out'   => (int)$invRow['out_cnt'],
        ];
    }
    $stockAlerts = $pdo->query(
        "SELECT itemNumber, itemName, itemCateg, itemQuant
         FROM tbl_inventoryinfo
         WHERE itemQuant <= 20
         ORDER BY itemQuant ASC, itemName ASC
         LIMIT 5"
    )->fetchAll();
} catch (PDOException $e) {}

$orderTotal = 0;
$orderRevenue = 0.0;
$recentOrders = [];
$ratingStats = ['count' => 0, 'avg' => 0.0];
$recentRatings = [];
try {
    $oSum = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(orderTotal), 0) AS rev FROM tbl_orderinfo")->fetch();
    $orderTotal   = (int)($oSum['cnt'] ?? 0);
    $orderRevenue = (float)($oSum['rev'] ?? 0);
    $recentOrders = $pdo->query(
        "SELECT orderID, orderName, email, `date`, orderStatus, paymentMethod, orderTotal
         FROM tbl_orderinfo
         ORDER BY id DESC
         LIMIT 5"
    )->fetchAll();
} catch (PDOException $e) {}

try {
    $rSum = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_r FROM tbl_order_ratings")->fetch();
    $ratingStats = [
        'count' => (int)($rSum['cnt'] ?? 0),
        'avg'   => (float)($rSum['avg_r'] ?? 0),
    ];
    $recentRatings = $pdo->query(
        "SELECT order_code, customer_name, customer_email, rating, review, updated_at
         FROM tbl_order_ratings
         ORDER BY updated_at DESC, id DESC
         LIMIT 6"
    )->fetchAll();
} catch (PDOException $e) {}

$pageTitle = "Admin Dashboard";
$activePage = "home";

$cssFile = __DIR__ . '/homedbStyle.css';
$cssUrl  = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/homedbStyle.css';
$cssVer  = is_file($cssFile) ? filemtime($cssFile) : time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#171b1e">
    <title><?= adminEsc($pageTitle) ?> · R88 Trading</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= adminEsc($cssUrl) ?>?v=<?= (int)$cssVer ?>">
</head>
<body class="adm-body">

<?php require_once "adm_nav.php"; ?>

<main class="adm">

    <div class="adm-top">
        <div>
            <span class="adm-kicker"><span class="adm-kicker-line"></span> R88 TRADING / ADMIN CONSOLE</span>
            <h1>Admin Dashboard</h1>
            <p>Signed in as <strong><?= adminEsc($_SESSION['email'] ?? 'admin') ?></strong> &middot; <span id="admLiveClock"><?= adminEsc(date('M j, Y · g:i A')) ?></span></p>
        </div>
        <div class="adm-top-actions">
            <button type="button" class="adm-btn" id="toggleAddUserBtn">+ Add Account</button>
            <a href="inventory.php" class="adm-btn alt">Manage Inventory</a>
            <a href="reports.php" class="adm-btn alt">View Reports</a>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="adm-flash <?= adminEsc($flash['type']) ?>" role="alert"><?= adminEsc($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- Collapsible Add Account Form -->
    <section class="adm-card adm-add" id="addUserBox" style="padding:18px 22px;margin-bottom:24px;">
        <form method="post" action="homedb.php">
            <input type="hidden" name="csrf" value="<?= adminEsc($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="add">
            <input type="email" name="email" placeholder="Email address" required>
            <input type="password" name="password" placeholder="Strong password (8+ chars)" required>
            <select name="role" aria-label="Account role">
                <option value="user">Customer</option>
                <option value="admin">Administrator</option>
            </select>
            <button type="submit" class="adm-btn">Create Account</button>
            <button type="button" class="adm-btn alt" id="cancelAddUserBtn">Cancel</button>
        </form>
    </section>

    <!-- Overview KPIs -->
    <section class="adm-stats" aria-label="System overview">
        <div class="adm-stat">
            <span>Total Accounts</span>
            <b><?= (int)$stats['total'] ?></b>
            <small><?= count($adminAccounts) ?> admin &middot; <?= count($customerAccounts) ?> customer &middot; <?= (int)$stats['recent'] ?> new (7d)</small>
        </div>
        <div class="adm-stat">
            <span>Inventory SKUs</span>
            <b><?= $invStats['skus'] ?></b>
            <small><?= number_format($invStats['units']) ?> total units in stock</small>
        </div>
        <div class="adm-stat <?= ($invStats['low'] + $invStats['out']) > 0 ? 'stat-warn' : '' ?>">
            <span>Stock Alerts</span>
            <b><?= $invStats['low'] + $invStats['out'] ?></b>
            <small><?= $invStats['out'] ?> out of stock &middot; <?= $invStats['low'] ?> low stock</small>
        </div>
        <div class="adm-stat">
            <span>Customer Orders</span>
            <b><?= $orderTotal ?></b>
            <small>Total recorded orders</small>
        </div>
        <div class="adm-stat stat-gold">
            <span>Total Order Value</span>
            <b>&#8369;<?= number_format($orderRevenue, 2) ?></b>
            <small>Combined value of all orders</small>
        </div>
        <div class="adm-stat stat-gold">
            <span>Customer Rating</span>
            <b><?= $ratingStats['count'] > 0 ? number_format($ratingStats['avg'], 1) . ' &#9733;' : '&mdash;' ?></b>
            <small><?= $ratingStats['count'] > 0 ? $ratingStats['count'] . ' rated order' . ($ratingStats['count'] === 1 ? '' : 's') : 'No ratings submitted yet' ?></small>
        </div>
    </section>

    <!-- Operational Snapshot: Recent Orders & Stock Alerts -->
    <section class="adm-overview-grid" aria-label="Operational snapshot">
        <div class="adm-card">
            <div class="adm-card-h">
                <h2>Recent Orders</h2>
                <a href="order.php" class="adm-link">View all orders ↗</a>
            </div>
            <?php if (!$recentOrders): ?>
                <div class="adm-empty">No orders recorded yet.</div>
            <?php else: ?>
                <div class="adm-table-wrap">
                    <table>
                        <thead>
                            <tr><th>Order ID</th><th>Customer</th><th>Status</th><th>Total &amp; Payment</th><th>Placed</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentOrders as $ord):
                            $ordTs   = !empty($ord['date']) ? strtotime((string)$ord['date']) : false;
                            $ordFull = $ordTs ? date('M j, Y', $ordTs) : (string)($ord['date'] ?? '');
                            $ordRel  = $ordTs ? formatRelativeTime($ordTs) : $ordFull;
                            $ordVal  = (float)($ord['orderTotal'] ?? 0);
                            $ordPay  = trim((string)($ord['paymentMethod'] ?? 'Cash on Delivery')) ?: 'Cash on Delivery';
                            $ordStRaw = trim((string)($ord['orderStatus'] ?? 'Order Received')) ?: 'Order Received';
                            $ordStLbl = $ordStRaw === 'Ready for Delivery' ? 'To Receive' : ($ordStRaw === 'Order Received' ? 'To Confirm' : $ordStRaw);
                            $ordStCls = $ordStRaw === 'Completed' ? 'success' : ($ordStRaw === 'Order Received' ? 'warning' : 'admin');
                        ?>
                            <tr>
                                <td class="adm-nowrap"><span class="adm-badge admin"><?= adminEsc($ord['orderID']) ?></span></td>
                                <td>
                                    <strong><?= adminEsc($ord['orderName']) ?></strong>
                                    <span class="adm-sub"><?= adminEsc($ord['email']) ?></span>
                                </td>
                                <td class="adm-nowrap">
                                    <span class="adm-badge <?= $ordStCls ?>"><?= adminEsc($ordStLbl) ?></span>
                                </td>
                                <td class="adm-nowrap">
                                    <strong><?= $ordVal > 0 ? '&#8369;' . number_format($ordVal, 2) : 'Quote' ?></strong>
                                    <span class="adm-sub"><?= adminEsc($ordPay) ?></span>
                                </td>
                                <td class="adm-nowrap" title="<?= adminEsc($ordFull) ?>">
                                    <strong data-live-ts="<?= $ordTs ? (int)$ordTs : 0 ?>"><?= adminEsc($ordRel) ?></strong>
                                    <span class="adm-sub"><?= adminEsc($ordFull) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="adm-card">
            <div class="adm-card-h">
                <h2>Low &amp; Out-of-Stock Items</h2>
                <a href="inventory.php" class="adm-link">Open inventory ↗</a>
            </div>
            <?php if (!$stockAlerts): ?>
                <div class="adm-empty">All inventory items are well stocked.</div>
            <?php else: ?>
                <div class="adm-table-wrap">
                    <table>
                        <thead>
                            <tr><th>Item</th><th>SKU</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($stockAlerts as $item):
                            $qty = (int)$item['itemQuant'];
                            $isOut = ($qty <= 0);
                        ?>
                            <tr>
                                <td>
                                    <strong><?= adminEsc($item['itemName']) ?></strong>
                                    <span class="adm-sub"><?= adminEsc($item['itemCateg']) ?></span>
                                </td>
                                <td class="adm-nowrap"><span class="adm-sku-tag"><?= adminEsc($item['itemNumber']) ?></span></td>
                                <td class="adm-nowrap">
                                    <span class="adm-badge <?= $isOut ? 'danger' : 'warning' ?>">
                                        <?= $isOut ? 'Out of stock' : $qty . ' left' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Customer Ratings & Reviews -->
    <section class="adm-card" style="margin-bottom:24px;" aria-label="Customer ratings and reviews">
        <div class="adm-card-h">
            <div>
                <h2>Customer Ratings &amp; Reviews <span class="adm-count">(<?= $ratingStats['count'] ?>)</span></h2>
                <p class="adm-card-sub">Ratings submitted by customers after their orders are marked Completed.</p>
            </div>
            <a href="order.php" class="adm-link">Manage orders ↗</a>
        </div>
        <?php if (!$recentRatings): ?>
            <div class="adm-empty">No customer ratings yet. Ratings appear here once customers review completed orders.</div>
        <?php else: ?>
            <div class="adm-table-wrap">
                <table>
                    <thead>
                        <tr><th>Order ID</th><th>Customer</th><th>Rating</th><th>Review</th><th>Updated</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentRatings as $rt):
                        $rtVal = max(1, min(5, (int)$rt['rating']));
                        $rtTs  = !empty($rt['updated_at']) ? strtotime((string)$rt['updated_at']) : false;
                        $rtFmt = $rtTs ? date('M j, Y · g:i A', $rtTs) : '';
                        $rtRel = $rtTs ? formatRelativeTime($rtTs) : '';
                    ?>
                        <tr>
                            <td class="adm-nowrap"><span class="adm-badge admin"><?= adminEsc($rt['order_code']) ?></span></td>
                            <td class="adm-nowrap">
                                <strong><?= adminEsc($rt['customer_name']) ?></strong>
                                <span class="adm-sub"><?= adminEsc($rt['customer_email']) ?></span>
                            </td>
                            <td class="adm-nowrap">
                                <span class="adm-stars" aria-label="<?= $rtVal ?> out of 5 stars">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <span class="<?= $s <= $rtVal ? 'adm-star-on' : 'adm-star-off' ?>">&#9733;</span>
                                    <?php endfor; ?>
                                </span>
                                <strong style="margin-left:4px;"><?= $rtVal ?>/5</strong>
                            </td>
                            <td>
                                <?php if (trim((string)$rt['review']) !== ''): ?>
                                    <span>&ldquo;<?= adminEsc($rt['review']) ?>&rdquo;</span>
                                <?php else: ?>
                                    <span class="adm-sub">No written comment</span>
                                <?php endif; ?>
                            </td>
                            <td class="adm-nowrap" title="<?= adminEsc($rtFmt) ?>">
                                <strong data-live-ts="<?= $rtTs ? (int)$rtTs : 0 ?>"><?= adminEsc($rtRel) ?></strong>
                                <span class="adm-sub"><?= adminEsc($rtFmt) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- Separated Accounts Directory: Administrators -->
    <section class="adm-card" aria-label="Administrator accounts">
        <div class="adm-card-h">
            <div>
                <h2>Administrator Accounts <span class="adm-count">(<?= count($adminAccounts) ?>)</span></h2>
                <p class="adm-card-sub">Staff and system administrators with access to inventory, orders, and reports.</p>
            </div>
        </div>
        <div class="adm-table-wrap">
            <?php if (!$adminAccounts): ?>
                <div class="adm-empty">No administrator accounts found.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Administrator</th>
                            <th>Role</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($adminAccounts as $u):
                        $isMe       = ((int)$u['id'] === $me);
                        $emailStr   = (string)$u['email'];
                        $initial    = strtoupper(substr(trim($emailStr), 0, 1) ?: 'A');
                        $createdTs  = !empty($u['created_at']) ? strtotime((string)$u['created_at']) : false;
                        $joinedFull = $createdTs ? date('M j, Y · g:i A', $createdTs) : (string)$u['created_at'];
                        $joinedRel  = $createdTs ? formatRelativeTime($createdTs) : $joinedFull;
                    ?>
                        <tr>
                            <td>
                                <div class="adm-user-cell">
                                    <span class="adm-avatar admin" aria-hidden="true"><?= adminEsc($initial) ?></span>
                                    <div>
                                        <strong class="adm-user-email">
                                            <?= adminEsc($emailStr) ?>
                                            <?php if ($isMe): ?><span class="adm-you-pill">You</span><?php endif; ?>
                                        </strong>
                                        <span class="adm-sub">Account #<?= (int)$u['id'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="adm-nowrap"><span class="adm-badge admin">Admin</span></td>
                            <td class="adm-nowrap" title="<?= adminEsc($joinedFull) ?>">
                                <strong data-live-ts="<?= $createdTs ? (int)$createdTs : 0 ?>"><?= adminEsc($joinedRel) ?></strong>
                                <span class="adm-sub"><?= adminEsc($joinedFull) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>

    <!-- Separated Accounts Directory: Customers -->
    <section class="adm-card" aria-label="Customer accounts">
        <div class="adm-card-h">
            <div>
                <h2>Customer Accounts <span class="adm-count" id="rowCount"></span></h2>
                <p class="adm-card-sub">Registered customer accounts with live order activity.</p>
            </div>
            <div class="adm-tools">
                <input type="search" id="q" placeholder="Search customer email or ID..." aria-label="Search customer accounts">
                <select id="sortAccounts" aria-label="Sort customer accounts">
                    <option value="newest">Newest joined</option>
                    <option value="oldest">Oldest joined</option>
                    <option value="orders">Most orders</option>
                    <option value="email">Email (A–Z)</option>
                </select>
            </div>
        </div>

        <div class="adm-filter-bar" role="tablist" aria-label="Filter customer accounts">
            <button type="button" class="adm-pill active" data-filter="all" role="tab" aria-selected="true">
                All Customers <span><?= count($customerAccounts) ?></span>
            </button>
            <button type="button" class="adm-pill" data-filter="buyers" role="tab" aria-selected="false">
                With Orders <span><?= $buyersCount ?></span>
            </button>
        </div>

        <div class="adm-table-wrap">
            <?php if (!$customerAccounts): ?>
                <div class="adm-empty">No customer accounts registered yet.</div>
            <?php else: ?>
                <table id="usersTable">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Role</th>
                            <th>Order Activity</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($customerAccounts as $u):
                        $emailStr    = (string)$u['email'];
                        $initial     = strtoupper(substr(trim($emailStr), 0, 1) ?: 'C');
                        $orderCount  = (int)($u['order_count'] ?? 0);
                        $lastOrdTs   = !empty($u['last_order_date']) ? strtotime((string)$u['last_order_date']) : false;
                        $lastOrdFmt  = $lastOrdTs ? formatRelativeTime($lastOrdTs) : '';
                        $createdTs   = !empty($u['created_at']) ? strtotime((string)$u['created_at']) : false;
                        $joinedFull  = $createdTs ? date('M j, Y · g:i A', $createdTs) : (string)$u['created_at'];
                        $joinedRel   = $createdTs ? formatRelativeTime($createdTs) : $joinedFull;
                    ?>
                        <tr
                            data-email="<?= adminEsc(strtolower($emailStr)) ?>"
                            data-id="<?= (int)$u['id'] ?>"
                            data-orders="<?= $orderCount ?>"
                            data-ts="<?= $createdTs ? (int)$createdTs : 0 ?>"
                        >
                            <td>
                                <div class="adm-user-cell">
                                    <span class="adm-avatar user" aria-hidden="true"><?= adminEsc($initial) ?></span>
                                    <div>
                                        <strong class="adm-user-email"><?= adminEsc($emailStr) ?></strong>
                                        <span class="adm-sub">Account #<?= (int)$u['id'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="adm-nowrap"><span class="adm-badge user">Customer</span></td>
                            <td class="adm-nowrap">
                                <?php if ($orderCount > 0): ?>
                                    <span class="adm-badge success"><?= $orderCount ?> <?= $orderCount === 1 ? 'order' : 'orders' ?></span>
                                    <?php if ($lastOrdTs): ?>
                                        <span class="adm-sub">Last: <span data-live-ts="<?= (int)$lastOrdTs ?>"><?= adminEsc($lastOrdFmt) ?></span></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="adm-sub" style="margin-top:0;">No orders yet</span>
                                <?php endif; ?>
                            </td>
                            <td class="adm-nowrap" title="<?= adminEsc($joinedFull) ?>">
                                <strong data-live-ts="<?= $createdTs ? (int)$createdTs : 0 ?>"><?= adminEsc($joinedRel) ?></strong>
                                <span class="adm-sub"><?= adminEsc($joinedFull) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="adm-empty" id="noRows" style="display:none">No customer accounts match your search or filter.</div>
            <?php endif; ?>
        </div>
    </section>

</main>

<script>
(function () {
    // 1. Live relative timestamp ticker ("Just now", "2 mins ago", "1 hr ago", ...)
    function formatAgo(unixSec) {
        if (!unixSec) return '—';
        var diff = Math.floor(Date.now() / 1000) - unixSec;
        if (diff < 10) return 'Just now';
        if (diff < 60) return diff + 's ago';
        if (diff < 3600) {
            var m = Math.floor(diff / 60);
            return m === 1 ? '1 min ago' : m + ' mins ago';
        }
        if (diff < 86400) {
            var h = Math.floor(diff / 3600);
            return h === 1 ? '1 hr ago' : h + ' hrs ago';
        }
        if (diff < 604800) {
            var d = Math.floor(diff / 86400);
            return d === 1 ? '1 day ago' : d + ' days ago';
        }
        return new Date(unixSec * 1000).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function tickTimestamps() {
        document.querySelectorAll('[data-live-ts]').forEach(function (el) {
            var ts = parseInt(el.getAttribute('data-live-ts') || '0', 10);
            if (ts > 0) el.textContent = formatAgo(ts);
        });
        var clk = document.getElementById('admLiveClock');
        if (clk) {
            clk.textContent = new Date().toLocaleString('en-US', {
                month: 'short', day: 'numeric', year: 'numeric',
                hour: 'numeric', minute: '2-digit'
            });
        }
    }

    tickTimestamps();
    setInterval(tickTimestamps, 15000);

    // 2. Customer Accounts Search, Filter & Sort
    var q = document.getElementById('q'),
        sortSel = document.getElementById('sortAccounts'),
        tbody = document.querySelector('#usersTable tbody'),
        pills = document.querySelectorAll('.adm-pill'),
        count = document.getElementById('rowCount'),
        none = document.getElementById('noRows'),
        addBox = document.getElementById('addUserBox'),
        toggleAdd = document.getElementById('toggleAddUserBtn'),
        cancelAdd = document.getElementById('cancelAddUserBtn');

    var activeFilter = 'all';

    function sortRows() {
        if (!tbody) return;
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var mode = sortSel ? sortSel.value : 'newest';
        rows.sort(function (a, b) {
            if (mode === 'oldest') return Number(a.dataset.ts) - Number(b.dataset.ts);
            if (mode === 'orders') return (Number(b.dataset.orders) - Number(a.dataset.orders)) || (Number(b.dataset.ts) - Number(a.dataset.ts));
            if (mode === 'email') return a.dataset.email.localeCompare(b.dataset.email);
            return Number(b.dataset.ts) - Number(a.dataset.ts);
        });
        rows.forEach(function (r) { tbody.appendChild(r); });
    }

    function apply() {
        if (!tbody) return;
        var term = q ? q.value.trim().toLowerCase() : '';
        var rows = tbody.querySelectorAll('tr');
        var shown = 0;

        rows.forEach(function (r) {
            var searchMatch = !term || r.dataset.email.indexOf(term) !== -1 || ('#' + r.dataset.id).indexOf(term) !== -1;
            var filterMatch = activeFilter !== 'buyers' || Number(r.dataset.orders) > 0;
            var ok = searchMatch && filterMatch;
            r.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });

        if (count) count.textContent = '(' + shown + ' of ' + rows.length + ')';
        if (none) none.style.display = shown ? 'none' : 'block';
    }

    pills.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeFilter = btn.dataset.filter || 'all';
            pills.forEach(function (p) {
                var isAct = p === btn;
                p.classList.toggle('active', isAct);
                p.setAttribute('aria-selected', String(isAct));
            });
            apply();
        });
    });

    if (sortSel) {
        sortSel.addEventListener('change', function () {
            sortRows();
            apply();
        });
    }

    if (q) q.addEventListener('input', apply);
    sortRows();
    apply();

    if (toggleAdd && addBox) {
        toggleAdd.addEventListener('click', function () {
            addBox.classList.toggle('open');
            if (addBox.classList.contains('open')) {
                var emailField = addBox.querySelector('input[type="email"]');
                if (emailField) emailField.focus();
            }
        });
    }
    if (cancelAdd && addBox) {
        cancelAdd.addEventListener('click', function () {
            addBox.classList.remove('open');
        });
    }
})();
</script>

<?php require_once "footer.php"; ?>
