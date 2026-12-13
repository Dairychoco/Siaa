<?php
// auth.php - always get the role from the database, not the session
require_once "db.php";

function refreshRole(PDO $pdo): ?string {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    if ($role === false) {            // user was deleted
        session_unset();
        session_destroy();
        return null;
    }
    $_SESSION['role'] = $role ?: 'user';
    return $_SESSION['role'];
}