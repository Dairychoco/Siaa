<?php
$pageTitle = "System Notifications";
$activePage = "notifications";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "db.php"; // provides $pdo (PDO instance, or null if the connection failed)

// ----------------------------------------------------------
// Settings: what counts as "important"
// ----------------------------------------------------------
const NOTIF_ORDER_DAYS  = 14; // new orders from the last X days
const NOTIF_ORDER_LIMIT = 20; // show at most this many orders
// Stock levels follow inventory.php: > 20 In Stock, 1-20 Low Stock, 0 Out of Stock

function timeAgo(string $value): string {
    $t = strtotime($value);
    if (!$t) return $value;
    // The orders table may store only a date (00:00:00), so "today" is enough
    if (date('H:i:s', $t) === '00:00:00') {
        $days = (int) floor((strtotime(date('Y-m-d')) - $t) / 86400);
        if ($days <= 0) return "Today";
        if ($days === 1) return "Yesterday";
        return "$days days ago";
    }
    $diff = time() - $t;
    if ($diff < 60)     return "Just now";
    if ($diff < 3600)   return floor($diff / 60) . " minutes ago";
    if ($diff < 86400)  return floor($diff / 3600) . " hours ago";
    if ($diff < 172800) return "Yesterday";
    return floor($diff / 86400) . " days ago";
}

function shorten(string $s, int $max): string {
    $s = trim(preg_replace('/\s+/', ' ', $s));
    return mb_strlen($s) > $max ? mb_substr($s, 0, $max - 1) . '…' : $s;
}

// ----------------------------------------------------------
// Build the notification list from the database
// ----------------------------------------------------------
$notifications = [];
$dbError = false;

if ($pdo) {
    try {
        // 1) Out of stock / low stock items (most urgent)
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

        // 2) New customer orders
        $stmt = $pdo->prepare(
            "SELECT id, orderID, orderName, orderDetails, `date`
             FROM tbl_orderinfo
             WHERE `date` >= ?
             ORDER BY id DESC
             LIMIT " . (int) NOTIF_ORDER_LIMIT
        );
        $stmt->execute([date('Y-m-d', strtotime('-' . NOTIF_ORDER_DAYS . ' days'))]);

        foreach ($stmt->fetchAll() as $o) {
            $notifications[] = [
                'key'      => 'order:' . (int) $o['id'],
                'type'     => 'success',
                'priority' => 2,
                'sort'     => (int) $o['id'],
                'title'    => 'New Order Received',
                'message'  => (string) $o['orderName'] . ' placed order ' . (string) $o['orderID']
                              . ': ' . shorten((string) $o['orderDetails'], 120),
                'time'     => timeAgo((string) $o['date']),
                'link'     => 'order.php',
            ];
        }
    } catch (PDOException $e) {
        $dbError = true;
    }
} else {
    $dbError = true;
}

// ----------------------------------------------------------
// "Mark all as read" (remembered for this login session)
// ----------------------------------------------------------
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$currentKeys = array_column($notifications, 'key');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    if (hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $_SESSION['notif_read'] = $currentKeys;
    }
    header("Location: notification.php"); // Post/Redirect/Get
    exit;
}

// Forget read-keys that no longer exist (e.g. an item that was restocked)
$read = array_values(array_intersect($_SESSION['notif_read'] ?? [], $currentKeys));
foreach ($notifications as &$n) {
    $n['unread'] = !in_array($n['key'], $read, true);
}
unset($n);

// Unread first, then most urgent, then newest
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
    <title><?php echo htmlspecialchars($pageTitle); ?> - R88 TRADING</title>
    <link rel="stylesheet" href="homedbStyle.css?v=<?php echo (int) @filemtime(__DIR__ . '/homedbStyle.css'); ?>">
</head>
<body class="adm-body">

<?php require_once "adm_nav.php"; ?>

<main class="adm">

    <div class="adm-top">
        <div>
            <h1>System Notifications</h1>
            <p><?php echo $unreadCount > 0 ? $unreadCount . ' unread' : 'All caught up'; ?></p>
        </div>
        <div class="adm-top-actions">
            <form method="POST" action="">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf']); ?>">
                <button type="submit" name="mark_read" class="adm-btn"<?php echo $unreadCount === 0 ? ' disabled' : ''; ?>>Mark all as read</button>
            </form>
        </div>
    </div>

    <section class="adm-card">
        <div class="adm-card-h"><h2>Alerts <span class="adm-count">(<?php echo count($notifications); ?>)</span></h2></div>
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
                    <tr><td colspan="4" class="adm-empty">All clear. No important notifications right now.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($notifications as $note): ?>
                    <tr<?php echo $note['unread'] ? ' class="adm-unread"' : ''; ?>>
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
                            <strong><?php echo htmlspecialchars($note['title']); ?></strong>
                            <?php if ($note['unread']): ?><span class="adm-new">&#9679; NEW</span><?php endif; ?>
                            <span class="adm-sub"><?php echo htmlspecialchars($note['message']); ?></span>
                        </td>
                        <td class="adm-count adm-nowrap"><?php echo htmlspecialchars($note['time']); ?></td>
                        <td><a href="<?php echo htmlspecialchars($note['link']); ?>" class="adm-btn alt">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<?php require_once "footer.php"; ?>