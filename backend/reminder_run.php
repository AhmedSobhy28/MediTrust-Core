<?php
// التشغيل الفعلي للتذكيرات: بيقرا اللي وقته جه، بيحجز الجرعة، وبيبعت الإيميل
// بيستخدمه مكانين بس: backend/send_reminders.php (البينجر اللي بيضرب الرابط)
// و backend/reminder_catchup.php (أي زيارة عادية للموقع)
// عشان كده منطق البعت مكتوب مرة واحدة هنا، ومفيش نسخة تانية تفرق عنه

require_once __DIR__ . '/reminder_mail.php';

if (!function_exists('meditrust_send_due_reminders')) {
    /**
     * $settings = محتوى backend/config.php
     * بترجع مصفوفة فيها ok والعدّادات. لو فيها مفتاح http يبقى ده كود الرد المناسب
     * $dry بتحسب بس من غير ما تبعت أو تسجل
     */
    function meditrust_send_due_reminders(PDO $pdo, array $settings, $dry = false, $maxPerRun = 25)
    {
        date_default_timezone_set('Africa/Cairo');
        $now = new DateTimeImmutable('now');

        $brevoKey = isset($settings['brevo_key']) ? trim((string) $settings['brevo_key']) : '';
        $from     = isset($settings['mail_from']) ? trim((string) $settings['mail_from']) : '';
        $fromName = isset($settings['mail_from_name']) ? trim((string) $settings['mail_from_name']) : '';
        if ($fromName === '') {
            $fromName = 'MediTrust';
        }

        // عشر دقايق قبل الميعاد، وعرض النافذة بيتحدد من إعدادات البينجر
        $lead      = 10;
        $catchup   = 15;
        $interval  = isset($settings['cron_interval_min']) ? max(1, (int) $settings['cron_interval_min']) : 5;
        $maxPerRun = max(1, (int) $maxPerRun);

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
            $result['ok'] = false;
            $result['http'] = 503;
            $result['error'] = 'brevo_key or mail_from is empty in backend/config.php';
            return $result;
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
            $result['ok'] = false;
            $result['http'] = 500;
            $result['error'] = 'could not read reminders';
            return $result;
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
            return $result;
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
                $result['ok'] = false;
                $result['http'] = 503;
                $result['error'] = 'reminder_sends table is missing or unusable, run the SQL for it';
                return $result;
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

        return $result;
    }
}
