<?php
// بينده من بره كل شوية (cron-job.org) عشان يبعت تنبيه بالإيميل قبل التذكير بعشر دقايق
// لازم ?key= يطابق اللي في backend/config.php، وأي حاجة ناقصة في الإعدادات بتفشل بصوت عالي
// ?dry=1 بيوريك اللي هيتبعت من غير ما يبعت ولا يسجل حاجة

require __DIR__ . '/db.php';
require __DIR__ . '/reminder_mail.php';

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

date_default_timezone_set('Africa/Cairo');
$now = new DateTimeImmutable('now');

$dry      = isset($_GET['dry']);
$brevoKey = isset($settings['brevo_key']) ? trim((string) $settings['brevo_key']) : '';
$from     = isset($settings['mail_from']) ? trim((string) $settings['mail_from']) : '';
$fromName = isset($settings['mail_from_name']) ? trim((string) $settings['mail_from_name']) : 'MediTrust';

// عشر دقايق قبل الميعاد، و interval بيتحدد من إعدادات البينجر
$lead    = 10;
$catchup = 15;
$interval = isset($settings['cron_interval_min']) ? max(1, (int) $settings['cron_interval_min']) : 5;
$maxPerRun = 25;

$result = array(
    'ok' => true,
    'now' => $now->format('Y-m-d H:i:s T'),
    'window_early' => $now->modify('+' . max(0, $lead - $interval) . ' minutes')->format('H:i') . ' to ' . $now->modify('+' . $lead . ' minutes')->format('H:i'),
    'window_late' => $now->modify('-' . $catchup . ' minutes')->format('H:i') . ' to ' . $now->format('H:i'),
    'dry' => (bool) $dry,
    'candidates' => 0,
    'sent' => 0,
    'skipped_duplicate' => 0,
    'skipped_over_limit' => 0,
    'failed' => 0,
);

if (!$dry && ($brevoKey === '' || $from === '')) {
    // مفيش إعدادات إيميل: بنفشل بصوت عالي بدل ما نبعت صامت
    http_response_code(503);
    echo json_encode(array(
        'ok' => false,
        'error' => 'brevo_key or mail_from is empty in backend/config.php',
        'now' => $result['now'],
    ));
    exit;
}

try {
    $stmt = $pdo->query(
        "SELECT r.id, r.user_id, r.dose_amount, r.reminder_time, r.days_of_week,
                u.email, u.name AS user_name, m.product_name
           FROM reminders r
           JOIN users u ON u.id = r.user_id
           LEFT JOIN medicines m ON m.id = r.medicine_id
          WHERE u.email IS NOT NULL AND u.email <> ''"
    );
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('MediTrust send_reminders read failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(array('ok' => false, 'error' => 'could not read reminders'));
    exit;
}

$due = meditrust_reminder_occurrences($rows, $now, $lead, $interval, $catchup);
$result['candidates'] = count($due);

if ($dry) {
    $result['would_send'] = array();
    foreach ($due as $c) {
        $result['would_send'][] = array(
            'reminder_id' => $c['reminder_id'],
            'email' => $c['email'],
            'due' => $c['due']->format('Y-m-d H:i'),
            'late' => $c['late'],
        );
    }
    echo json_encode($result);
    exit;
}

$claim = $pdo->prepare("INSERT IGNORE INTO reminder_sends (reminder_id, due_date, due_time, status) VALUES (?, ?, ?, 'sending')");
$mark  = $pdo->prepare("UPDATE reminder_sends SET status = 'sent', sent_at = NOW() WHERE reminder_id = ? AND due_date = ? AND due_time = ?");
$drop  = $pdo->prepare("DELETE FROM reminder_sends WHERE reminder_id = ? AND due_date = ? AND due_time = ? AND status = 'sending'");

foreach ($due as $c) {
    if (($result['sent'] + $result['failed']) >= $maxPerRun) {
        $result['skipped_over_limit']++;
        continue;
    }

    $dueDate = $c['due']->format('Y-m-d');
    $dueTime = $c['due']->format('H:i:s');

    try {
        // بنحجز الجرعة الأول: لو الحدث ده اتنفذ مرتين، التاني مش هيلاقي صف يتعمله
        $claim->execute(array($c['reminder_id'], $dueDate, $dueTime));
        if ($claim->rowCount() !== 1) {
            $result['skipped_duplicate']++;
            continue;
        }
    } catch (Throwable $e) {
        error_log('MediTrust send_reminders claim failed: ' . $e->getMessage());
        http_response_code(503);
        echo json_encode(array(
            'ok' => false,
            'error' => 'reminder_sends table is missing or unusable, run the SQL for it',
        ));
        exit;
    }

    list($subject, $html) = meditrust_reminder_email($c);
    $error = '';

    if (meditrust_send_via_brevo($c['email'], $subject, $html, $brevoKey, $from, $fromName, $error)) {
        $mark->execute(array($c['reminder_id'], $dueDate, $dueTime));
        $result['sent']++;
    } else {
        // فشل الإرسال: بنشيل الحجز عشان المحاولة الجاية تعيد
        error_log('MediTrust reminder mail failed for reminder ' . $c['reminder_id'] . ': ' . $error);
        $drop->execute(array($c['reminder_id'], $dueDate, $dueTime));
        $result['failed']++;
    }
}

echo json_encode($result);
