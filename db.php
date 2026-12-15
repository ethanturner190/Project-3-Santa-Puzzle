<?php
function db() {
    static $pdo;
    if (!$pdo) {
        if (getenv('SANTA_DB_FAIL') === '1') throw new RuntimeException('Test failure');
        $host = getenv('SANTA_DB_HOST') ?: 'localhost';
        $name = getenv('SANTA_DB_NAME');
        $user = getenv('SANTA_DB_USER');
        $pass = getenv('SANTA_DB_PASS');
        // On Codd, create this file outside the public web directory if needed.
        $config = getenv('SANTA_CONFIG');
        if ($config) require $config;
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
    }
    return $pdo;
}
function esc($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function csrf() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}
