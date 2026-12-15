<?php
// R88 Trading — Railway Verification & Automated Email/SMS Notification Configuration
// After deploying SIAA_WEBSITE/railway-service on Railway (https://railway.app),
// set RAILWAY_NOTIFY_URL and RAILWAY_API_SECRET below (or via server environment variables).

if (!defined('R88_RAILWAY_NOTIFY_URL')) {
    define('R88_RAILWAY_NOTIFY_URL', trim((string)(getenv('RAILWAY_NOTIFY_URL') ?: '')));
}

if (!defined('R88_RAILWAY_API_SECRET')) {
    define('R88_RAILWAY_API_SECRET', trim((string)(getenv('RAILWAY_API_SECRET') ?: 'r88-trading-secret-change-me')));
}

if (!defined('R88_PUBLIC_BASE_URL')) {
    define('R88_PUBLIC_BASE_URL', trim((string)(getenv('R88_PUBLIC_BASE_URL') ?: '')));
}
