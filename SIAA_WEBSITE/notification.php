<?php
date_default_timezone_set('Asia/Manila');
$pageTitle = "Notifications & Inquiries";
$activePage = "notifications";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "db.php";

const NOTIF_ORDER_DAYS  = 14;
const NOTIF_ORDER_LIMIT = 20;

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function notifEsc($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function timeAgo(string $value): string {
    $t = strtotime($value);
    if (!$t) return $value;
    if (date('H:i:s', $t) === '00:00:00') {
        $days = (int) floor((strtotime(date('Y-m-d')) - $t) / 86400);
        if ($days <= 0) return "Today";
        if ($days === 1) return "Yesterday";
        return "$days days ago";
    }
    $diff = time() - $t;
    if ($diff < 60)     return "Just now";
    if ($diff < 3600)   return floor($diff / 60) . " min ago";
    if ($diff < 86400)  return floor($diff / 3600) . " hr ago";
    if ($diff < 172800) return "Yesterday";
    return floor($diff / 86400) . " days ago";
}

function shorten(string $s, int $max): string {
    $s = trim(preg_replace('/\s+/', ' ', $s));
    return mb_strlen($s) > $max ? mb_substr($s, 0, $max - 1) . '…' : $s;
}

// ----------------------------------------------------------
// Actions (Delete inquiry or Mark all alerts as read)
// ----------------------------------------------------------
if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_inquiry') {
    $flash = ['type' => 'err', 'msg' => 'Invalid request. Please try again.'];
    if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM tbl_contact_messages WHERE id = ?");
                $stmt->execute([$delId]);
                $flash = $stmt->rowCount() > 0
                    ? ['type' => 'ok', 'msg' => 'Inquiry deleted.']
                    : ['type' => 'err', 'msg' => 'Inquiry not found.'];
            } catch (PDOException $e) {
                $flash = ['type' => 'err', 'msg' => 'Unable to delete inquiry right now.'];
            }
        }
    }
    $_SESSION['notif_flash'] = $flash;
    header("Location: notification.php#inquiries");
    exit;
}

$flash = $_SESSION['notif_flash'] ?? null;
unset($_SESSION['notif_flash']);

// ----------------------------------------------------------
// Load notifications + Customer Email/SMS inquiries
// ----------------------------------------------------------
$notifications = [];
$inquiries = [];
$emailInqCount = 0;
$smsInqCount = 0;
$dbError = false;

if ($pdo) {
    try {
        // Ensure contact table exists so inquiries section never fails before first message
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS tbl_contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                channel ENUM('email','sms') NOT NULL DEFAULT 'email',
                sender_name VARCHAR(120) NOT NULL,
                contact_value VARCHAR(255) NOT NULL,
                topic VARCHAR(100) NOT NULL,
                message TEXT NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ip_created (ip_address, created_at),
                INDEX idx_contact_created (contact_value, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        // 1) Out of stock / low stock items
        $rows = $pdo->query(
            "SELECT id, itemNumber, itemName, itemQuant
             FROM tbl_inventoryinfo
             WHERE itemQuant <= 20
             ORDER BY itemQuant ASC, itemName"
        )->fetchAll();

        foreach ($rows as $r) {
            $qty  = (int) $r['itemQuant'];
            $out  = ($qty <= 0);
            $name = (string) $r['itemName'] . ' (SKU: ' . (string) $r['itemNumber'] . ')';
            $notifications[] = [
                'key'      => 'stock:' . (int) $r['id'] . ':' . ($out ? 'out' : 'low'),
                'type'     => $out ? 'danger' : 'warning',
                'priority' => $out ? 0 : 1,
                'sort'     => 0,
                'title'    => $out ? 'Out of Stock' : 'Low Stock Alert',
                'message'  => $out ? "$name is out of stock." : "$name is down to $qty unit" . ($qty === 1 ? '' : 's') . '.',
                'time'     => 'Needs restock',
                'link'     => 'inventory.php',
            ];
        }

        // 2) Recent customer orders
        $stmt = $pdo->prepare(
            "SELECT id, orderID, orderName, orderDetails, `date`
             FROM tbl_orderinfo
             WHERE `date` >= ?
             ORDER BY id DESC
             LIMIT " . (int) NOTIF_ORDER_LIMIT
        );
        $stmt->execute([date('Y-m-d', strtotime('-' . NOTIF_ORDER_DAYS . ' days'))]);

        foreach ($stmt->fetchAll() as $o) {
            $ordTs = !empty($o['date']) ? (int)strtotime((string)$o['date']) : 0;
            $notifications[] = [
                'key'      => 'order:' . (int) $o['id'],
                'type'     => 'success',
                'priority' => 2,
                'sort'     => (int) $o['id'],
                'title'    => 'New Order Received',
                'message'  => (string) $o['orderName'] . ' placed order ' . (string) $o['orderID']
                              . ': ' . shorten((string) $o['orderDetails'], 120),
                'time'     => timeAgo((string) $o['date']),
                'ts'       => $ordTs,
                'link'     => 'order.php',
            ];
        }

        // 3) Customer Email & SMS Inquiries
        $inquiries = $pdo->query(
            "SELECT id, channel, sender_name, contact_value, topic, message, created_at
             FROM tbl_contact_messages
             ORDER BY id DESC
             LIMIT 100"
        )->fetchAll();

        foreach ($inquiries as $inq) {
            if (($inq['channel'] ?? 'email') === 'sms') {
                $smsInqCount++;
            } else {
                $emailInqCount++;
            }
        }
    } catch (PDOException $e) {
        $dbError = true;
    }
} else {
    $dbError = true;
}

$currentKeys = array_column($notifications, 'key');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    if (hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $_SESSION['notif_read'] = $currentKeys;
    }
    header("Location: notification.php");
    exit;
}

$read = array_values(array_intersect($_SESSION['notif_read'] ?? [], $currentKeys));
foreach ($notifications as &$n) {
    $n['unread'] = !in_array($n['key'], $read, true);
}
unset($n);

usort($notifications, function ($a, $b) {
    return [$b['unread'], $a['priority'], $b['sort']] <=> [$a['unread'], $b['priority'], $a['sort']];
});

$unreadCount = count(array_filter($notifications, fn($n) => $n['unread']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= notifEsc($pageTitle) ?> · R88 Trading</title>
    <link rel="stylesheet" href="homedbStyle.css?v=<?= (int) @filemtime(__DIR__ . '/homedbStyle.css') ?>">
</head>
<body class="adm-body">

<?php require_once "adm_nav.php"; ?>

<main class="adm">

    <div class="adm-top">
        <div>
            <span class="adm-kicker"><span class="adm-kicker-line"></span> R88 TRADING / INBOX &amp; ALERTS</span>
            <h1>Notifications &amp; Inquiries</h1>
            <p><?= $unreadCount > 0 ? $unreadCount . ' unread system alerts' : 'All alerts read' ?> &middot; <?= count($inquiries) ?> customer inquiries (<?= $emailInqCount ?> Email, <?= $smsInqCount ?> SMS)</p>
        </div>
        <div class="adm-top-actions">
            <a href="#inquiries" class="adm-btn alt">Jump to Inquiries (<?= count($inquiries) ?>)</a>
            <form method="POST" action="">
                <input type="hidden" name="csrf" value="<?= notifEsc($_SESSION['csrf']) ?>">
                <button type="submit" name="mark_read" class="adm-btn"<?= $unreadCount === 0 ? ' disabled' : '' ?>>Mark all alerts read</button>
            </form>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="adm-flash <?= notifEsc($flash['type']) ?>" role="alert"><?= notifEsc($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- Customer Inquiries (Email & SMS from r88_contact.php) -->
    <section class="adm-card" id="inquiries">
        <div class="adm-card-h">
            <div>
                <h2>Customer Inquiries <span class="adm-count" id="inqCount">(<?= count($inquiries) ?>)</span></h2>
                <p class="adm-card-sub">Messages submitted via the Contact Us page (Email &amp; SMS).</p>
            </div>
            <div class="adm-tools">
                <input type="search" id="inqSearch" placeholder="Search sender, email/phone, topic, or message..." aria-label="Search inquiries">
            </div>
        </div>

        <div class="adm-filter-bar" role="tablist" aria-label="Filter inquiries by channel">
            <button type="button" class="adm-pill active" data-inq-filter="all" role="tab" aria-selected="true">
                All <span><?= count($inquiries) ?></span>
            </button>
            <button type="button" class="adm-pill" data-inq-filter="email" role="tab" aria-selected="false">
                Email <span><?= $emailInqCount ?></span>
            </button>
            <button type="button" class="adm-pill" data-inq-filter="sms" role="tab" aria-selected="false">
                SMS <span><?= $smsInqCount ?></span>
            </button>
        </div>

        <div class="adm-table-wrap">
            <?php if ($dbError): ?>
                <div class="adm-empty">Unable to load customer inquiries. Please check the database connection.</div>
            <?php elseif (empty($inquiries)): ?>
                <div class="adm-empty">No customer inquiries yet. Messages sent from the Contact Us page will appear here.</div>
            <?php else: ?>
                <table id="inquiriesTable">
                    <thead>
                        <tr>
                            <th>Ref &amp; Channel</th>
                            <th>Sender</th>
                            <th>Topic &amp; Message</th>
                            <th>Received</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($inquiries as $inq):
                        $ch = ($inq['channel'] ?? 'email') === 'sms' ? 'sms' : 'email';
                        $ref = sprintf('INQ-%04d', (int)$inq['id']);
                        $searchVal = strtolower(
                            $ref . ' ' .
                            ($inq['sender_name'] ?? '') . ' ' .
                            ($inq['contact_value'] ?? '') . ' ' .
                            ($inq['topic'] ?? '') . ' ' .
                            ($inq['message'] ?? '')
                        );
                    ?>
                        <tr data-channel="<?= $ch ?>" data-search="<?= notifEsc($searchVal) ?>">
                            <td class="adm-nowrap">
                                <span class="adm-badge <?= $ch === 'email' ? 'admin' : 'user' ?>">
                                    <?= $ch === 'email' ? 'Email' : 'SMS' ?>
                                </span>
                                <span class="adm-sub"><?= notifEsc($ref) ?></span>
                            </td>
                            <td class="adm-nowrap">
                                <strong><?= notifEsc($inq['sender_name']) ?></strong>
                                <span class="adm-sub"><?= notifEsc($inq['contact_value']) ?></span>
                            </td>
                            <td class="adm-details">
                                <strong><?= notifEsc($inq['topic']) ?></strong>
                                <span class="adm-sub" style="white-space:pre-line;"><?= notifEsc($inq['message']) ?></span>
                            </td>
                            <td class="adm-count adm-nowrap" title="<?= notifEsc((string)$inq['created_at']) ?>">
                                <?php $inqTs = !empty($inq['created_at']) ? (int)strtotime((string)$inq['created_at']) : 0; ?>
                                <strong data-live-ts="<?= $inqTs ?>"><?= notifEsc(timeAgo((string)$inq['created_at'])) ?></strong>
                                <span class="adm-sub"><?= $inqTs ? notifEsc(date('M j, Y · g:i A', $inqTs)) : '' ?></span>
                            </td>
                            <td class="adm-nowrap">
                                <div class="adm-actions">
                                    <?php if ($ch === 'email'): ?>
                                        <a href="mailto:<?= rawurlencode((string)$inq['contact_value']) ?>?subject=<?= rawurlencode('Re: ' . (string)$inq['topic'] . ' (' . $ref . ')') ?>" class="adm-btn alt sm">Reply</a>
                                    <?php endif; ?>
                                    <form method="post" action="notification.php" onsubmit="return confirm('Delete inquiry <?= notifEsc($ref) ?>?');">
                                        <input type="hidden" name="csrf" value="<?= notifEsc($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="delete_inquiry">
                                        <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                                        <button type="submit" class="adm-btn red sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="adm-empty" id="noInqRows" style="display:none">No inquiries match your filter.</div>
            <?php endif; ?>
        </div>
    </section>

    <!-- System Alerts (Low stock + Recent orders) -->
    <section class="adm-card">
        <div class="adm-card-h">
            <h2>System Alerts <span class="adm-count">(<?= count($notifications) ?>)</span></h2>
        </div>
        <div class="adm-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Alert Title &amp; Description</th>
                        <th>Timestamp</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($dbError): ?>
                    <tr><td colspan="4" class="adm-empty">Unable to load notifications. Please check the database connection.</td></tr>
                    <?php elseif (empty($notifications)): ?>
                    <tr><td colspan="4" class="adm-empty">All clear. No important alerts right now.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($notifications as $note): ?>
                    <tr<?= $note['unread'] ? ' class="adm-unread"' : '' ?>>
                        <td>
                            <?php if ($note['type'] === 'danger'): ?>
                                <span class="adm-badge danger">Out of Stock</span>
                            <?php elseif ($note['type'] === 'warning'): ?>
                                <span class="adm-badge warning">Low Stock</span>
                            <?php else: ?>
                                <span class="adm-badge success">New Order</span>
                            <?php endif; ?>
                        </td>
                        <td class="adm-details">
                            <strong><?= notifEsc($note['title']) ?></strong>
                            <?php if ($note['unread']): ?><span class="adm-new">&#9679; NEW</span><?php endif; ?>
                            <span class="adm-sub"><?= notifEsc($note['message']) ?></span>
                        </td>
                        <td class="adm-count adm-nowrap">
                            <?php if (!empty($note['ts'])): ?>
                                <strong data-live-ts="<?= (int)$note['ts'] ?>"><?= notifEsc($note['time']) ?></strong>
                            <?php else: ?>
                                <?= notifEsc($note['time']) ?>
                            <?php endif; ?>
                        </td>
                        <td><a href="<?= notifEsc($note['link']) ?>" class="adm-btn alt sm">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<script>
(function () {
    var search = document.getElementById('inqSearch');
    var pills = document.querySelectorAll('[data-inq-filter]');
    var rows = document.querySelectorAll('#inquiriesTable tbody tr');
    var countEl = document.getElementById('inqCount');
    var emptyEl = document.getElementById('noInqRows');
    if (!rows.length) return;

    var activeCh = 'all';

    function apply() {
        var term = search ? search.value.trim().toLowerCase() : '';
        var shown = 0;
        rows.forEach(function (r) {
            var okCh = activeCh === 'all' || r.dataset.channel === activeCh;
            var okSearch = !term || (r.dataset.search || '').indexOf(term) !== -1;
            var ok = okCh && okSearch;
            r.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        if (countEl) countEl.textContent = '(' + shown + ' of ' + rows.length + ')';
        if (emptyEl) emptyEl.style.display = shown ? 'none' : 'block';
    }

    pills.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeCh = btn.dataset.inqFilter || 'all';
            pills.forEach(function (p) {
                var act = p === btn;
                p.classList.toggle('active', act);
                p.setAttribute('aria-selected', String(act));
            });
            apply();
        });
    });

    if (search) search.addEventListener('input', apply);
    apply();
})();
</script>

<?php require_once "footer.php"; ?>
