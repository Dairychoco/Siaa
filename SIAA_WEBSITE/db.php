<?php
// db.php — Works seamlessly on both Railway (env vars) and local XAMPP (localhost/dbtrading)
date_default_timezone_set('Asia/Manila');

$host     = getenv('MYSQLHOST') ?: 'localhost';
$port     = getenv('MYSQLPORT') ?: '3306';
$dbname   = getenv('MYSQLDATABASE') ?: 'dbtrading';
$username = getenv('MYSQLUSER') ?: 'root';
$password = getenv('MYSQLPASSWORD');
if ($password === false) {
    $password = '';
}

$mysqlUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL') ?: '';
if ($mysqlUrl !== '' && strpos($mysqlUrl, 'mysql://') === 0) {
    $parts = parse_url($mysqlUrl);
    if ($parts) {
        $host     = $parts['host'] ?? $host;
        $port     = (string)($parts['port'] ?? $port);
        $dbname   = isset($parts['path']) ? ltrim($parts['path'], '/') : $dbname;
        $username = isset($parts['user']) ? rawurldecode($parts['user']) : $username;
        $password = isset($parts['pass']) ? rawurldecode($parts['pass']) : $password;
    }
}

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    // Fail gracefully if DB isn't reachable yet
    $pdo = null;
}
