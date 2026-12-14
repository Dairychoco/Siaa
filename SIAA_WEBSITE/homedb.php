<?php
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

// ------------------------------------------------------------
// Actions (handled before any HTML is sent)
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'err', 'msg' => 'Invalid request. Please try again.'];

    if (hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $action = $_POST['action'] ?? '';
        $id     = (int)($_POST['id'] ?? 0);

        if ($action === 'set_role') {
            $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
            if ($id === $me) {
                $flash = ['type' => 'err', 'msg' => "You can't change your own role."];
            } else {
                $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $id]);
                $flash = ['type' => 'ok', 'msg' => "Role updated to '$role'."];
            }
        } elseif ($action === 'delete') {
            if ($id === $me) {
                $flash = ['type' => 'err', 'msg' => "You can't delete your own account."];
            } else {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                $flash = ['type' => 'ok', 'msg' => 'User deleted.'];
            }
        } elseif ($action === 'add') {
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
                    $flash = ['type' => 'ok', 'msg' => "User $email added."];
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

$users = $pdo->query("SELECT id, email, role, created_at FROM users ORDER BY id ASC")->fetchAll();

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
} catch (PDOException $e) {
    // Keep defaults if inventory table unavailable
}

$orderTotal = 0;
$recentOrders = [];
try {
    $orderTotal = (int)$pdo->query("SELECT COUNT(*) FROM tbl_orderinfo")->fetchColumn();
    $recentOrders = $pdo->query(
        "SELECT orderID, orderName, email, `date`
         FROM tbl_orderinfo
         ORDER BY id DESC
         LIMIT 5"
    )->fetchAll();
} catch (PDOException $e) {
    // Keep defaults if orders table unavailable
}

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
            <p>Signed in as <strong><?= adminEsc($_SESSION['email'] ?? 'admin') ?></strong></p>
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

    <!-- Overview KPIs -->
    <section class="adm-stats" aria-label="System overview">
        <div class="adm-stat">
            <span>Total Accounts</span>
            <b><?= (int)$stats['total'] ?></b>
            <small><?= (int)$stats['admins'] ?> admin &middot; <?= (int)$stats['members'] ?> regular &middot; <?= (int)$stats['recent'] ?> new (7d)</small>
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
    </section>

    <!-- Operational Snapshot: Recent Orders & Stock Alerts -->
    <section class="adm-overview-grid" aria-label="Operational snapshot">
        <div class="adm-card">
            <div class="adm-card-h">
                <h2>Recent Orders</h2>
                <a href="notification.php" class="adm-link">View alerts ↗</a>
            </div>
            <?php if (!$recentOrders): ?>
                <div class="adm-empty">No orders recorded yet.</div>
            <?php else: ?>
                <div class="adm-table-wrap">
                    <table>
                        <thead>
                            <tr><th>Order ID</th><th>Customer</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentOrders as $ord): ?>
                            <tr>
                                <td class="adm-nowrap"><strong><?= adminEsc($ord['orderID']) ?></strong></td>
                                <td>
                                    <?= adminEsc($ord['orderName']) ?>
                                    <span class="adm-sub"><?= adminEsc($ord['email']) ?></span>
                                </td>
                                <td class="adm-nowrap"><?= adminEsc($ord['date']) ?></td>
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
                                    <?= adminEsc($item['itemName']) ?>
                                    <span class="adm-sub"><?= adminEsc($item['itemCateg']) ?></span>
                                </td>
                                <td class="adm-nowrap"><?= adminEsc($item['itemNumber']) ?></td>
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

    <!-- User Management -->
    <section class="adm-card">
        <div class="adm-card-h">
            <h2>Registered Accounts <span class="adm-count" id="rowCount"></span></h2>
            <div class="adm-tools">
                <input type="search" id="q" placeholder="Search email..." aria-label="Search accounts by email">
                <select id="roleFilter" aria-label="Filter by role">
                    <option value="">All roles</option>
                    <option value="admin">Admin</option>
                    <option value="user">User</option>
                </select>
            </div>
        </div>

        <!-- Collapsible Add Account Form -->
        <div class="adm-add" id="addUserBox">
            <form method="post" action="homedb.php">
                <input type="hidden" name="csrf" value="<?= adminEsc($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="add">
                <input type="email" name="email" placeholder="Email address" required>
                <input type="password" name="password" placeholder="Strong password (8+ chars)" required>
                <select name="role" aria-label="Account role">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit" class="adm-btn">Create Account</button>
                <button type="button" class="adm-btn alt" id="cancelAddUserBtn">Cancel</button>
            </form>
        </div>

        <div class="adm-table-wrap">
            <table id="usersTable">
                <thead>
                    <tr><th>ID</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u):
                    $isAdminRow = ($u['role'] === 'admin');
                    $isMe = ((int)$u['id'] === $me);
                ?>
                    <tr data-email="<?= adminEsc(strtolower($u['email'])) ?>" data-role="<?= $isAdminRow ? 'admin' : 'user' ?>">
                        <td class="adm-nowrap">#<?= (int)$u['id'] ?></td>
                        <td>
                            <strong><?= adminEsc($u['email']) ?></strong>
                            <?php if ($isMe): ?><span class="adm-you">(you)</span><?php endif; ?>
                        </td>
                        <td><span class="adm-badge <?= $isAdminRow ? 'admin' : 'user' ?>"><?= $isAdminRow ? 'Admin' : 'User' ?></span></td>
                        <td class="adm-nowrap"><?= adminEsc($u['created_at']) ?></td>
                        <td class="adm-nowrap">
                            <?php if ($isMe): ?>
                                <span class="adm-you">Current session</span>
                            <?php else: ?>
                                <div class="adm-actions">
                                    <form method="post" action="homedb.php">
                                        <input type="hidden" name="csrf" value="<?= adminEsc($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="set_role">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <input type="hidden" name="role" value="<?= $isAdminRow ? 'user' : 'admin' ?>">
                                        <button type="submit" class="adm-btn alt sm"><?= $isAdminRow ? 'Make User' : 'Make Admin' ?></button>
                                    </form>
                                    <form method="post" action="homedb.php" onsubmit="return confirm('Delete account <?= adminEsc($u['email']) ?>?');">
                                        <input type="hidden" name="csrf" value="<?= adminEsc($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="adm-btn red sm">Delete</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="adm-empty" id="noRows" style="display:none">No accounts match your search.</div>
        </div>
    </section>

</main>

<script>
(function () {
    var q = document.getElementById('q'),
        rf = document.getElementById('roleFilter'),
        rows = document.querySelectorAll('#usersTable tbody tr'),
        count = document.getElementById('rowCount'),
        none = document.getElementById('noRows'),
        addBox = document.getElementById('addUserBox'),
        toggleAdd = document.getElementById('toggleAddUserBtn'),
        cancelAdd = document.getElementById('cancelAddUserBtn');

    function apply() {
        var term = q.value.trim().toLowerCase(), role = rf.value, shown = 0;
        rows.forEach(function (r) {
            var ok = r.dataset.email.indexOf(term) !== -1 && (!role || r.dataset.role === role);
            r.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        count.textContent = '(' + shown + ' of ' + rows.length + ')';
        none.style.display = shown ? 'none' : 'block';
    }

    q.addEventListener('input', apply);
    rf.addEventListener('change', apply);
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
