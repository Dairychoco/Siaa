<?php
// R88 Trading — Railway Verification & Automated Email/SMS Notification Configuration
// Connected to Railway project: valiant-comfort / service: r88-notifier

if (!defined('R88_RAILWAY_NOTIFY_URL')) {
    define('R88_RAILWAY_NOTIFY_URL', trim((string)(getenv('RAILWAY_NOTIFY_URL') ?: 'https://siaawebsite-production.up.railway.app')));
}

if (!defined('R88_RAILWAY_API_SECRET')) {
    define('R88_RAILWAY_API_SECRET', trim((string)(getenv('RAILWAY_API_SECRET') ?: 'r88_live_9f3c7a2e4b8d1065e1a9c4b7d2f083a6')));
}

if (!defined('R88_PUBLIC_BASE_URL')) {
    define('R88_PUBLIC_BASE_URL', trim((string)(getenv('R88_PUBLIC_BASE_URL') ?: '')));
}
