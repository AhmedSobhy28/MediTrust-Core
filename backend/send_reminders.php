<?php
// بينده من بره كل شوية (GitHub Actions) عشان يبعت تنبيه بالإيميل قبل التذكير بعشر دقايق
// لازم ?key= يطابق اللي في backend/config.php، وأي حاجة ناقصة في الإعدادات بتفشل بصوت عالي
// ?dry=1 بيوريك اللي هيتبعت من غير ما يبعت ولا يسجل حاجة
// المنطق نفسه في backend/reminder_run.php، ومستخدم كمان في backend/reminder_catchup.php

// الرابط ده بيعمل الشغل بنفسه، فمش عايزين الزيارة دي تشغّل شبكة الأمان كمان
define('MEDITRUST_NO_CATCHUP', true);

require __DIR__ . '/db.php';
require __DIR__ . '/reminder_run.php';

header('Content-Type: application/json');

$settings = is_array($config) ? $config : array();

$cronKey = isset($settings['cron_key']) ? (string) $settings['cron_key'] : '';
$given   = isset($_GET['key']) ? (string) $_GET['key'] : '';

if ($cronKey === '') {
    http_response_code(503);
    echo json_encode(array('ok' => false, 'error' => 'cron_key is empty in backend/config.php'));
    exit;
}
if (!hash_equals($cronKey, $given)) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'error' => 'forbidden'));
    exit;
}

$result = meditrust_send_due_reminders($pdo, $settings, isset($_GET['dry']));

if (isset($result['http'])) {
    http_response_code((int) $result['http']);
    unset($result['http']);
}

echo json_encode($result);
