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
    if ($action === 'submit_rating') {
        $csrfPosted = (string)($_POST['csrf'] ?? '');
        if (!empty($_SESSION['csrf']) && !hash_equals($_SESSION['csrf'], $csrfPosted)) {
            echo json_encode(['ok' => false, 'msg' => 'Session expired. Please refresh and try again.']);
            exit;
        }
        $lastRateTs = (int)($_SESSION['last_rate_ts'] ?? 0);
        if ($lastRateTs > 0 && (time() - $lastRateTs) < 10) {
            echo json_encode(['ok' => false, 'msg' => 'Please wait a few seconds before submitting another rating.']);
            exit;
        }
        $ordId  = (int)($_POST['order_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $review = trim((string)($_POST['review'] ?? ''));
        if (mb_strlen($review) > 400) {
            $review = mb_substr($review, 0, 400);
        }
        if ($ordId < 1 || $rating < 1 || $rating > 5) {
            echo json_encode(['ok' => false, 'msg' => 'Please select a star rating from 1 to 5.']);
            exit;
        }
        try {
            $chk = $pdo->prepare("SELECT id, orderID, orderName, email, orderStatus FROM tbl_orderinfo WHERE id = ? LIMIT 1");
            $chk->execute([$ordId]);
            $ordRow = $chk->fetch();
            if (!$ordRow || strcasecmp(trim((string)$ordRow['email']), $email) !== 0) {
                echo json_encode(['ok' => false, 'msg' => 'Order not found for your account.']);
                exit;
            }
            if (normalizeCustomerStatus((string)$ordRow['orderStatus']) !== 'Completed') {
                echo json_encode(['ok' => false, 'msg' => 'You can rate an order once it is Completed.']);
                exit;
            }
            $up = $pdo->prepare(
                "INSERT INTO tbl_order_ratings (order_id, order_code, user_id, customer_email, customer_name, rating, review)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE rating = VALUES(rating), review = VALUES(review), updated_at = CURRENT_TIMESTAMP"
            );
            $up->execute([
                (int)$ordRow['id'],
                (string)$ordRow['orderID'],
                (int)$_SESSION['user_id'],
                (string)$ordRow['email'],
                (string)$ordRow['orderName'],
                $rating,
                $review,
            ]);
            $_SESSION['last_rate_ts'] = time();
            echo json_encode(['ok' => true, 'msg' => 'Thank you for rating your order!', 'rating' => $rating, 'review' => $review]);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'msg' => 'Unable to save rating right now.']);
        }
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
            "SELECT o.id, o.orderID, o.orderDetails, o.`date`, o.orderStatus, o.paymentMethod, o.orderTotal, o.statusUpdatedAt, o.trackToken,
                    r.rating AS userRating, r.review AS userReview
             FROM tbl_orderinfo o
             LEFT JOIN tbl_order_ratings r ON r.order_id = o.id
             WHERE LOWER(o.email) = LOWER(?)
             ORDER BY o.id DESC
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

            $tTok = trim((string)($row['trackToken'] ?? ''));
            if ($tTok === '') {
                $tTok = bin2hex(random_bytes(8));
                try {
                    $pdo->prepare("UPDATE tbl_orderinfo SET trackToken = ? WHERE id = ?")->execute([$tTok, (int)$row['id']]);
                } catch (PDOException $e) {}
            }
            $trackUrl = 'r88_track.php?order=' . rawurlencode((string)$row['orderID']) . '&token=' . rawurlencode($tTok);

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
                'rating'        => (int)($row['userRating'] ?? 0),
                'review'        => (string)($row['userReview'] ?? ''),
                'trackUrl'      => $trackUrl,
            ];
        }
    } catch (PDOException $e) {}

    try {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        $iStmt = $pdo->prepare(
            "SELECT id, channel, topic, message, inquiry_status, created_at, status_updated_at
             FROM tbl_contact_messages
             WHERE user_id = ? OR LOWER(contact_value) = LOWER(?)
             ORDER BY id DESC
             LIMIT 10"
        );
        $iStmt->execute([$uid, $email]);
        foreach ($iStmt->fetchAll() as $row) {
            $cTs   = !empty($row['created_at']) ? (int)strtotime((string)$row['created_at']) : 0;
            $uTs   = !empty($row['status_updated_at']) ? (int)strtotime((string)$row['status_updated_at']) : 0;
            $ts    = max($cTs, $uTs);
            $isNew = $ts > $seenTs;
            if ($isNew) $unread++;
            $inquiries[] = [
                'ref'       => sprintf('INQ-%04d', (int)$row['id']),
                'channel'   => ($row['channel'] ?? 'email') === 'sms' ? 'SMS' : 'Email',
                'topic'     => (string)$row['topic'],
                'preview'   => mb_strimwidth((string)$row['message'], 0, 90, '…'),
                'status'    => trim((string)($row['inquiry_status'] ?? 'Received')) ?: 'Received',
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
