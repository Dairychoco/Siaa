<?php
date_default_timezone_set('Asia/Manila');
$pageTitle = "Notifications & Inquiries";
$activePage = "notifications";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "auth.php";
requireAdminGuard($pdo);
require_once __DIR__ . "/r88_notify_service.php";

const NOTIF_ORDER_DAYS  = 14;
const NOTIF_ORDER_LIMIT = 20;

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
if (!is_array($_SESSION['notif_read'] ?? null)) {
    $_SESSION['notif_read'] = [];
}
if (!is_array($_SESSION['notif_dismissed'] ?? null)) {
    $_SESSION['notif_dismissed'] = [];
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

// ----------------------------------------------------------
// Actions: View single alert (marks read & redirects), Dismiss/Delete alert, Delete inquiry
// ----------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string)($_POST['action'] ?? '');

    if ($act === 'view_alert' && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $key  = trim((string)($_POST['key'] ?? ''));
        $dest = trim((string)($_POST['dest'] ?? 'order.php'));
        if ($key !== '' && !in_array($key, $_SESSION['notif_read'], true)) {
            $_SESSION['notif_read'][] = $key;
        }
        $safeDest = in_array($dest, ['order.php', 'inventory.php'], true) ? $dest : 'notification.php';
        header("Location: " . $safeDest);
        exit;
    }

    if ($act === 'dismiss_alert' && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $key = trim((string)($_POST['key'] ?? ''));
        if ($key !== '') {
            if (!in_array($key, $_SESSION['notif_dismissed'], true)) {
                $_SESSION['notif_dismissed'][] = $key;
            }
            if (!in_array($key, $_SESSION['notif_read'], true)) {
                $_SESSION['notif_read'][] = $key;
            }
            $_SESSION['notif_flash'] = ['type' => 'ok', 'msg' => 'Notification removed.'];
        }
        header("Location: notification.php");
        exit;
    }

    $allowedInqStatuses = ['Received', 'Read', 'Accommodated'];
    $isAjaxInq = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if ($pdo && $act === 'update_inquiry_status') {
        $ok  = false;
        $msg = 'Invalid request. Please refresh and try again.';
        $newSt = trim((string)($_POST['inquiry_status'] ?? 'Received'));
        if (!in_array($newSt, $allowedInqStatuses, true)) $newSt = 'Received';

        if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            $updId = (int)($_POST['id'] ?? 0);
            if ($updId > 0) {
                try {
                    $pdo->prepare("UPDATE tbl_contact_messages SET inquiry_status = ?, status_updated_at = NOW() WHERE id = ?")
                        ->execute([$newSt, $updId]);
                    $nRes = r88NotifyInquiryEvent($pdo, $updId, 'status_updated');
                    $via  = strtoupper((string)($nRes['channel'] ?? 'email'));
                    $ok   = true;
                    $msg  = "Inquiry marked as '{$newSt}' — sender notified via {$via}.";
                } catch (PDOException $e) {
                    $msg = 'Unable to update inquiry status right now.';
                }
            }
        }
        if ($isAjaxInq) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            echo json_encode(['ok' => $ok, 'msg' => $msg, 'status' => $newSt]);
            exit;
        }
        $_SESSION['notif_flash'] = ['type' => $ok ? 'ok' : 'err', 'msg' => $msg];
        header("Location: notification.php#inquiries");
        exit;
    }

    if ($pdo && $act === 'delete_inquiry') {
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
$orderAlertCount = 0;
$stockAlertCount = 0;
$dbError = false;

$dismissedMap = array_flip($_SESSION['notif_dismissed']);

if ($pdo) {
    try {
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
            $qty = (int) $r['itemQuant'];
            $out = ($qty <= 0);
            $key = 'stock:' . (int) $r['id'] . ':' . ($out ? 'out' : 'low');
            if (isset($dismissedMap[$key])) continue;

            $stockAlertCount++;
            $notifications[] = [
                'key'      => $key,
                'category' => 'stock',
                'type'     => $out ? 'danger' : 'warning',
                'priority' => $out ? 0 : 1,
                'sort'     => 0,
                'title'    => $out ? 'Out of Stock' : 'Low Stock Alert',
                'headline' => (string) $r['itemName'],
                'sub'      => 'SKU: ' . (string) $r['itemNumber'] . ' · ' . ($out ? '0 units remaining' : $qty . ' unit' . ($qty === 1 ? '' : 's') . ' left'),
                'time'     => 'Needs restock',
                'ts'       => 0,
                'link'     => 'inventory.php',
            ];
        }

        // 2) Recent customer orders (cleanly separated from raw Notes dump)
        $stmt = $pdo->prepare(
            "SELECT id, orderID, orderName, orderDetails, `date`, orderTotal, paymentMethod, orderStatus
             FROM tbl_orderinfo
             WHERE `date` >= ?
             ORDER BY id DESC
             LIMIT " . (int) NOTIF_ORDER_LIMIT
        );
        $stmt->execute([date('Y-m-d', strtotime('-' . NOTIF_ORDER_DAYS . ' days'))]);

        foreach ($stmt->fetchAll() as $o) {
            $key = 'order:' . (int) $o['id'];
            if (isset($dismissedMap[$key])) continue;

            $ordTs = !empty($o['date']) ? (int)strtotime((string)$o['date']) : 0;
            $itemBlock = explode("\n\nNotes:", trim((string)$o['orderDetails']))[0];
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $itemBlock))));
            $firstItem = $lines ? preg_replace('/\s*@\s*PHP\s*[0-9,]+\.\d{2}/i', '', $lines[0]) : 'Material order';
            $extra = count($lines) > 1 ? ' (+' . (count($lines) - 1) . ' more)' : '';
            $amt = (float)($o['orderTotal'] ?? 0);
            $pay = trim((string)($o['paymentMethod'] ?? 'Cash on Delivery')) ?: 'Cash on Delivery';

            $orderAlertCount++;
            $notifications[] = [
                'key'      => $key,
                'category' => 'order',
                'type'     => 'success',
                'priority' => 2,
                'sort'     => (int) $o['id'],
                'title'    => 'New Order · ' . (string)$o['orderID'],
                'headline' => (string)$o['orderName'] . ' — ' . $firstItem . $extra,
                'sub'      => ($amt > 0 ? '₱' . number_format($amt, 2) . ' · ' : '') . $pay,
                'time'     => timeAgo((string) $o['date']),
                'ts'       => $ordTs,
                'link'     => 'order.php',
            ];
        }

        // 3) Customer Email & SMS Inquiries
        $inquiries = $pdo->query(
            "SELECT id, channel, sender_name, contact_value, topic, message, inquiry_status, created_at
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
        $_SESSION['notif_read'] = array_values(array_unique(array_merge($_SESSION['notif_read'], $currentKeys)));
    }
    header("Location: notification.php");
    exit;
}

$read = array_values(array_intersect($_SESSION['notif_read'], $currentKeys));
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
    <meta name="theme-color" content="#171b1e">
    <title><?= notifEsc($pageTitle) ?> · R88 Trading</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="homedbStyle.css?v=<?= (int) @filemtime(__DIR__ . '/homedbStyle.css') ?>">
</head>
<body class="adm-body">

<?php require_once "adm_nav.php"; ?>

<main class="adm">

    <div class="adm-top">
        <div>
            <span class="adm-kicker"><span class="adm-kicker-line"></span> R88 TRADING / INBOX &amp; ALERTS</span>
            <h1>Notifications &amp; Inquiries</h1>
            <p><?= $unreadCount > 0 ? $unreadCount . ' unread system alert' . ($unreadCount === 1 ? '' : 's') : 'All alerts read' ?> &middot; <?= count($inquiries) ?> customer inquiries (<?= $emailInqCount ?> Email, <?= $smsInqCount ?> SMS)</p>
        </div>
        <div class="adm-top-actions">
            <a href="#inquiries" class="adm-btn alt">Customer Inquiries (<?= count($inquiries) ?>)</a>
            <form method="POST" action="">
                <input type="hidden" name="csrf" value="<?= notifEsc($_SESSION['csrf']) ?>">
                <button type="submit" name="mark_read" class="adm-btn"<?= $unreadCount === 0 ? ' disabled' : '' ?>>Mark all alerts read</button>
            </form>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="adm-flash <?= notifEsc($flash['type']) ?>" role="alert"><?= notifEsc($flash['msg']) ?></div>
    <?php endif; ?>
    <div class="adm-flash ok" id="liveInqToast" role="status" style="display:none;"></div>

    <!-- System Alerts (Orders & Stock) -->
    <section class="adm-card" style="margin-bottom:24px;">
        <div class="adm-card-h">
            <div>
                <h2>System Alerts <span class="adm-count" id="alertCount">(<?= count($notifications) ?>)</span></h2>
                <p class="adm-card-sub">Viewing or deleting an alert automatically reduces the unread badge in the top bar.</p>
            </div>
        </div>

        <div class="adm-filter-bar" role="tablist" aria-label="Filter alerts by category">
            <button type="button" class="adm-pill active" data-alert-filter="all" role="tab" aria-selected="true">
                All Alerts <span><?= count($notifications) ?></span>
            </button>
            <button type="button" class="adm-pill" data-alert-filter="order" role="tab" aria-selected="false">
                New Orders <span><?= $orderAlertCount ?></span>
            </button>
            <button type="button" class="adm-pill" data-alert-filter="stock" role="tab" aria-selected="false">
                Stock Alerts <span><?= $stockAlertCount ?></span>
            </button>
        </div>

        <div class="adm-table-wrap">
            <?php if ($dbError): ?>
                <div class="adm-empty">Unable to load system alerts right now.</div>
            <?php elseif (empty($notifications)): ?>
                <div class="adm-empty">All clear — no active system alerts right now.</div>
            <?php else: ?>
                <table id="alertsTable">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Alert Details</th>
                            <th>Timestamp</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($notifications as $n): ?>
                        <tr class="<?= $n['unread'] ? 'adm-unread' : '' ?>" data-alert-cat="<?= notifEsc($n['category']) ?>">
                            <td class="adm-nowrap">
                                <span class="adm-badge <?= notifEsc($n['type']) ?>">
                                    <?= $n['category'] === 'order' ? 'Order' : ($n['type'] === 'danger' ? 'Out of Stock' : 'Low Stock') ?>
                                </span>
                            </td>
                            <td>
                                <strong>
                                    <?= notifEsc($n['title']) ?>
                                    <?php if ($n['unread']): ?><span class="adm-new-tag">&bull; NEW</span><?php endif; ?>
                                </strong>
                                <div class="adm-meta-line" style="color:#171b1e;"><?= notifEsc($n['headline']) ?></div>
                                <span class="adm-sub"><?= notifEsc($n['sub']) ?></span>
                            </td>
                            <td class="adm-nowrap">
                                <?php if (!empty($n['ts'])): ?>
                                    <strong data-live-ts="<?= (int)$n['ts'] ?>"><?= notifEsc($n['time']) ?></strong>
                                    <span class="adm-sub"><?= notifEsc(date('M j, Y · g:i A', (int)$n['ts'])) ?></span>
                                <?php else: ?>
                                    <span class="adm-sub"><?= notifEsc($n['time']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="adm-nowrap">
                                <div class="adm-actions">
                                    <form method="post" action="notification.php" style="margin:0;">
                                        <input type="hidden" name="csrf" value="<?= notifEsc($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="view_alert">
                                        <input type="hidden" name="key" value="<?= notifEsc($n['key']) ?>">
                                        <input type="hidden" name="dest" value="<?= notifEsc($n['link']) ?>">
                                        <button type="submit" class="adm-btn alt sm">View</button>
                                    </form>
                                    <form method="post" action="notification.php" style="margin:0;">
                                        <input type="hidden" name="csrf" value="<?= notifEsc($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="dismiss_alert">
                                        <input type="hidden" name="key" value="<?= notifEsc($n['key']) ?>">
                                        <button type="submit" class="adm-btn red sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="adm-empty" id="noAlertRows" style="display:none">No alerts in this category.</div>
            <?php endif; ?>
        </div>
    </section>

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
                            <th>Status</th>
                            <th>Received</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($inquiries as $inq):
                        $isSms = (($inq['channel'] ?? 'email') === 'sms');
                        $ref   = sprintf('INQ-%04d', (int)$inq['id']);
                        $ts    = !empty($inq['created_at']) ? (int)strtotime((string)$inq['created_at']) : 0;
                        $searchBlob = strtolower(
                            $ref . ' ' . ($inq['channel'] ?? '') . ' ' .
                            ($inq['sender_name'] ?? '') . ' ' . ($inq['contact_value'] ?? '') . ' ' .
                            ($inq['topic'] ?? '') . ' ' . ($inq['message'] ?? '')
                        );
                    ?>
                        <tr data-channel="<?= $isSms ? 'sms' : 'email' ?>" data-search="<?= notifEsc($searchBlob) ?>">
                            <td class="adm-nowrap">
                                <span class="adm-badge <?= $isSms ? 'warning' : 'admin' ?>"><?= $isSms ? 'SMS' : 'EMAIL' ?></span>
                                <span class="adm-sub"><?= notifEsc($ref) ?></span>
                            </td>
                            <td class="adm-nowrap">
                                <strong><?= notifEsc($inq['sender_name']) ?></strong>
                                <span class="adm-sub"><?= notifEsc($inq['contact_value']) ?></span>
                            </td>
                            <td>
                                <strong><?= notifEsc($inq['topic']) ?></strong>
                                <div class="adm-sub" style="white-space:normal;max-width:420px;"><?= notifEsc($inq['message']) ?></div>
                            </td>
                            <td class="adm-nowrap">
                                <?php $inqSt = trim((string)($inq['inquiry_status'] ?? 'Received')) ?: 'Received'; ?>
                                <form method="post" action="notification.php" class="adm-status-form" style="margin:0;">
                                    <input type="hidden" name="csrf" value="<?= notifEsc($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="action" value="update_inquiry_status">
                                    <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                                    <select name="inquiry_status" class="adm-status-select adm-inq-status" data-prev-status="<?= notifEsc($inqSt) ?>" aria-label="Status for <?= notifEsc($ref) ?>">
                                        <?php foreach (['Received', 'Read', 'Accommodated'] as $opt): ?>
                                            <option value="<?= notifEsc($opt) ?>"<?= $inqSt === $opt ? ' selected' : '' ?>><?= notifEsc($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="adm-status-saved" hidden>Notified</span>
                                </form>
                            </td>
                            <td class="adm-nowrap">
                                <strong data-live-ts="<?= $ts ?>"><?= notifEsc(timeAgo((string)$inq['created_at'])) ?></strong>
                                <span class="adm-sub"><?= $ts ? notifEsc(date('M j, Y · g:i A', $ts)) : '' ?></span>
                            </td>
                            <td class="adm-nowrap">
                                <form method="post" action="notification.php" onsubmit="return confirm('Delete inquiry <?= notifEsc($ref) ?>?');" style="margin:0;">
                                    <input type="hidden" name="csrf" value="<?= notifEsc($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="action" value="delete_inquiry">
                                    <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                                    <button type="submit" class="adm-btn red sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="adm-empty" id="noInqRows" style="display:none">No inquiries match your filter.</div>
            <?php endif; ?>
        </div>
    </section>

</main>

<script>
(function () {
    // Filter System Alerts
    var alertBtns = document.querySelectorAll('[data-alert-filter]');
    var alertRows = document.querySelectorAll('#alertsTable tbody tr');
    var alertCount = document.getElementById('alertCount');
    var noAlertRows = document.getElementById('noAlertRows');

    alertBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cat = btn.getAttribute('data-alert-filter') || 'all';
            alertBtns.forEach(function (b) {
                var act = b === btn;
                b.classList.toggle('active', act);
                b.setAttribute('aria-selected', String(act));
            });
            var shown = 0;
            alertRows.forEach(function (tr) {
                var ok = cat === 'all' || tr.getAttribute('data-alert-cat') === cat;
                tr.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });
            if (alertCount) alertCount.textContent = '(' + shown + ')';
            if (noAlertRows) noAlertRows.style.display = shown === 0 ? '' : 'none';
        });
    });

    // Filter Customer Inquiries
    var inqSearch = document.getElementById('inqSearch');
    var inqBtns = document.querySelectorAll('[data-inq-filter]');
    var inqRows = document.querySelectorAll('#inquiriesTable tbody tr');
    var inqCount = document.getElementById('inqCount');
    var noInqRows = document.getElementById('noInqRows');
    var activeChannel = 'all';

    function filterInqs() {
        var q = inqSearch ? inqSearch.value.trim().toLowerCase() : '';
        var shown = 0;
        inqRows.forEach(function (tr) {
            var ch = tr.getAttribute('data-channel') || 'email';
            var hay = tr.getAttribute('data-search') || '';
            var ok = (activeChannel === 'all' || ch === activeChannel) && (!q || hay.indexOf(q) !== -1);
            tr.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        if (inqCount) inqCount.textContent = '(' + shown + ')';
        if (noInqRows) noInqRows.style.display = shown === 0 ? '' : 'none';
    }

    inqBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeChannel = btn.getAttribute('data-inq-filter') || 'all';
            inqBtns.forEach(function (b) {
                var act = b === btn;
                b.classList.toggle('active', act);
                b.setAttribute('aria-selected', String(act));
            });
            filterInqs();
        });
    });
    if (inqSearch) inqSearch.addEventListener('input', filterInqs);

    // Live AJAX Inquiry Status update (auto-notifies sender via Email/SMS)
    var inqToast = document.getElementById('liveInqToast');
    function showInqToast(msg, isErr) {
        if (!inqToast) return;
        inqToast.className = 'adm-flash ' + (isErr ? 'err' : 'ok');
        inqToast.textContent = msg;
        inqToast.style.display = 'block';
        clearTimeout(inqToast._t);
        inqToast._t = setTimeout(function () { inqToast.style.display = 'none'; }, 3800);
    }

    document.querySelectorAll('.adm-inq-status').forEach(function (sel) {
        sel.addEventListener('change', async function () {
            var form = sel.closest('form');
            var savedBadge = form ? form.querySelector('.adm-status-saved') : null;
            var prev = sel.getAttribute('data-prev-status') || 'Received';
            var next = sel.value;
            var fd = new FormData(form);
            fd.set('inquiry_status', next);
            sel.disabled = true;
            try {
                var res = await fetch('notification.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: fd
                });
                var data = await res.json();
                if (data && data.ok) {
                    sel.setAttribute('data-prev-status', data.status);
                    showInqToast(data.msg, false);
                    if (savedBadge) {
                        savedBadge.hidden = false;
                        setTimeout(function () { savedBadge.hidden = true; }, 2200);
                    }
                } else {
                    sel.value = prev;
                    showInqToast((data && data.msg) || 'Unable to update inquiry status.', true);
                }
            } catch (e) {
                sel.value = prev;
                showInqToast('Connection error — please refresh and try again.', true);
            } finally {
                sel.disabled = false;
            }
        });
    });
})();
</script>

<?php include "footer.php"; ?>
</body>
</html>
