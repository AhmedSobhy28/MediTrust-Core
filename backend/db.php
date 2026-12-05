<?php
// Connection settings live in backend/config.php, which is not committed to git.
$configPath = __DIR__ . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    exit('Database configuration file is missing.');
}
$config = require $configPath;

$host    = $config['host'];
$db      = $config['dbname'];
$user    = $config['username'];
$pass    = $config['password'];
$charset = 'utf8mb4';

// DSN
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// PDO options: strict error handling
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException("Database Connection Failed: " . $e->getMessage(), (int)$e->getCode());
}
