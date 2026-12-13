<?php
session_start();
require_once "auth.php";

// Admin-only page: not logged in -> login; logged in but not admin -> siaahome
if (empty($_SESSION['user_id'])) {
    header("Location: loginpage.php");
    exit;
}
if (refreshRole($pdo) !== 'admin') {
    header("Location: siaahome.php");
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
            } elseif (strlen($pass) < 8 || !preg_match('/[A-Z]/', $pass) || !preg_match('/[a-z]/', $pass)
                      || !preg_match('/[0-9]/', $pass) || !preg_match('/[^A-Za-z0-9]/', $pass)) {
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
// Data
// ------------------------------------------------------------
$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(role = 'admin'), 0) AS admins,
            COALESCE(SUM(role <> 'admin'), 0) AS members,
            COALESCE(SUM(created_at >= (NOW() - INTERVAL 7 DAY)), 0) AS recent
     FROM users"
)->fetch();

$users = $pdo->query("SELECT id, email, role, created_at FROM users ORDER BY id ASC")->fetchAll();

$pageTitle = "Admin Dashboard";
$activePage = "home";
require_once "header.php";
?>

<?php
// Dashboard stylesheet: URL is built from this script's own folder, and ?v= forces the
// browser to reload it whenever the file changes (fixes stale-cache / wrong-path problems).
$cssFile = __DIR__ . '/homedbStyle.css';
$cssUrl  = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/homedbStyle.css';
$cssVer  = is_file($cssFile) ? filemtime($cssFile) : time();
?>
<link rel="stylesheet" href="<?= adminEsc($cssUrl) ?>?v=<?= (int)$cssVer ?>">
<?php if (!is_file($cssFile)): ?>
<div style="background:#fee2e2;color:#b91c1c;padding:10px 16px;font:14px sans-serif">
    homedbStyle.css was not found next to homedb.php. Put it in: <?= adminEsc(__DIR__) ?>
</div>
<?php endif; ?>

<!-- Logout button (move this form into header.php if you prefer it in your nav) -->
<form method="post" action="logout.php" style="position:fixed;top:14px;right:18px;z-index:1000;margin:0">
    <input type="hidden" name="csrf" value="<?= adminEsc($_SESSION['csrf']) ?>">
    <button type="submit" style="padding:8px 16px;border:0;border-radius:8px;background:#10201a;color:#fff;font-weight:600;cursor:pointer">Logout</button>
</form>

<main class="adm">

    <div class="adm-top">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Signed in as <?= adminEsc($_SESSION['email'] ?? 'admin') ?> &middot; Database: users</p>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="adm-flash <?= adminEsc($flash['type']) ?>" role="alert"><?= adminEsc($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <section class="adm-stats">
        <div class="adm-stat"><span>Total accounts</span><b><?= (int)$stats['total'] ?></b></div>
        <div class="adm-stat"><span>Admins</span><b><?= (int)$stats['admins'] ?></b></div>
        <div class="adm-stat"><span>Regular users</span><b><?= (int)$stats['members'] ?></b></div>
        <div class="adm-stat"><span>New in last 7 days</span><b><?= (int)$stats['recent'] ?></b></div>
    </section>

    <!-- Users table -->
    <section class="adm-card">
        <div class="adm-card-h">
            <h2>Registered accounts <span class="adm-count" id="rowCount"></span></h2>
            <div class="adm-tools">
                <input type="search" id="q" placeholder="Search email...">
                <select id="roleFilter">
                    <option value="">All roles</option>
                    <option value="admin">Admin</option>
                    <option value="user">User</option>
                </select>
                <button type="button" class="adm-btn" id="toggleAdd">+ Add user</button>
            </div>
        </div>

        <div class="adm-add" id="addBox">
            <form method="post" action="homedb.php" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= adminEsc($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="add">
                <input type="email" name="email" placeholder="Email address" required>
                <input type="password" name="password" placeholder="Password (8+, Aa1!)" required>
                <select name="role">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit" class="adm-btn">Create account</button>
            </form>
        </div>

        <div class="adm-table-wrap">
            <table id="usersTable">
                <thead>
                    <tr><th>ID</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u):
                    $isAdmin = ($u['role'] === 'admin');
                    $isMe = ((int)$u['id'] === $me);
                ?>
                    <tr data-email="<?= adminEsc(strtolower($u['email'])) ?>" data-role="<?= $isAdmin ? 'admin' : 'user' ?>">
                        <td>#<?= (int)$u['id'] ?></td>
                        <td><?= adminEsc($u['email']) ?><?php if ($isMe): ?><span class="adm-you">(you)</span><?php endif; ?></td>
                        <td><span class="adm-badge <?= $isAdmin ? 'admin' : 'user' ?>"><?= $isAdmin ? 'admin' : 'user' ?></span></td>
                        <td><?= adminEsc($u['created_at']) ?></td>
                        <td>
                            <?php if ($isMe): ?>
                                <span class="adm-count">&mdash;</span>
                            <?php else: ?>
                            <div class="adm-actions">
                                <form method="post" action="homedb.php">
                                    <input type="hidden" name="csrf" value="<?= adminEsc($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="action" value="set_role">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <input type="hidden" name="role" value="<?= $isAdmin ? 'user' : 'admin' ?>">
                                    <button type="submit" class="adm-btn alt"><?= $isAdmin ? 'Make user' : 'Make admin' ?></button>
                                </form>
                                <form method="post" action="homedb.php" onsubmit="return confirm('Delete <?= adminEsc(addslashes($u['email'])) ?>? This cannot be undone.');">
                                    <input type="hidden" name="csrf" value="<?= adminEsc($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="adm-btn red">Delete</button>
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

    <!-- Modules -->
    <section class="adm-card">
        <div class="adm-card-h"><h2>Manage modules</h2></div>
        <div class="adm-mods">
            <a class="adm-mod" href="inventory.php"><i>📦</i> Inventory</a>
            <a class="adm-mod" href="order.php"><i>🛒</i> Orders</a>
            <a class="adm-mod" href="notification.php"><i>🔔</i> Notifications</a>
            <a class="adm-mod" href="reports.php"><i>📊</i> Reports</a>
        </div>
    </section>

</main>

<script>
(function () {
    var q = document.getElementById('q'),
        rf = document.getElementById('roleFilter'),
        rows = document.querySelectorAll('#usersTable tbody tr'),
        count = document.getElementById('rowCount'),
        none = document.getElementById('noRows');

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

    document.getElementById('toggleAdd').addEventListener('click', function () {
        document.getElementById('addBox').classList.toggle('open');
    });
})();
</script>

<?php require_once "footer.php"; ?>