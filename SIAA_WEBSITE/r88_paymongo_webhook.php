<?php
/**
 * R88 Trading — PayMongo Webhook Receiver
 * Configure in PayMongo Dashboard -> Developers -> Webhooks:
 *   URL:    https://r88-website-production.up.railway.app/r88_paymongo_webhook.php
 *   Events: checkout_session.payment.paid
 */
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/r88_paymongo.php';
require_once __DIR__ . '/r88_notify_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$rawBody   = file_get_contents('php://input') ?: '';
$sigHeader = (string)($_SERVER['HTTP_PAYMONGO_SIGNATURE'] ?? '');

if (!r88PaymongoVerifyWebhook($rawBody, $sigHeader)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Invalid webhook signature']);
    exit;
}

$event = json_decode($rawBody, true);
if (!is_array($event)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

$eventType = (string)($event['data']['attributes']['type'] ?? '');
$resource  = $event['data']['attributes']['data'] ?? [];
$sessionId = (string)($resource['id'] ?? '');
$refNo     = (string)($resource['attributes']['reference_number'] ?? '');

if ($eventType === 'checkout_session.payment.paid' && $pdo && ($sessionId !== '' || $refNo !== '')) {
    try {
        $stmt = $pdo->prepare(
            "SELECT id, paymentMethod, paymentStatus FROM tbl_orderinfo
             WHERE (paymongo_session_id = ? AND ? <> '') OR orderID = ?
             LIMIT 1"
        );
        $stmt->execute([$sessionId, $sessionId, $refNo]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($order && stripos((string)$order['paymentStatus'], 'Paid') !== 0) {
            $newPayStatus = 'Paid (' . $order['paymentMethod'] . ' · Verified)';
            $pdo->prepare("UPDATE tbl_orderinfo SET paymentStatus = ? WHERE id = ?")
                ->execute([$newPayStatus, (int)$order['id']]);
            r88NotifyOrderEvent($pdo, (int)$order['id'], 'placed');
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Database error']);
        exit;
    }
}

http_response_code(200);
echo json_encode(['ok' => true, 'event' => $eventType]);
