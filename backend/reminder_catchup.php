<?php
// شبكة أمان للتذكيرات: أي زيارة عادية للموقع بتشغّل اللي فات معاده،
// عشان لو البينجر الخارجي اتأخر أو وقف، الجرعة ماتضيعش
//
// القواعد اللي بيمنع بيها الزائر إنه يعمل ضغط على الإرسال:
//  - مفيش أي باراميتر من الرابط، الزائر مش قادر يتحكم في حاجة أصلاً
//  - قفل واحد للكل في backend/runtime: مرة واحدة كل cron_interval_min دقيقة
//    مهما كان عدد الزوار أو عدد الطلبات
//  - نفس سقف 25 إيميل في المرة اللي البينجر بيستخدمه
//  - بتشتغل بعد ما الصفحة تتبعت للزائر، مش قبلها
//  - طلبات POST (زي verify_qr) مش بتشغّلها أصلاً، وsend_reminders.php بيقفلها بنفسه

require_once __DIR__ . '/reminder_run.php';

if (!defined('MEDITRUST_CATCHUP_MAX_PER_RUN')) {
    define('MEDITRUST_CATCHUP_MAX_PER_RUN', 25);
}

if (!function_exists('meditrust_catchup_dir')) {
    function meditrust_catchup_dir()
    {
        return __DIR__ . '/runtime';
    }
}

if (!function_exists('meditrust_maybe_catchup')) {
    /**
     * بترجع true لو سجلت تشغيل، false لو مافيش داعي
     * $settings = محتوى backend/config.php
     */
    function meditrust_maybe_catchup(PDO $pdo, array $settings)
    {
        // البينجر وملفات الـ API بتقفلها بنفسها
        if (defined('MEDITRUST_NO_CATCHUP')) {
            return false;
        }
        if (PHP_SAPI === 'cli') {
            return false;
        }
        // الزيارات العادية بس: طلبات الـ POST مش بتشغّل إيميلات
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
        if ($method !== 'GET') {
            return false;
        }

        $interval = isset($settings['cron_interval_min']) ? max(1, (int) $settings['cron_interval_min']) : 5;
        $dir = meditrust_catchup_dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_dir($dir)) {
            return false;
        }

        $lockPath = $dir . '/catchup.lock';
        $fp = @fopen($lockPath, 'c+');
        if (!$fp) {
            return false;
        }
        // لو حد تاني شغال دلوقتي، الزيارة دي مالهاش لازمة
        if (!flock($fp, LOCK_EX | LOCK_NB)) {
            fclose($fp);
            return false;
        }

        $last = (int) trim((string) stream_get_contents($fp));
        $now  = time();
        if ($last > 0 && ($now - $last) < $interval * 60) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }

        // بنسجل الوقت فورًا: لو الصفحة اتقفلت في النص، مش هنحاول مع كل زيارة
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string) $now);
        fflush($fp);

        $max = MEDITRUST_CATCHUP_MAX_PER_RUN;

        register_shutdown_function(function () use ($pdo, $settings, $fp, $dir, $max) {
            // الصفحة تخلص وتروح للزائر الأول، وبعدها نبعت
            ignore_user_abort(true);
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                @litespeed_finish_request();
            } else {
                while (ob_get_level() > 0) {
                    @ob_end_flush();
                }
                @flush();
            }

            date_default_timezone_set('Africa/Cairo');
            $record = array('at' => date('c'), 'trigger' => 'page visit');
            try {
                $record['result'] = meditrust_send_due_reminders($pdo, $settings, false, $max);
            } catch (Throwable $e) {
                error_log('MediTrust catch-up failed: ' . $e->getMessage());
                $record['error'] = $e->getMessage();
            }
            @file_put_contents($dir . '/last_run.json', json_encode($record, JSON_PRETTY_PRINT));

            flock($fp, LOCK_UN);
            fclose($fp);
        });

        return true;
    }
}
