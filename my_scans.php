<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_to'] = 'my_scans.php';
    header("Location: login.php");
    exit();
}
if (isset($_SESSION['role']) && $_SESSION['role'] === 'vip') {
    header("Location: admin_dashboard.php");
    exit();
}
require 'backend/db.php';

$uid = (int) $_SESSION['user_id'];
$scans = [];
try {
    $stmt = $pdo->prepare(
        "SELECT s.scan_timestamp, s.status_result,
                m.product_name, m.dosage_form, m.strength, q.expiry_date, q.qr_hash
           FROM scan_history s
           JOIN qr_codes q ON q.id = s.qr_code_id
           JOIN medicines m ON m.id = q.medicine_id
          WHERE s.user_id = :uid
          ORDER BY s.scan_timestamp DESC
          LIMIT 100"
    );
    $stmt->execute(['uid' => $uid]);
    $scans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('MediTrust my scans failed: ' . $e->getMessage());
}

// توقيت السيرفر مش UTC - بنقيس الفرق ونعرض بتوقيت القاهرة
$server_offset = 0;
try {
    $server_offset = strtotime($pdo->query("SELECT NOW()")->fetchColumn()) - time();
} catch (Throwable $e) {
    error_log('MediTrust my scans offset failed: ' . $e->getMessage());
}
$cairo_tz = new DateTimeZone('Africa/Cairo');
foreach ($scans as $i => $row) {
    if (empty($row['scan_timestamp'])) { continue; }
    $d = new DateTime('@' . (strtotime($row['scan_timestamp']) - $server_offset));
    $d->setTimezone($cairo_tz);
    $scans[$i]['scan_time_local'] = $d->format('d M Y - h:i A');
}

$today = date('Y-m-d');
$soon = date('Y-m-d', strtotime('+30 days'));
$scan_count = count($scans);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My scans - MediTrust</title>

    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>

        :root {
            --pharma-blue: #172554; 
            --secure-green: #16a34a; 
            --gradient-primary: linear-gradient(135deg, var(--pharma-blue) 0%, var(--secure-green) 100%); 
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --bg-light: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --logo-text-pharma: #172554;
            --input-bg: #ffffff;
        }

        body.dark-mode {
            --pharma-blue: #3b82f6; 
            --secure-green: #22c55e; 
            --gradient-primary: linear-gradient(135deg, var(--pharma-blue) 0%, var(--secure-green) 100%);
            --text-dark: #f8fafc;
            --text-gray: #94a3b8;
            --bg-light: #0f172a;
            --card-bg: #1e293b;
            --border-color: #334155;
            --logo-text-pharma: #f8fafc; 
            --input-bg: #0f172a;
        }

        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-light); margin: 0; padding: 0; color: var(--text-dark); display: flex; flex-direction: column; min-height: 100vh; transition: background-color 0.3s, color 0.3s; }

        .header { width: 100%; background: var(--card-bg); padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); box-sizing: border-box; transition: background-color 0.3s; }
        .header-left { display: flex; align-items: center; gap: 10px; text-decoration: none;}
        .logo-img { height: 45px; width: auto; object-fit: contain; } 
        .logo-text-container { display: flex; flex-direction: column; justify-content: center; }
        .logo-title { font-weight: 700; font-size: 24px; line-height: 1.1; letter-spacing: -0.5px; }
        .logo-title .pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .logo-title .secure { color: var(--secure-green); transition: color 0.3s; }
        .logo-tagline { font-size: 11px; color: var(--logo-text-pharma); opacity: 0.8; font-weight: 600; letter-spacing: 0.2px; transition: color 0.3s; }

        .header-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        
        .btn-scan { background-color: transparent; border: 2px solid var(--secure-green); color: var(--secure-green); text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .btn-scan:hover { background-color: var(--secure-green); color: white; transform: translateY(-4px); box-shadow: 0 10px 20px rgba(22, 163, 74, 0.3); }

        .btn-logout { background-color: transparent; border: 2px solid #ef4444; color: #ef4444; text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .btn-logout:hover { background-color: #ef4444; color: white; transform: translateY(-4px); box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3); }

        .btn-icon { background: var(--border-color); border: none; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text-dark); font-size: 16px; cursor: pointer; transition: all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); }
        .btn-icon:hover { background: var(--pharma-blue); color: white; transform: rotate(180deg) scale(1.15); box-shadow: 0 8px 15px rgba(23, 37, 84, 0.2); }
        body.dark-mode .btn-icon:hover { background: #f59e0b; color: white; box-shadow: 0 8px 15px rgba(245, 158, 11, 0.3); }

        .main-container { width: 100%; max-width: 600px; padding: 20px; box-sizing: border-box; margin: 0 auto; flex: 1; }

        .form-card { background: var(--card-bg); border-radius: 20px; padding: 30px 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 30px; transition: 0.3s; border-top: 5px solid var(--pharma-blue); }
        
        .header-with-test { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .header-with-test h2 { margin: 0; font-size: 22px; color: var(--text-dark); display: flex; align-items: center; gap: 10px; }
        
        .btn-test { 
            background: #f59e0b; color: #fff; border: none; border-radius: 50px; 
            height: 40px; width: 40px; display: flex; align-items: center; justify-content: flex-start;
            cursor: pointer; overflow: hidden; transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55); 
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3); padding: 0; box-sizing: border-box;
        }
        .btn-test:hover { width: 200px; background: #d97706; }
        .btn-test i { min-width: 40px; font-size: 16px; text-align: center; }
        .test-text { font-size: 13px; font-weight: 700; white-space: nowrap; opacity: 0; transition: opacity 0.3s; }
        .btn-test:hover .test-text { opacity: 1; padding-right: 15px; }

        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; font-size: 14px; font-weight: 600; color: var(--text-dark); margin-bottom: 8px; }
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid var(--border-color); border-radius: 10px; background-color: var(--input-bg); color: var(--text-dark); font-family: 'Poppins', sans-serif; font-size: 14px; transition: all 0.3s; box-sizing: border-box; }
        .form-control:focus { outline: none; border-color: var(--secure-green); box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15); }

        .days-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(65px, 1fr)); gap: 10px; }
        .day-item input[type="checkbox"] { display: none; }
        .day-item label { display: block; width: 100%; text-align: center; padding: 10px 0; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 8px; cursor: pointer; transition: 0.3s; color: var(--text-dark); font-size: 13px; font-weight: 600; box-sizing: border-box; }
        .day-item input[type="checkbox"]:checked + label { background: var(--gradient-primary); color: white; border-color: transparent; box-shadow: 0 4px 10px rgba(22, 163, 74, 0.3); }

        .btn-submit { width: 100%; background: var(--gradient-primary); color: white; border: none; padding: 14px; border-radius: 10px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 10px; transition: 0.3s; display: flex; justify-content: center; align-items: center; gap: 8px; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(22, 163, 74, 0.3); }

        .btn-cancel { width: 100%; background: transparent; color: #ef4444; border: 2px solid #ef4444; padding: 12px; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 10px; transition: 0.3s; display: none; text-align: center; }
        .btn-cancel:hover { background: #ef4444; color: white; }

        .schedule-section { margin-top: 30px; }
        .schedule-section h3 { font-size: 20px; color: var(--text-dark); border-bottom: 2px solid var(--border-color); padding-bottom: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        
        .reminder-card { background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 15px 20px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; transition: 0.3s; }
        .reminder-card:hover { border-color: var(--secure-green); box-shadow: 0 4px 15px rgba(0,0,0,0.05); transform: translateY(-2px); }
        .rem-info h4 { margin: 0 0 5px 0; color: var(--text-dark); font-size: 16px; }
        .rem-info p { margin: 0; color: var(--text-gray); font-size: 13px; display: flex; gap: 15px; }
        .rem-info p i { color: var(--secure-green); }
        .rem-days { font-size: 12px; color: var(--pharma-blue); font-weight: 600; margin-top: 6px; }
        body.dark-mode .rem-days { color: #60a5fa; }
        
        .rem-actions { display: flex; gap: 15px; align-items: center; }
        .btn-action { background: transparent; border: none; font-size: 18px; cursor: pointer; transition: 0.3s; padding: 0; }
        
        /* 🚀 أيقونة التعديل الجديدة */
        .btn-edit { color: var(--pharma-blue); }
        .btn-edit:hover { color: #2563eb; transform: scale(1.2); }
        body.dark-mode .btn-edit { color: #60a5fa; }
        
        .btn-delete { color: #ef4444; }
        .btn-delete:hover { color: #b91c1c; transform: scale(1.2); }

        .empty-state { text-align: center; color: var(--text-gray); font-size: 14px; padding: 20px; background: var(--card-bg); border-radius: 12px; border: 1px dashed var(--border-color); }

        .footer { text-align: center; padding: 20px; margin-top: auto; font-size: 13px; font-weight: 600; color: var(--text-gray); border-top: 1px solid var(--border-color); }
        .footer .f-pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .footer .f-secure { color: var(--secure-green); transition: color 0.3s; }

        @media (max-width: 600px) { 
            .header-right { justify-content: center; width: 100%; margin-top: 10px; }
            .header { flex-direction: column; }
            .header-with-test { flex-direction: column; gap: 15px; align-items: flex-start; }
            .reminder-card { flex-direction: column; align-items: flex-start; gap: 15px; }
            .rem-actions { width: 100%; justify-content: flex-end; border-top: 1px solid var(--border-color); padding-top: 10px; }
        }
    

        /* ===== My scans (patient) ===== */
        .ms-eyebrow { font-family: 'JetBrains Mono', monospace; font-size: 10.5px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--text-gray); margin-bottom: 8px; }
        .ms-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
        .ms-list { display: flex; flex-direction: column; }
        .ms-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 18px;
                  background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 12px; margin-bottom: 12px;
                  transition: 0.3s; }
        .ms-row:hover { border-color: var(--secure-green); box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .ms-row:last-child { margin-bottom: 0; }
        .ms-name { font-weight: 600; font-size: 15.5px; color: var(--text-dark); letter-spacing: -0.01em; }
        .ms-meta { font-family: 'JetBrains Mono', monospace; font-size: 11px; color: var(--text-gray); margin-top: 3px; letter-spacing: 0.02em; }
        .ms-warn { display: inline-flex; align-items: center; gap: 7px; margin-top: 7px; font-size: 12.5px; font-weight: 600; color: #b45309; }
        body.dark-mode .ms-warn { color: #fbbf24; }
        .ms-badge { font-family: 'JetBrains Mono', monospace; font-size: 10.5px; letter-spacing: 0.08em; text-transform: uppercase;
                    padding: 6px 12px; border-radius: 999px; white-space: nowrap; border: 1px solid transparent; }
        .ms-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        .ms-leaflet { display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 999px; text-decoration: none;
                      border: 1px solid rgba(14,116,144,0.35); color: #0e7490; font-size: 12.5px; font-weight: 700; white-space: nowrap; transition: .2s; }
        .ms-leaflet:hover { background: linear-gradient(135deg, #0e7490, #10b981); color: #fff; border-color: transparent; }
        body.dark-mode .ms-leaflet { color: #67e8f9; border-color: rgba(34,211,238,0.35); }
        .ms-safe { background: rgba(16,185,129,0.12); color: #0e7490; border-color: rgba(16,185,129,0.30); }
        .ms-expired { background: rgba(245,158,11,0.14); color: #b45309; border-color: rgba(245,158,11,0.35); }
        .ms-suspicious { background: rgba(234,88,12,0.14); color: #c2410c; border-color: rgba(234,88,12,0.35); }
        .ms-danger { background: rgba(220,38,38,0.12); color: #b91c1c; border-color: rgba(220,38,38,0.32); }
        body.dark-mode .ms-safe { color: #6ee7b7; }
        body.dark-mode .ms-expired { color: #fcd34d; }
        body.dark-mode .ms-suspicious { color: #fdba74; }
        body.dark-mode .ms-danger { color: #fca5a5; }
        @media (max-width: 600px) {
            .ms-row { flex-direction: column; align-items: flex-start; gap: 9px; }
        }

    </style>
</head>
<body>

    <header class="header">
        <a href="index.php" class="header-left">
            <img src="logo.png" alt="MediTrust Logo" class="logo-img">
            <div class="logo-text-container">
                <div class="logo-title"><span class="pharma">Medi</span><span class="secure">Trust</span></div>
                <div class="logo-tagline">Smart Packaging System</div>
            </div>
        </a>
        
        <div class="header-right">
            <a href="index.php" class="btn-scan">
                <i class="fa-solid fa-qrcode"></i> Scan
            </a>
            <a href="logout.php" class="btn-logout">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()">
                <i class="fa-solid fa-moon" id="themeIcon"></i>
            </button>
        </div>
    </header>

    <main class="main-container">
        <div class="form-card">
            <div class="ms-eyebrow">Your account</div>
            <div class="ms-head">
                <div>
                    <h2>My scans</h2>
                    <p class="sub" style="margin-bottom:0;">Every medicine you scanned, newest first, with its result and expiry.</p>
                </div>
                <span class="ms-badge ms-safe"><?= $scan_count ?> scan<?= $scan_count === 1 ? '' : 's' ?></span>
            </div>

            <?php if ($scan_count === 0): ?>
                <div class="empty">
                    <i class="fa-solid fa-box-open"></i>
                    <strong>You have not scanned any medicine yet</strong>
                    Scan a MediTrust code and it will appear here with its result and expiry.
                </div>
            <?php else: ?>
                <div class="ms-list">
                    <?php foreach ($scans as $s): ?>
                        <?php
                            $st = (string) $s['status_result'];
                            $cls = 'ms-safe';
                            if ($st === 'Expired') { $cls = 'ms-expired'; }
                            elseif ($st === 'Suspicious') { $cls = 'ms-suspicious'; }
                            elseif ($st === 'Counterfeit' || $st === 'Dangerous') { $cls = 'ms-danger'; }
                            $exp = $s['expiry_date'];
                            $is_expired = ($exp && $today > $exp);
                            $is_soon = ($exp && !$is_expired && $exp <= $soon);
                        ?>
                        <div class="ms-row">
                            <div>
                                <div class="ms-name"><?= htmlspecialchars($s['product_name']) ?></div>
                                <div class="ms-meta"><?= htmlspecialchars(trim($s['dosage_form'] . ' ' . $s['strength'])) ?> &middot; <?= htmlspecialchars($s['scan_time_local'] ?? $s['scan_timestamp']) ?></div>
                                <?php if ($is_expired): ?>
                                    <div class="ms-warn"><i class="fa-solid fa-triangle-exclamation"></i> Expired on <?= htmlspecialchars($exp) ?> - do not use</div>
                                <?php elseif ($is_soon): ?>
                                    <div class="ms-warn"><i class="fa-solid fa-clock"></i> Expires soon - <?= htmlspecialchars($exp) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="ms-actions">
                                <span class="ms-badge <?= $cls ?>"><?= htmlspecialchars($st) ?></span>
                                <?php if (!empty($s['qr_hash'])): ?>
                                    <a class="ms-leaflet" href="leaflet.php?hash=<?= urlencode($s['qr_hash']) ?>"><i class="fa-solid fa-file-medical"></i> View leaflet</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        // إعدادات الـ Theme
        const themeIcon = document.getElementById('themeIcon');
        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const isDarkMode = document.body.classList.contains('dark-mode');
            themeIcon.className = isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
        }
        if(localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            themeIcon.className = 'fa-solid fa-sun';
        }

        // ==========================================
        // 🚀 نظام التعديل (Edit Logic)
        // ==========================================
        function editReminder(id, medId, dose, time, days) {
            document.getElementById('reminder_id').value = id;
            document.getElementById('medicine_id').value = medId;
            document.getElementById('dose_amount').value = dose;
            
            // صيغة الوقت بتيجي من الداتا بيز 08:00:00 لازم نشيل الثواني عشان الـ input type="time"
            document.getElementById('reminder_time').value = time.substring(0, 5);
            
            // تحديد الأيام المحددة
            let daysArray = days.split(',');
            let checkboxes = document.querySelectorAll('.day-checkbox');
            checkboxes.forEach(cb => {
                cb.checked = daysArray.includes(cb.value);
            });

            // تحويل شكل الفورم للتعديل
            document.getElementById('formTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Edit Reminder';
            let submitBtn = document.getElementById('submitBtn');
            submitBtn.innerHTML = '<i class="fa-solid fa-check"></i> Update Reminder';
            submitBtn.style.background = '#f59e0b'; // لون برتقالي للتحديث
            document.getElementById('cancelEditBtn').style.display = 'block';

            // سكرول لفوق عشان المريض يشوف الفورم
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function cancelEdit() {
            document.getElementById('reminderForm').reset();
            document.getElementById('reminder_id').value = '';
            document.getElementById('formTitle').innerHTML = '<i class="fa-solid fa-clock"></i> Add Reminder';
            
            let submitBtn = document.getElementById('submitBtn');
            submitBtn.innerHTML = '<i class="fa-solid fa-plus"></i> Set Reminder';
            submitBtn.style.background = 'var(--gradient-primary)';
            document.getElementById('cancelEditBtn').style.display = 'none';
        }

        // ==========================================
        // 🚀 نظام التنبيهات الذكي (Alarms)
        // ==========================================
        
        // دالة تشغيل الإشعار والصوت
        function triggerAlarm(title, bodyText) {
            // طلب الإذن لو لسه ماتاخدش
            if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
                Notification.requestPermission();
            }

            // تشغيل صوت الإشعار
            const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
            audio.play().catch(e => console.log("Audio requires user interaction first."));

            // إظهار الإشعار المرئي
            if ("Notification" in window && Notification.permission === "granted") {
                new Notification(title, { body: bodyText, icon: "logo.png" });
            }
        }

        // دالة زرار التست
        function testNotification() {
            if ("Notification" in window && Notification.permission === "default") {
                Notification.requestPermission().then(permission => {
                    if (permission === "granted") triggerAlarm("MediTrust", "Notifications are working perfectly!");
                });
            } else {
                triggerAlarm("MediTrust Test", "Audio and notifications are working perfectly!");
            }
        }

        // 🚀 الـ Tracker اللي بيراقب الساعة كل 30 ثانية
        setInterval(() => {
            const now = new Date();
            let currentHours = String(now.getHours()).padStart(2, '0');
            let currentMinutes = String(now.getMinutes()).padStart(2, '0');
            let currentTimeString = currentHours + ':' + currentMinutes;
            let currentDayStr = String(now.getDay()); // 0 = Sun, 1 = Mon ...

            scheduledReminders.forEach(rem => {
                let remTime = rem.reminder_time.substring(0, 5); // بناخد الساعات والدقايق بس
                let remDays = rem.days_of_week.split(',');

                // لو وقت التذكير بيساوي الوقت الحالي بالظبط واليوم مطابق
                if (remTime === currentTimeString && remDays.includes(currentDayStr)) {
                    
                    // المتغير ده عشان نضمن إن الجرس يضرب مرة واحدة بس في الدقيقة دي
                    let alarmKey = "ring_" + rem.id + "_" + now.toDateString() + "_" + currentTimeString;
                    
                    if (!localStorage.getItem(alarmKey)) {
                        triggerAlarm("Time for: " + rem.product_name, "Dose: " + rem.dose_amount);
                        localStorage.setItem(alarmKey, "true"); // سجلناه عشان ميضربش تاني في نفس الدقيقة
                    }
                }
            });
        }, 30000); // 30,000 ملي ثانية = 30 ثانية
    </script>
</body>
</html>
