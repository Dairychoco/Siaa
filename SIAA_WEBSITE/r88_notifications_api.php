<?php
date_default_timezone_set('Asia/Manila');
session_start();
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (empty($_SESSION['user_id']) || !$pdo) {
    echo json_encode([
        'ok'           => false,
        'orders'       => [],
        'inquiries'    => [],
        'unread'       => 0,
        'ordersUnread' => 0,
        'totalUnits'   => 0,
        'inquiryCount' => 0,
        'statusCounts' => [
            'Order Received' => 0,
            'Processing'     => 0,
            'To Receive'     => 0,
            'Completed'      => 0,
        ],
    ]);
    exit;
}

function normalizeCustomerStatus(string $raw): string {
    $s = trim($raw);
    if ($s === 'Ready for Delivery' || $s === 'To Receive') return 'To Receive';
    if ($s === 'Processing') return 'Processing';
    if ($s === 'Completed') return 'Completed';
    return 'Order Received';
}

$email = trim((string)($_SESSION['email'] ?? ''));
if ($email === '') {
    try {
        $st = $pdo->prepare("SELECT email FROM users WHERE id = ?");
        $st->execute([(int)$_SESSION['user_id']]);
        $email = trim((string)($st->fetchColumn() ?: ''));
        if ($email !== '') $_SESSION['email'] = $email;
    } catch (PDOException $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'mark_seen') {
        $_SESSION['cust_notif_seen_ts'] = time();
        echo json_encode(['ok' => true, 'unread' => 0]);
        exit;
    }
    if ($action === 'mark_orders_seen') {
        $_SESSION['cust_orders_seen_ts'] = time();
        echo json_encode(['ok' => true, 'ordersUnread' => 0]);
        exit;
    }
}

$seenTs       = (int)($_SESSION['cust_notif_seen_ts'] ?? 0);
$ordersSeenTs = (int)($_SESSION['cust_orders_seen_ts'] ?? 0);
$orders       = [];
$inquiries    = [];
$unread       = 0;
$ordersUnread = 0;
$totalUnits   = 0;
$statusCounts = [
    'Order Received' => 0,
    'Processing'     => 0,
    'To Receive'     => 0,
    'Completed'      => 0,
];

if ($email !== '') {
    try {
        $oStmt = $pdo->prepare(
            "SELECT id, orderID, orderDetails, `date`, orderStatus, paymentMethod, orderTotal, statusUpdatedAt
             FROM tbl_orderinfo
             WHERE LOWER(email) = LOWER(?)
             ORDER BY id DESC
             LIMIT 30"
        );
        $oStmt->execute([$email]);
        foreach ($oStmt->fetchAll() as $row) {
            $createdTs  = !empty($row['date']) ? (int)strtotime((string)$row['date']) : 0;
            $updatedTs  = !empty($row['statusUpdatedAt']) ? (int)strtotime((string)$row['statusUpdatedAt']) : 0;
            $activityTs = max($createdTs, $updatedTs);

            $rawDetails = trim((string)$row['orderDetails']);
            $itemBlock  = explode("\n\nNotes:", $rawDetails)[0];
            $lines      = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $itemBlock))));
            $first      = $lines ? $lines[0] : 'Material order';
            $extra      = count($lines) > 1 ? ' (+' . (count($lines) - 1) . ' more)' : '';

            if (preg_match_all('/^(\d+)\s*x\s+/im', $itemBlock, $qm)) {
                foreach ($qm[1] as $q) $totalUnits += (int)$q;
            }

            $status = normalizeCustomerStatus((string)($row['orderStatus'] ?? 'Order Received'));
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            }

            $paymentMethod = trim((string)($row['paymentMethod'] ?? 'Cash on Delivery')) ?: 'Cash on Delivery';
            $total         = (float)($row['orderTotal'] ?? 0);

            $isNewNotif = $activityTs > $seenTs;
            if ($isNewNotif) $unread++;

            $isNewOrderView = $activityTs > $ordersSeenTs;
            if ($isNewOrderView) $ordersUnread++;

            $orders[] = [
                'id'            => (int)$row['id'],
                'orderID'       => (string)$row['orderID'],
                'summary'       => $first . $extra,
                'itemCount'     => max(1, count($lines)),
                'status'        => $status,
                'paymentMethod' => $paymentMethod,
                'total'         => $total,
                'totalLabel'    => $total > 0 ? '₱' . number_format($total, 2) : 'Quote on review',
                'ts'            => $activityTs,
                'createdTs'     => $createdTs,
                'dateLabel'     => $activityTs ? date('M j, Y · g:i A', $activityTs) : '',
                'unread'        => $isNewNotif,
            ];
        }
    } catch (PDOException $e) {}

    try {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        $iStmt = $pdo->prepare(
            "SELECT id, channel, topic, message, created_at
             FROM tbl_contact_messages
             WHERE user_id = ? OR LOWER(contact_value) = LOWER(?)
             ORDER BY id DESC
             LIMIT 10"
        );
        $iStmt->execute([$uid, $email]);
        foreach ($iStmt->fetchAll() as $row) {
            $ts    = !empty($row['created_at']) ? (int)strtotime((string)$row['created_at']) : 0;
            $isNew = $ts > $seenTs;
            if ($isNew) $unread++;
            $inquiries[] = [
                'ref'       => sprintf('INQ-%04d', (int)$row['id']),
                'channel'   => ($row['channel'] ?? 'email') === 'sms' ? 'SMS' : 'Email',
                'topic'     => (string)$row['topic'],
                'preview'   => mb_strimwidth((string)$row['message'], 0, 90, '…'),
                'ts'        => $ts,
                'dateLabel' => $ts ? date('M j, Y · g:i A', $ts) : '',
                'shortDate' => $ts ? date('M j, Y', $ts) : '',
                'unread'    => $isNew,
            ];
        }
    } catch (PDOException $e) {}
}

echo json_encode([
    'ok'           => true,
    'serverTs'     => time(),
    'unread'       => $unread,
    'ordersUnread' => $ordersUnread,
    'totalUnits'   => $totalUnits,
    'inquiryCount' => count($inquiries),
    'statusCounts' => $statusCounts,
    'orders'       => $orders,
    'inquiries'    => $inquiries,
]);
