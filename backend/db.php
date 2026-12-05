<?php
// Connection settings live in backend/config.php, which is not committed to git.
$configPath = __DIR__ . '/config.php';
if (!is_file($configPath)) {
    error_log('MediTrust: backend/config.php is missing');
    http_response_code(500);
    exit('Service temporarily unavailable.');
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
    // Log the real reason, never show connection details to visitors.
    error_log('MediTrust database connection failed: ' . $e->getMessage());
    throw new \PDOException('Database connection failed.', (int) $e->getCode());
}

// شبكة أمان: أي زيارة عادية للموقع بتحاول تشغّل التذكيرات اللي فاتت معادها
// القفل والسقف والشرط إنها تبقى طلب GET كلهم في backend/reminder_catchup.php
require_once __DIR__ . '/reminder_catchup.php';
meditrust_maybe_catchup($pdo, is_array($config) ? $config : array());
