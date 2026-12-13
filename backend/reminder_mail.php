<?php
// منطق تنبيهات التذكير بالإيميل
// الدالة اللي تحت مابتلمسش لا داتابيز ولا إيميل، بتاخد صفوف التذكيرات وبترجع اللي وقته جه
// عشان ينفع نختبرها لوحدها من غير ما نبعت أي حاجة

if (!function_exists('meditrust_reminder_occurrences')) {
    /**
     * $rows فيها id, user_id, email, user_name, product_name, dose_amount,
     * reminder_time, days_of_week
     *
     * بترجع التذكيرات اللي وقتها جه: اللي فاضلها lead دقيقة (بزيادة أو نقصان
     * مقدار interval اللي البينجر بيشتغل بيه)، وأي كمان اللي فاتت خلال catchup
     * دقيقة من غير ما تتبعت، عشان لو الجدولة فوّتت مرة ميضيعش الجرعة
     *
     * $maxLateHours: الجرعة اللي فاتت لحد الساعات دي بترجع late (تتبعت متأخرة)،
     * واللي أقدم من كده بترجع missed (بتتسجل إنها فاتت، مش بتتبعت ومش بتضيع)
     */
    function meditrust_reminder_occurrences(array $rows, DateTimeImmutable $now, $lead, $interval, $catchup, $maxLateHours = 0)
    {
        $lead = (int) $lead;
        $interval = max(1, (int) $interval);
        $catchup = (int) $catchup;
        $maxLateHours = max(0, (int) $maxLateHours);

        $earlyFrom = $now->modify('+' . max(0, $lead - $interval) . ' minutes');
        $earlyTo   = $now->modify('+' . $lead . ' minutes');
        // أبعد نقطة لسه بنبعت عندها، وأي حاجة أقدم منها بتتسجل missed
        $missedFrom = $now->modify('-' . ($catchup + ($maxLateHours * 60)) . ' minutes');

        $out = array();

        foreach ($rows as $r) {
            $email = isset($r['email']) ? trim((string) $r['email']) : '';
            if ($email === '') {
                continue;
            }

            $days = array();
            foreach (explode(',', (string) ($r['days_of_week'] ?? '')) as $d) {
                $d = trim($d);
                if ($d !== '' && preg_match('/^[0-6]$/', $d)) {
                    $days[] = $d;
                }
            }
            if (!$days) {
                continue;
            }

            $time = substr(trim((string) ($r['reminder_time'] ?? '')), 0, 5);
            if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
                continue;
            }

            // النهاردة وبكرة، عشان التذكير اللي قرب نص الليل
            for ($d = 0; $d <= 1; $d++) {
                $day = $now->modify('+' . $d . ' day');
                if (!in_array($day->format('w'), $days, true)) {
                    continue;
                }

                $due = new DateTimeImmutable($day->format('Y-m-d') . ' ' . $time . ':00', $now->getTimezone());

                $early  = ($due >= $earlyFrom && $due <= $earlyTo);
                // متأخرة = فاتت ميعادها ولسه جوه المسموح، من أول catchup لحد maxLateHours
                $late   = (!$early && $due > $missedFrom && $due <= $now);
                $missed = (!$early && !$late && $due <= $missedFrom);
                if (!$early && !$late && !$missed) {
                    continue;
                }

                // مش بنسجل جرعة قبل ما التذكير نفسه يتعمل
                $createdAt = isset($r['created_at']) ? trim((string) $r['created_at']) : '';
                if ($createdAt !== '') {
                    try {
                        $created = new DateTimeImmutable($createdAt, $now->getTimezone());
                        if ($due < $created) {
                            continue;
                        }
                    } catch (Throwable $e) {
                        // تاريخ مش مفهوم: بنكمل عادي بدل ما نضيع الجرعة
                    }
                }

                $product = trim((string) ($r['product_name'] ?? ''));

                $out[] = array(
                    'reminder_id'  => (int) $r['id'],
                    'user_id'      => (int) ($r['user_id'] ?? 0),
                    'email'        => $email,
                    'user_name'    => (string) ($r['user_name'] ?? ''),
                    'product_name' => ($product !== '') ? $product : 'your medicine',
                    'dose_amount'  => (string) ($r['dose_amount'] ?? ''),
                    'due'          => $due,
                    'late'         => $late,
                    'missed'       => $missed,
                );
            }
        }

        usort($out, function ($a, $b) {
            return $a['due'] <=> $b['due'];
        });

        return $out;
    }
}

if (!function_exists('meditrust_reminder_email')) {
    /** بيرجع [$subject, $html] للتذكير الواحد */
    function meditrust_reminder_email(array $c)
    {
        $time = $c['due']->format('H:i');
        $name = ($c['user_name'] !== '') ? $c['user_name'] : 'there';
        $dose = ($c['dose_amount'] !== '') ? $c['dose_amount'] : 'your usual dose';

        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeProduct = htmlspecialchars($c['product_name'], ENT_QUOTES, 'UTF-8');
        $safeDose = htmlspecialchars($dose, ENT_QUOTES, 'UTF-8');

        if ($c['late']) {
            $subject = 'Dose reminder: ' . $c['product_name'] . ' was due at ' . $time;
            $line = 'Your reminder for <strong>' . $safeProduct . '</strong> was due at <strong>' . $time . '</strong>.';
        } else {
            $subject = 'Dose reminder: ' . $c['product_name'] . ' at ' . $time;
            $line = 'Your reminder for <strong>' . $safeProduct . '</strong> is at <strong>' . $time . '</strong>, in about ten minutes.';
        }

        $html = '<p>Hello ' . $safeName . ',</p>'
            . '<p>' . $line . '</p>'
            . '<p>Dose: ' . $safeDose . '</p>'
            . '<p>MediTrust</p>';

        return array($subject, $html);
    }
}

if (!function_exists('meditrust_send_via_brevo')) {
    /**
     * بيبعت إيميل واحد عن طريق Brevo على HTTPS (بورت 443)
     * ليه مش SMTP: 443 مش بيتقفل زي 587، ومش محتاجين مكتبة زيادة
     */
    function meditrust_send_via_brevo($to, $subject, $html, $apiKey, $from, $fromName, &$error)
    {
        $error = '';

        if (!function_exists('curl_init')) {
            $error = 'curl is not available';
            return false;
        }

        $payload = array(
            'sender' => array(
                'name'  => ($fromName !== '') ? $fromName : 'MediTrust',
                'email' => $from,
            ),
            'to' => array(array('email' => $to)),
            // الرد على التنبيه يروح لعنوان المرسل، مش لعنوان Brevo اللي بيظهر مكانه
            'replyTo' => array('email' => $from),
            'subject' => $subject,
            'htmlContent' => $html,
        );

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => array(
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . $apiKey,
            ),
            CURLOPT_POSTFIELDS => json_encode($payload),
        ));

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            $error = 'curl: ' . $curlError;
            return false;
        }
        if ($code < 200 || $code > 299) {
            $error = 'brevo http ' . $code . ': ' . substr((string) $body, 0, 200);
            return false;
        }

        return true;
    }
}
