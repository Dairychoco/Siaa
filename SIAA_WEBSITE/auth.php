<?php
// auth.php — Shared security headers, database-verified role checks, and admin route guard
require_once "db.php";

if (!function_exists('r88SendSecurityHeaders')) {
    function r88SendSecurityHeaders(): void {
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        }
    }
}
r88SendSecurityHeaders();

function refreshRole(PDO $pdo): ?string {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    if ($role === false) { // user was deleted
        session_unset();
        session_destroy();
        return null;
    }
    $_SESSION['role'] = $role ?: 'user';
    return $_SESSION['role'];
}

function requireAdminGuard(?PDO $pdo): void {
    if (empty($_SESSION['user_id'])) {
        header("Location: landingpage.php");
        exit;
    }
    if (!$pdo || refreshRole($pdo) !== 'admin') {
        header("Location: r88_home.php");
        exit;
    }
}
