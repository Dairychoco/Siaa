<?php
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/r88_notify_config.php';

function r88BaseUrl(): string {
    if (R88_PUBLIC_BASE_URL !== '') {
        return rtrim(R88_PUBLIC_BASE_URL, '/');
    }
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/SIAA_WEBSITE/index.php')), '/');
    return $scheme . '://' . $host . $dir;
}

function r88OrderTrackUrl(string $orderID, string $trackToken): string {
    return r88BaseUrl() . '/r88_track.php?order=' . rawurlencode($orderID) . '&token=' . rawurlencode($trackToken);
}

function r88CallRailway(string $endpoint, array $payload): array {
    $base = rtrim(R88_RAILWAY_NOTIFY_URL, '/');
    if ($base === '') {
        return ['ok' => false, 'mode' => 'local_fallback', 'error' => 'RAILWAY_NOTIFY_URL not configured'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'mode' => 'local_fallback', 'error' => 'PHP cURL extension unavailable'];
    }

    $url = $base . '/' . ltrim($endpoint, '/');
    $ch  = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . R88_RAILWAY_API_SECRET,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
    ]);
    $raw  = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $code < 200 || $code >= 300) {
        return ['ok' => false, 'mode' => 'railway_error', 'http' => $code, 'error' => $err ?: ('HTTP ' . $code)];
    }
    $decoded = json_decode($raw, true);
    return ['ok' => true, 'mode' => 'railway', 'response' => $decoded];
}

function r88SendVerificationCode(PDO $pdo, int $userId, string $channel, string $destination, string $username, string $purpose = 'profile_update'): array {
    $channel = ($channel === 'sms') ? 'sms' : 'email';
    $code    = (string)random_int(100000, 999999);
    $hash    = password_hash($code, PASSWORD_DEFAULT);
    $expStr  = date('Y-m-d H:i:s', time() + 600); // 10 minutes
    $nowFmt  = date('M j, Y') . ' | ' . date('g:i A') . ' PHT';

    $pdo->prepare(
        "INSERT INTO tbl_verification_codes (user_id, channel, destination, code_hash, purpose, expires_at)
         VALUES (?, ?, ?, ?, ?, ?)"
    )->execute([$userId, $channel, $destination, $hash, $purpose, $expStr]);

    $subject = 'R88 Trading Verification Code: ' . $code;
    $body    = "Hi {$username}, your R88 Trading verification code is {$code}. It expires in 10 minutes. Requested at {$nowFmt}.";

    $res = r88CallRailway('/api/verify-code', [
        'channel'     => $channel,
        'to'          => $destination,
        'username'    => $username,
        'code'        => $code,
        'subject'     => $subject,
        'message'     => $body,
        'timestamp'   => $nowFmt,
        'purpose'     => $purpose,
    ]);

    $railwayDelivered = !empty($res['ok']) && !empty($res['response']['delivered']);
    $providerStatus   = $railwayDelivered ? ('railway_' . ($res['response']['provider'] ?? 'sent')) : (!empty($res['ok']) ? 'railway_unconfigured' : 'local_logged');
    if (!$railwayDelivered && $channel === 'email') {
        $headers = "From: R88 Trading <no-reply@r88trading.local>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        if (@mail($destination, $subject, $body, $headers)) {
            $providerStatus = 'php_mail_sent';
        }
    }

    try {
        $pdo->prepare(
            "INSERT INTO tbl_notification_dispatch (order_id, channel, recipient, subject, body, tracker_url, provider_status)
             VALUES (NULL, ?, ?, ?, ?, NULL, ?)"
        )->execute([$channel, $destination, $subject, $body, $providerStatus]);
    } catch (PDOException $e) {}

    $out = [
        'ok'        => true,
        'delivered' => $railwayDelivered,
        'channel'   => $channel,
        'provider'  => $providerStatus,
        'sentAt'    => $nowFmt,
    ];
    // Until Resend/SMTP/Semaphore credentials are added on Railway, expose the code so testing still works
    if (!$railwayDelivered) {
        $out['demoCode'] = $code;
    }
    return $out;
}

function r88VerifyCode(PDO $pdo, int $userId, string $code, string $purpose = 'profile_update'): bool {
    $code = preg_replace('/\D+/', '', trim($code));
    if (strlen($code) !== 6) return false;

    $stmt = $pdo->prepare(
        "SELECT id, code_hash
         FROM tbl_verification_codes
         WHERE user_id = ? AND purpose = ? AND used_at IS NULL AND expires_at >= NOW()
         ORDER BY id DESC
         LIMIT 3"
    );
    $stmt->execute([$userId, $purpose]);
    foreach ($stmt->fetchAll() as $row) {
        if (password_verify($code, (string)$row['code_hash'])) {
            $pdo->prepare("UPDATE tbl_verification_codes SET used_at = NOW() WHERE id = ?")
                ->execute([(int)$row['id']]);
            return true;
        }
    }
    return false;
}

function r88AdminSmsNumber(PDO $pdo): string {
    $envPhone = trim((string)(getenv('R88_ADMIN_PHONE') ?: ''));
    if ($envPhone !== '') {
        return preg_replace('/\D+/', '', $envPhone);
    }
    try {
        $st = $pdo->query("SELECT phone FROM users WHERE role = 'admin' AND phone IS NOT NULL AND TRIM(phone) <> '' ORDER BY id ASC LIMIT 1");
        $admPhone = trim((string)$st->fetchColumn());
        if ($admPhone !== '') {
            return preg_replace('/\D+/', '', $admPhone);
        }
    } catch (PDOException $e) {}
    return '09209470691';
}

function r88NotifyOrderEvent(PDO $pdo, int $orderDbId, string $eventType = 'placed'): array {
    $stmt = $pdo->prepare(
        "SELECT id, orderID, orderName, email, orderDetails, `date`, orderStatus, paymentMethod, orderTotal, notifyChannel, contactPhone, trackToken
         FROM tbl_orderinfo
         WHERE id = ?
         LIMIT 1"
    );
    $stmt->execute([$orderDbId]);
    $ord = $stmt->fetch();
    if (!$ord) {
        return ['ok' => false, 'error' => 'Order not found'];
    }

    $token = trim((string)($ord['trackToken'] ?? ''));
    if ($token === '') {
        $token = bin2hex(random_bytes(8));
        $pdo->prepare("UPDATE tbl_orderinfo SET trackToken = ? WHERE id = ?")->execute([$token, $orderDbId]);
    }

    $channel   = (($ord['notifyChannel'] ?? 'email') === 'sms') ? 'sms' : 'email';
    $phone     = trim((string)($ord['contactPhone'] ?? ''));
    $email     = trim((string)($ord['email'] ?? ''));
    $recipient = ($channel === 'sms' && $phone !== '') ? $phone : $email;
    if ($channel === 'sms' && $phone === '') {
        $channel = 'email';
    }

    $statusRaw = trim((string)($ord['orderStatus'] ?? 'Order Received')) ?: 'Order Received';
    $statusLbl = $statusRaw === 'Ready for Delivery' ? 'To Receive' : ($statusRaw === 'Order Received' ? 'To Confirm' : $statusRaw);
    $total     = (float)($ord['orderTotal'] ?? 0);
    $totalStr  = $total > 0 ? 'PHP ' . number_format($total, 2) : 'Quote on review';
    $payMethod = trim((string)($ord['paymentMethod'] ?? 'Cash on Delivery')) ?: 'Cash on Delivery';

    $rawDet    = trim((string)$ord['orderDetails']);
    $itemBlock = explode("\n\nNotes:", $rawDet)[0];
    $lines     = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $itemBlock))));
    $structuredItems = [];
    $cleanItemNames  = [];
    foreach ($lines as $ln) {
        if (preg_match('/^(\d+)\s*x\s*(.+?)(?:\s*\(SKU\s+([^)]+)\))?(?:\s*@\s*PHP\s*([0-9,]+\.\d{2}))?$/i', $ln, $lm)) {
            $q = (int)$lm[1];
            $n = trim($lm[2]);
            $s = isset($lm[3]) ? trim($lm[3]) : '';
            $p = isset($lm[4]) ? 'PHP ' . trim($lm[4]) : '';
            $structuredItems[] = ['qty' => $q, 'name' => $n, 'sku' => $s, 'price' => $p];
            $cleanItemNames[]  = "{$q}x {$n}";
        } else {
            $structuredItems[] = ['qty' => 1, 'name' => $ln, 'sku' => '', 'price' => ''];
            $cleanItemNames[]  = $ln;
        }
    }
    $summary = $cleanItemNames
        ? $cleanItemNames[0] . (count($cleanItemNames) > 1 ? ' (+' . (count($cleanItemNames) - 1) . ' more)' : '')
        : 'Material order';

    $address = '';
    if (preg_match('/Address:\s*([^|\r\n]+)/i', $rawDet, $am)) {
        $address = trim($am[1]);
    }
    $remarks = '';
    if (preg_match('/Remarks:\s*([^|\r\n]+)/i', $rawDet, $rm)) {
        $remarks = trim($rm[1]);
    }

    $trackUrl  = r88OrderTrackUrl((string)$ord['orderID'], $token);
    $nowFmt    = date('M j, Y') . ' | ' . date('g:i A') . ' PHT';

    if ($channel === 'sms') {
        $smsHead = $eventType === 'status_updated'
            ? "R88 Trading | Order {$ord['orderID']} ({$statusLbl})"
            : "R88 Trading | Order Confirmed: {$ord['orderID']}";
        $subject = $smsHead;
        $body    = "{$smsHead}\nItems: " . implode(', ', $cleanItemNames)
                 . "\nTotal: {$totalStr} ({$payMethod})"
                 . ($address !== '' ? "\nAddress: {$address}" : '')
                 . "\nTime: {$nowFmt}\nTrack: {$trackUrl}";
    } elseif ($eventType === 'status_updated') {
        $subject = "[R88 Trading] Order {$ord['orderID']} — Status: {$statusLbl}";
        $body    = "Hi {$ord['orderName']},\n\nYour R88 Trading order {$ord['orderID']} is now {$statusLbl}.\n"
                 . "Items: " . implode(', ', $cleanItemNames) . "\n"
                 . "Total: {$totalStr} ({$payMethod})\n"
                 . ($address !== '' ? "Delivery Address: {$address}\n" : '')
                 . "Updated: {$nowFmt}\n"
                 . "Track live: {$trackUrl}";
    } else {
        $subject = "[R88 Trading] Order Confirmation — {$ord['orderID']}";
        $body    = "Hi {$ord['orderName']},\n\nThank you for ordering from R88 Trading!\n"
                 . "Order ID: {$ord['orderID']} ({$statusLbl})\n"
                 . "Items: " . implode(', ', $cleanItemNames) . "\n"
                 . "Total: {$totalStr} ({$payMethod})\n"
                 . ($address !== '' ? "Delivery Address: {$address}\n" : '')
                 . "Placed: {$nowFmt}\n"
                 . "Track live: {$trackUrl}";
    }

    $res = r88CallRailway('/api/notify', [
        'event'       => $eventType,
        'channel'     => $channel,
        'to'          => $recipient,
        'orderID'     => (string)$ord['orderID'],
        'customer'    => (string)$ord['orderName'],
        'phone'       => $phone,
        'status'      => $statusLbl,
        'summary'     => $summary,
        'items'       => $structuredItems,
        'total'       => $totalStr,
        'payment'     => $payMethod,
        'address'     => $address,
        'remarks'     => $remarks,
        'trackerUrl'  => $trackUrl,
        'timestamp'   => $nowFmt,
        'subject'     => $subject,
        'message'     => $body,
    ]);

    $providerStatus = $res['ok'] ? 'railway_sent' : 'local_logged';
    if (!$res['ok'] && $channel === 'email' && $recipient !== '') {
        $headers = "From: R88 Trading <no-reply@r88trading.local>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        if (@mail($recipient, $subject, $body, $headers)) {
            $providerStatus = 'php_mail_sent';
        }
    }

    try {
        $pdo->prepare(
            "INSERT INTO tbl_notification_dispatch (order_id, channel, recipient, subject, body, tracker_url, provider_status)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        )->execute([$orderDbId, $channel, $recipient, $subject, $body, $trackUrl, $providerStatus]);
    } catch (PDOException $e) {}

    // Dual-end SMS: also send order alert to R88 Trading receiver mobile number when an SMS order is placed
    if ($channel === 'sms' && $eventType === 'placed') {
        $adminPhone = r88AdminSmsNumber($pdo);
        if ($adminPhone !== '' && $adminPhone !== preg_replace('/\D+/', '', $recipient)) {
            $admSubject = "R88 Admin | New Order {$ord['orderID']}";
            $admBody    = "{$admSubject}\nCustomer: {$ord['orderName']} ({$recipient})\n"
                        . "Items: " . implode(', ', $cleanItemNames) . "\n"
                        . "Total: {$totalStr} ({$payMethod})\n"
                        . ($address !== '' ? "Address: {$address}\n" : '')
                        . "Time: {$nowFmt}";
            $admRes = r88CallRailway('/api/notify', [
                'event'     => 'admin_alert',
                'channel'   => 'sms',
                'to'        => $adminPhone,
                'orderID'   => (string)$ord['orderID'],
                'customer'  => (string)$ord['orderName'],
                'status'    => $statusLbl,
                'timestamp' => $nowFmt,
                'subject'   => $admSubject,
                'message'   => $admBody,
            ]);
            $admDelivered = !empty($admRes['ok']) && !empty($admRes['response']['delivered']);
            $admStatus    = $admDelivered ? ('railway_' . ($admRes['response']['provider'] ?? 'sent')) : (!empty($admRes['ok']) ? 'railway_logged' : 'local_logged');
            try {
                $pdo->prepare(
                    "INSERT INTO tbl_notification_dispatch (order_id, channel, recipient, subject, body, tracker_url, provider_status)
                     VALUES (?, 'sms', ?, ?, ?, ?, ?)"
                )->execute([$orderDbId, $adminPhone, $admSubject, $admBody, $trackUrl, $admStatus]);
            } catch (PDOException $e) {}
        }
    }

    return [
        'ok'         => true,
        'channel'    => $channel,
        'recipient'  => $recipient,
        'trackerUrl' => $trackUrl,
        'provider'   => $providerStatus,
        'sentAt'     => $nowFmt,
    ];
}

function r88NotifyInquiryEvent(PDO $pdo, int $inqId, string $eventType = 'submitted'): array {
    $stmt = $pdo->prepare(
        "SELECT id, channel, sender_name, contact_value, topic, message, inquiry_status, created_at, status_updated_at
         FROM tbl_contact_messages
         WHERE id = ?
         LIMIT 1"
    );
    $stmt->execute([$inqId]);
    $inq = $stmt->fetch();
    if (!$inq) {
        return ['ok' => false, 'error' => 'Inquiry not found'];
    }

    $ref       = sprintf('INQ-%04d', (int)$inq['id']);
    $channel   = (($inq['channel'] ?? 'email') === 'sms') ? 'sms' : 'email';
    $recipient = trim((string)($inq['contact_value'] ?? ''));
    $sender    = trim((string)($inq['sender_name'] ?? 'Valued Client'));
    $topic     = trim((string)($inq['topic'] ?? 'General Inquiry'));
    $inqMsg    = trim((string)($inq['message'] ?? ''));
    $status    = trim((string)($inq['inquiry_status'] ?? 'Received')) ?: 'Received';
    $nowFmt    = date('M j, Y') . ' | ' . date('g:i A') . ' PHT';

    if ($eventType === 'status_updated') {
        $subject = "[R88 Trading] Inquiry {$ref} — {$status}";
        $body    = "Hi {$sender}, your R88 Trading inquiry {$ref} ({$topic}) has been marked as {$status}.\n"
                 . "Message: {$inqMsg}\nUpdated: {$nowFmt}";
    } else {
        $subject = "[R88 Trading] Inquiry Received — {$ref}";
        $body    = "Hi {$sender}, we received your R88 Trading inquiry ({$ref}).\n"
                 . "Topic: {$topic}\nMessage: {$inqMsg}\nStatus: {$status}\nReceived: {$nowFmt}";
    }

    $res = r88CallRailway('/api/inquiry', [
        'event'          => $eventType,
        'channel'        => $channel,
        'to'             => $recipient,
        'ref'            => $ref,
        'senderName'     => $sender,
        'topic'          => $topic,
        'inquiryMessage' => $inqMsg,
        'status'         => $status,
        'timestamp'      => $nowFmt,
        'subject'        => $subject,
        'message'        => $body,
    ]);

    $delivered      = !empty($res['ok']) && !empty($res['response']['delivered']);
    $providerStatus = $delivered ? ('railway_' . ($res['response']['provider'] ?? 'sent')) : (!empty($res['ok']) ? 'railway_logged' : 'local_logged');

    try {
        $pdo->prepare(
            "INSERT INTO tbl_notification_dispatch (order_id, channel, recipient, subject, body, tracker_url, provider_status)
             VALUES (NULL, ?, ?, ?, ?, NULL, ?)"
        )->execute([$channel, $recipient, $subject, $body, $providerStatus]);
    } catch (PDOException $e) {}

    // Dual-end SMS: also send full inquiry details to R88 Trading receiver mobile number
    $receiverPhone     = '';
    $receiverDelivered = false;
    $receiverStatus    = '';
    if ($channel === 'sms' && $eventType === 'submitted') {
        $receiverPhone = r88AdminSmsNumber($pdo);
        if ($receiverPhone !== '') {
            $admSubject = "[R88 Trading] New SMS Inquiry {$ref}";
            $admBody    = "R88 Trading | New Inquiry {$ref}\n"
                        . "From: {$sender} ({$recipient})\n"
                        . "Topic: {$topic}\n"
                        . "Message: {$inqMsg}\n"
                        . "Time: {$nowFmt}";
            $admRes = r88CallRailway('/api/inquiry', [
                'event'          => 'admin_alert',
                'channel'        => 'sms',
                'to'             => $receiverPhone,
                'ref'            => $ref,
                'senderName'     => $sender,
                'topic'          => $topic,
                'inquiryMessage' => $inqMsg,
                'status'         => $status,
                'timestamp'      => $nowFmt,
                'subject'        => $admSubject,
                'message'        => $admBody,
            ]);
            $receiverDelivered = !empty($admRes['ok']) && !empty($admRes['response']['delivered']);
            $receiverStatus    = $receiverDelivered
                ? ('railway_' . ($admRes['response']['provider'] ?? 'sent'))
                : (!empty($admRes['ok']) ? 'railway_logged' : 'local_logged');
            try {
                $pdo->prepare(
                    "INSERT INTO tbl_notification_dispatch (order_id, channel, recipient, subject, body, tracker_url, provider_status)
                     VALUES (NULL, 'sms', ?, ?, ?, NULL, ?)"
                )->execute([$receiverPhone, $admSubject, $admBody, $receiverStatus]);
            } catch (PDOException $e) {}
        }
    }

    return [
        'ok'                => true,
        'delivered'         => $delivered,
        'channel'           => $channel,
        'recipient'         => $recipient,
        'receiverPhone'     => $receiverPhone,
        'receiverDelivered' => $receiverDelivered,
        'receiverProvider'  => $receiverStatus,
        'ref'               => $ref,
        'status'            => $status,
        'provider'          => $providerStatus,
        'sentAt'            => $nowFmt,
    ];
}
