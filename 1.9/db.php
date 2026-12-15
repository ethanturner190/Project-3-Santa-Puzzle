<?php
function db() {
    static $pdo;
    if (!$pdo) {
        if (getenv('PUZZLE_DB_FAIL') === '1') {
            throw new RuntimeException('Test failure');
        }

        $host = getenv('PUZZLE_DB_HOST');
        $port = getenv('PUZZLE_DB_PORT');
        $name = getenv('PUZZLE_DB_NAME');
        $user = getenv('PUZZLE_DB_USER');
        $pass = getenv('PUZZLE_DB_PASS');

        // Load private database settings
        $config = getenv('PUZZLE_CONFIG');

        if (!$config) {
            $config = '/home/jturner178/puzzle_config.php';
        }

        if (is_readable($config)) {
            require $config;
        }

        if (!$host || !$port || !$name || !$user || $pass === false) {
            throw new RuntimeException('Database settings are missing');
        }

        if (!ctype_digit((string)$port) || $port < 1 || $port > 65535) {
            throw new RuntimeException('Invalid database port');
        }

        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass,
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
