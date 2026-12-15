<?php
/**
 * R88 Trading — PayMongo Payment Gateway API Client
 * Supports real GCash, Maya, and QRPh/E-Wallet Checkout Sessions + HMAC Webhook verification.
 *
 * Configure via Railway Environment Variables (recommended):
 *   PAYMONGO_SECRET_KEY     = sk_test_... (or sk_live_...)
 *   PAYMONGO_WEBHOOK_SECRET = whsk_...    (optional, for signed webhook verification)
 */

function r88PaymongoSecretKey(): string {
    $env = getenv('PAYMONGO_SECRET_KEY');
    if (is_string($env) && trim($env) !== '') {
        return trim($env);
    }
    $cfgFile = __DIR__ . '/r88_paymongo_config.php';
    if (is_file($cfgFile)) {
        $cfg = @include $cfgFile;
        if (is_array($cfg) && !empty($cfg['secret_key'])) {
            return trim((string)$cfg['secret_key']);
        }
    }
    return '';
}

function r88PaymongoWebhookSecret(): string {
    $env = getenv('PAYMONGO_WEBHOOK_SECRET');
    if (is_string($env) && trim($env) !== '') {
        return trim($env);
    }
    $cfgFile = __DIR__ . '/r88_paymongo_config.php';
    if (is_file($cfgFile)) {
        $cfg = @include $cfgFile;
        if (is_array($cfg) && !empty($cfg['webhook_secret'])) {
            return trim((string)$cfg['webhook_secret']);
        }
    }
    return '';
}

function r88PaymongoConfigured(): bool {
    return r88PaymongoSecretKey() !== '';
}

function r88PaymongoBaseUrl(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'r88-website-production.up.railway.app';
    $dir  = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $scheme . '://' . $host . ($dir !== '' ? $dir : '');
}

/**
 * Maps our checkout payment method label to PayMongo payment_method_types.
 */
function r88PaymongoMethodTypes(string $paymentMethod): array {
    switch ($paymentMethod) {
        case 'GCash':
            return ['gcash'];
        case 'Maya':
            return ['paymaya'];
        case 'ShopeePay':
            return ['qrph', 'gcash', 'paymaya'];
        default:
            return ['gcash', 'paymaya'];
    }
}

function r88PaymongoRequest(string $method, string $path, ?array $payload = null): array {
    $key = r88PaymongoSecretKey();
    if ($key === '') {
        return ['ok' => false, 'error' => 'PAYMONGO_SECRET_KEY is not configured.'];
    }

    $url = 'https://api.paymongo.com/v1' . $path;
    $ch  = curl_init($url);
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode($key . ':'),
    ];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'Gateway connection error: ' . $err];
    }

    $json = json_decode($raw, true);
    if ($code >= 200 && $code < 300 && is_array($json)) {
        return ['ok' => true, 'status' => $code, 'data' => $json['data'] ?? $json];
    }

    $detail = $json['errors'][0]['detail'] ?? ('HTTP ' . $code);
    return ['ok' => false, 'status' => $code, 'error' => (string)$detail, 'raw' => $json];
}

/**
 * Creates an official PayMongo Checkout Session for an R88 Trading order.
 */
function r88PaymongoCreateCheckoutSession(array $order): array {
    $baseUrl    = r88PaymongoBaseUrl();
    $orderNo    = (string)($order['orderNo'] ?? '');
    $trackToken = (string)($order['trackToken'] ?? '');
    $method     = (string)($order['paymentMethod'] ?? 'GCash');

    $lineItems = [];
    foreach (($order['items'] ?? []) as $it) {
        $unitCentavos = (int)round(((float)($it['price'] ?? 0)) * 100);
        if ($unitCentavos < 100) $unitCentavos = 100; // PayMongo minimum PHP 1.00
        $lineItems[] = [
            'currency'    => 'PHP',
            'amount'      => $unitCentavos,
            'name'        => mb_substr((string)($it['name'] ?? 'R88 Material'), 0, 120),
            'quantity'    => max(1, (int)($it['qty'] ?? 1)),
            'description' => 'SKU ' . (string)($it['sku'] ?? 'R88'),
        ];
    }

    if (!$lineItems) {
        $totalCentavos = max(100, (int)round(((float)($order['grandTotal'] ?? 1)) * 100));
        $lineItems[] = [
            'currency' => 'PHP',
            'amount'   => $totalCentavos,
            'name'     => 'R88 Trading Order ' . $orderNo,
            'quantity' => 1,
        ];
    }

    $payload = [
        'data' => [
            'attributes' => [
                'send_email_receipt'    => true,
                'show_description'      => true,
                'show_line_items'       => true,
                'description'           => 'R88 Trading Construction Materials · ' . $orderNo,
                'reference_number'      => $orderNo,
                'payment_method_types'  => r88PaymongoMethodTypes($method),
                'line_items'            => $lineItems,
                'billing'               => [
                    'name'  => (string)($order['orderName'] ?? ''),
                    'email' => (string)($order['email'] ?? ''),
                    'phone' => (string)($order['contactPhone'] ?? ''),
                ],
                'success_url' => $baseUrl . '/r88_payment_return.php?order=' . rawurlencode($orderNo) . '&token=' . rawurlencode($trackToken) . '&status=success',
                'cancel_url'  => $baseUrl . '/r88_payment_return.php?order=' . rawurlencode($orderNo) . '&token=' . rawurlencode($trackToken) . '&status=cancel',
                'metadata'    => [
                    'order_id'       => (string)($order['orderId'] ?? ''),
                    'order_no'       => $orderNo,
                    'payment_method' => $method,
                ],
            ],
        ],
    ];

    $res = r88PaymongoRequest('POST', '/checkout_sessions', $payload);
    if (!$res['ok']) {
        return $res;
    }

    $data = $res['data'] ?? [];
    $attrs = $data['attributes'] ?? [];
    return [
        'ok'           => true,
        'session_id'   => (string)($data['id'] ?? ''),
        'checkout_url' => (string)($attrs['checkout_url'] ?? ''),
    ];
}

function r88PaymongoGetSession(string $sessionId): array {
    if ($sessionId === '') {
        return ['ok' => false, 'error' => 'Missing session ID.'];
    }
    return r88PaymongoRequest('GET', '/checkout_sessions/' . rawurlencode($sessionId));
}

/**
 * Verifies PayMongo's Paymongo-Signature header (HMAC-SHA256).
 */
function r88PaymongoVerifyWebhook(string $rawBody, string $sigHeader): bool {
    $secret = r88PaymongoWebhookSecret();
    if ($secret === '') {
        return true; // Allow when webhook secret isn't set yet (Test Mode setup)
    }
    if ($sigHeader === '') return false;

    $parts = [];
    foreach (explode(',', $sigHeader) as $kv) {
        $pair = explode('=', trim($kv), 2);
        if (count($pair) === 2) {
            $parts[$pair[0]] = $pair[1];
        }
    }
    $ts = $parts['t'] ?? '';
    if ($ts === '') return false;

    $isLive = str_starts_with(r88PaymongoSecretKey(), 'sk_live_');
    $sig    = $isLive ? ($parts['li'] ?? '') : ($parts['te'] ?? '');
    if ($sig === '') return false;

    $expected = hash_hmac('sha256', $ts . '.' . $rawBody, $secret);
    return hash_equals($expected, $sig);
}
