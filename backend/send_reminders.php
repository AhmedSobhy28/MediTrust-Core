<?php
// Authenticated reminder endpoint. The key check must run before the database setup.
define('MEDITRUST_NO_CATCHUP', true);
header('Content-Type: application/json');

$configPath = __DIR__ . '/config.php';
if (!is_file($configPath) || !is_readable($configPath)) {
    http_response_code(503);
    echo json_encode(array('ok' => false, 'error' => 'configuration unavailable'));
    exit;
}

$settings = require $configPath;
$settings = is_array($settings) ? $settings : array();
$cronKey = isset($settings['cron_key']) ? (string) $settings['cron_key'] : '';
$given = (isset($_GET['key']) && is_string($_GET['key'])) ? $_GET['key'] : '';

if ($cronKey === '') {
    http_response_code(503);
    echo json_encode(array('ok' => false, 'error' => 'cron key is not configured'));
    exit;
}
if (!hash_equals($cronKey, $given)) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'error' => 'forbidden'));
    exit;
}

// Database setup and reminder processing happen only after authentication.
require __DIR__ . '/db.php';
require __DIR__ . '/reminder_run.php';

$result = meditrust_send_due_reminders($pdo, $settings, isset($_GET['dry']));
if (isset($result['http'])) {
    http_response_code((int) $result['http']);
    unset($result['http']);
}
echo json_encode($result);
