<?php
// ظبط التوقيت
date_default_timezone_set('Africa/Cairo');
$scan_time = date('d M Y - h:i A');

require_once 'backend/db.php';
require_once 'backend/links.php';

// مفيش أي نص جاي من اللينك بيتعرض هنا، كله بيتقرأ من الداتا بيز
// عشان محدش يقدر يبعت لينك فيه تحذير مغشوش بكلام من عنده
$hash = meditrust_hash_from_payload(isset($_GET['hash']) ? $_GET['hash'] : '');
$system_error = isset($_GET['err']);
$unknown_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$status_title = 'DANGEROUS';
$alert_msg = 'Unknown Product. Possible Counterfeit Product.';
$scanned_hash = ($hash !== '') ? $hash : 'Unrecognized Hash';
$scan_count = 1;

if ($system_error) {
    // الخطأ جاي من السيرفر مش من كود اتقرأ
    $status_title = 'System Error';
    $alert_msg = 'Unrecognized format or connection error.';
} elseif ($hash !== '') {
    try {
        $stmt = $pdo->prepare("SELECT id, medicine_id FROM qr_codes WHERE qr_hash = ? LIMIT 1");
        $stmt->execute([$hash]);
        $qr_row = $stmt->fetch();

        if (!$qr_row) {
            // الكود مش متسجل خالص
            $status_title = 'Counterfeit';
            $alert_msg = 'This product is NOT registered in our database. Possible counterfeit - do not use.';
            $cnt = $pdo->prepare("SELECT COUNT(*) FROM unknown_scans WHERE qr_hash = ?");
            $cnt->execute([$hash]);
            $scan_count = max(1, (int) $cnt->fetchColumn());
        } else {
            // الكود متسجل، فلو وصلنا للصفحة دي يبقى فيه شك في مكان المسح بس
            $chk = $pdo->prepare("SELECT COUNT(*) FROM scan_history WHERE qr_code_id = ? AND ip_address <> ? AND scan_timestamp >= (NOW() - INTERVAL 24 HOUR)");
            $chk->execute([(int) $qr_row['id'], isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '']);
            if ((int) $chk->fetchColumn() === 0) {
                // مفيش شك حقيقي، يبقى مينفعش نعرض تحذير
                header('Location: scan_result.php?id=' . (int) $qr_row['medicine_id']);
                exit;
            }
            $status_title = 'Suspicious';
            $alert_msg = 'This code was scanned from a different location in the last 24 hours. Check the box before use.';
            $cnt = $pdo->prepare("SELECT COUNT(*) FROM scan_history WHERE qr_code_id = ?");
            $cnt->execute([(int) $qr_row['id']]);
            $scan_count = max(1, (int) $cnt->fetchColumn());
        }
    } catch (Throwable $e) {
        error_log('MediTrust scan_alert lookup failed: ' . $e->getMessage());
        $status_title = 'System Error';
        $alert_msg = 'The verification service is busy. Please scan again.';
    }
} elseif ($unknown_id > 0) {
    // scan_result مالقاش دوا بالـ id ده
    $status_title = 'Counterfeit';
    $alert_msg = 'This product is NOT registered in our database. Possible counterfeit - do not use.';
} else {
    // مفيش أي مرجع نعرض عليه تحذير
    header('Location: index.php');
    exit;
}

// تحديد اللون: لو الحالة Suspicious يقلب أصفر محمر (Amber)
$is_suspicious = ($status_title === 'Suspicious');
$theme_class = $is_suspicious ? 'theme-suspicious' : 'theme-danger';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warning - <?= $status_title ?></title>
    
    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --pharma-blue: #172554; 
            
            /* الألوان الافتراضية (الأحمر الصريح - Danger) */
            --danger-rgb: 220, 38, 38; 
            --danger-red: #dc2626; 
            --danger-dark: #991b1b; 
            --badge-bg: #fef2f2;
            --badge-text: #b91c1c;

            --text-dark: #1e293b;
            --text-gray: #64748b;
            --bg-light: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
        }

        /* حالة الـ Suspicious (الأصفر المحمر - Amber) */
        body.theme-suspicious {
            --danger-rgb: 249, 115, 22; 
            --danger-red: #f97316; 
            --danger-dark: #c2410c; 
            --badge-bg: #fff7ed; 
            --badge-text: #c2410c;
        }

        body.dark-mode {
            --pharma-blue: #3b82f6; 
            --danger-rgb: 239, 68, 68;
            --danger-red: #ef4444; 
            --danger-dark: #fca5a5;
            --badge-bg: #450a0a;
            --badge-text: #fca5a5;
            --text-dark: #f8fafc;
            --text-gray: #94a3b8;
            --bg-light: #0f172a;
            --card-bg: #1e293b;
            --border-color: #334155;
        }

        body.dark-mode.theme-suspicious {
            --danger-rgb: 251, 146, 60;
            --danger-red: #fb923c; 
            --danger-dark: #fed7aa; 
            --badge-bg: #431407; 
            --badge-text: #fed7aa;
        }

        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-light); margin: 0; padding: 0; color: var(--text-dark); display: flex; flex-direction: column; min-height: 100vh; transition: background-color 0.3s, color 0.3s; }

        .header { width: 100%; background: var(--card-bg); padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); box-sizing: border-box; }
        .header-left { display: flex; align-items: center; gap: 10px; text-decoration: none;}
        .logo-img { height: 45px; width: auto; object-fit: contain; } 
        .logo-text-container { display: flex; flex-direction: column; justify-content: center; }
        .logo-title { font-weight: 700; font-size: 24px; line-height: 1.1; letter-spacing: -0.5px; }
        .logo-title .pharma { color: var(--text-dark); }
        .logo-title .secure { color: #16a34a; }
        .logo-tagline { font-size: 11px; color: var(--text-gray); font-weight: 600; }

        .header-right { display: flex; align-items: center; justify-content: flex-end; }
        .btn-icon { background: var(--border-color); border: none; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text-dark); font-size: 16px; cursor: pointer; transition: 0.3s; }

        .main-container { width: 100%; max-width: 850px; padding: 40px 20px; box-sizing: border-box; margin: 0 auto; flex: 1; display: flex; flex-direction: column; justify-content: center; }

        .verification-card { 
            display: flex; 
            flex-direction: column; 
            background: var(--card-bg); 
            border: 2px solid var(--danger-red); 
            border-radius: 20px; 
            overflow: hidden; 
            margin-bottom: 30px; 
            box-shadow: 0 0 15px rgba(var(--danger-rgb), 0.4);
            animation: card-pulse 1.5s infinite; 
            transition: 0.3s;
        }
        
        @keyframes card-pulse {
            0% { box-shadow: 0 0 0 0 rgba(var(--danger-rgb), 0.6); }
            70% { box-shadow: 0 0 20px 15px rgba(var(--danger-rgb), 0); }
            100% { box-shadow: 0 0 0 0 rgba(var(--danger-rgb), 0); }
        }
        
        .v-left { padding: 40px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; border-bottom: 1px solid rgba(var(--danger-rgb), 0.2); background: var(--card-bg); }
        
        .shield-wrapper { position: relative; width: 100px; height: 100px; display: flex; align-items: center; justify-content: center; background: var(--danger-red); border-radius: 50%; color: white; font-size: 45px; margin-bottom: 25px; box-shadow: 0 0 0 15px rgba(var(--danger-rgb), 0.2), 0 0 0 30px rgba(var(--danger-rgb), 0.08); animation: icon-pulse 2s infinite; }
        
        @keyframes icon-pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(var(--danger-rgb), 0.4); }
            70% { transform: scale(1); box-shadow: 0 0 0 20px rgba(var(--danger-rgb), 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(var(--danger-rgb), 0); }
        }

        .v-left h2 { margin: 0 0 10px 0; font-size: 26px; color: var(--danger-dark); font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
        .v-left .auth-text { font-size: 16px; color: var(--text-dark); font-weight: 600; margin: 0 0 20px 0; line-height: 1.5; }
        .badge-danger { background: var(--badge-bg); color: var(--badge-text); padding: 8px 16px; border-radius: 30px; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--danger-red); }

        .v-right { padding: 30px 20px; background: var(--badge-bg); display: flex; flex-direction: column; gap: 20px; }
        
        .detail-row { display: flex; justify-content: space-between; align-items: center; padding-bottom: 15px; border-bottom: 1px solid rgba(var(--danger-rgb), 0.15); }
        .detail-row:last-child { border-bottom: none; padding-bottom: 0; }
        .detail-label { display: flex; align-items: center; gap: 10px; color: var(--text-dark); font-weight: 600; font-size: 14px; opacity: 0.8; }
        .detail-value { font-weight: 700; color: var(--danger-dark); font-size: 14px; text-align: right; word-break: break-all; max-width: 60%; line-height: 1.4; }
        .hash-code { color: var(--danger-red); font-family: monospace; font-size: 15px; }
        .status-danger-tag { background: var(--danger-red); color: white; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .scan-count-badge { background: var(--danger-dark); color: white; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-left: 6px; }

        .action-buttons { display: flex; flex-direction: column; gap: 15px; }
        .btn-scan-again { background: var(--danger-red); color: white; text-decoration: none; padding: 16px; border-radius: 12px; font-weight: 700; font-size: 16px; text-align: center; transition: 0.3s; display: flex; justify-content: center; align-items: center; gap: 8px; box-shadow: 0 6px 20px rgba(var(--danger-rgb), 0.3); }
        .btn-scan-again:hover { background: var(--danger-dark); transform: translateY(-2px); }
        .btn-home { background: transparent; color: var(--text-dark); text-decoration: none; padding: 16px; border-radius: 12px; font-weight: 700; font-size: 16px; text-align: center; transition: 0.3s; display: flex; justify-content: center; align-items: center; gap: 8px; border: 2px solid var(--border-color); }
        .btn-home:hover { background: var(--border-color); }

        @media (max-width: 600px) { .header { flex-direction: column; gap: 15px;} }
            /* pnav */
        .pnav { display:inline-flex; align-items:center; gap:6px; text-decoration:none; padding:6px 14px; border-radius:8px;
                font-size:14px; font-weight:600; border:2px solid var(--secure-green); color:var(--secure-green); transition:.25s; }
        .pnav:hover { background:var(--secure-green); color:#0B0B0C; }
        .pnav-warn { border-color:#f59e0b; color:#f59e0b; }
        .pnav-warn:hover { background:#f59e0b; color:#0B0B0C; }
        .pnav-out { border-color:#ef4444; color:#ef4444; }
        .pnav-out:hover { background:#ef4444; color:#fff; }
    
        @media (max-width: 640px) {
            .header { flex-wrap: wrap !important; row-gap: 10px; }
            .header-right { width: 100%; justify-content: flex-end; flex-wrap: wrap; gap: 8px !important; }
            .pnav { padding: 5px 10px !important; font-size: 12.5px !important; }
            .pnav i { font-size: 12px !important; }
        }
    </style>
<style>/* state-glow */
@keyframes alert-glow-red { 0%, 100% { box-shadow: 0 18px 50px rgba(239,68,68,0.16), 0 0 0 0 rgba(239,68,68,0); border-color: rgba(239,68,68,0.30); } 50% { box-shadow: 0 18px 50px rgba(239,68,68,0.28), 0 0 26px 3px rgba(239,68,68,0.32); border-color: rgba(239,68,68,0.62); } }
@keyframes alert-glow-amber { 0%, 100% { box-shadow: 0 18px 50px rgba(245,158,11,0.16), 0 0 0 0 rgba(245,158,11,0); border-color: rgba(245,158,11,0.30); } 50% { box-shadow: 0 18px 50px rgba(245,158,11,0.28), 0 0 26px 3px rgba(245,158,11,0.32); border-color: rgba(245,158,11,0.62); } }
.verification-card { animation: alert-glow-red 2.4s ease-in-out infinite; border-color: rgba(239,68,68,0.30); }
body.theme-warning .verification-card { animation: alert-glow-amber 2.4s ease-in-out infinite; border-color: rgba(245,158,11,0.30); }
@media (prefers-reduced-motion: reduce) {
  .verification-card { animation: none; box-shadow: 0 18px 50px rgba(239,68,68,0.20), 0 0 20px 2px rgba(239,68,68,0.22); border-color: rgba(239,68,68,0.55); }
  body.theme-warning .verification-card { animation: none; box-shadow: 0 18px 50px rgba(245,158,11,0.20), 0 0 20px 2px rgba(245,158,11,0.24); border-color: rgba(245,158,11,0.55); }
}
</style></head>
<body class="<?= $theme_class ?>">

    <header class="header">
        <a href="index.php" class="header-left">
            <img src="logo.png" alt="MediTrust Logo" class="logo-img">
            <div class="logo-text-container">
                <div class="logo-title"><span class="pharma">Medi</span><span class="secure">Trust</span></div>
                <div class="logo-tagline">Smart Packaging System</div>
            </div>
        </a>
        <div class="header-right">
            <a href="index.php" class="pnav"><i class="fa-solid fa-qrcode"></i> Scan</a>
            <a href="my_scans.php" class="pnav"><i class="fa-solid fa-clock-rotate-left"></i> My scans</a>
            <a href="reminders.php" class="pnav pnav-warn"><i class="fa-solid fa-bell"></i> Reminders</a>
            <a href="logout.php" class="pnav pnav-out"><i class="fa-solid fa-right-from-bracket"></i> Log out</a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        </div>
    </header>

    <main class="main-container">
        <div class="verification-card">
            <div class="v-left">
                <div class="shield-wrapper">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <h2><?= $status_title ?></h2>
                <p class="auth-text"><?= $alert_msg ?></p>
                
                <div class="badge-danger">
                    <i class="fa-solid fa-circle-xmark"></i> <?= $is_suspicious ? 'Unusual Activity Detected' : 'Possible Counterfeit Product' ?>
                </div>
            </div>

            <div class="v-right">
                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-qrcode" style="color: var(--danger-red);"></i> Scanned Code</div>
                    <div class="detail-value hash-code"><?= $scanned_hash ?></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="fa-regular fa-clock" style="color: var(--danger-red);"></i> Scan Time</div>
                    <div class="detail-value"><?= $scan_time ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-location-dot" style="color: var(--danger-red);"></i> Scan Location</div>
                    <div class="detail-value">Egypt</div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-chart-simple" style="color: var(--danger-red);"></i> Scan Count</div>
                    <div class="detail-value">
                        <?= $scan_count ?> <?= $scan_count > 1 ? 'Times' : 'Time' ?> 
                        <span class="scan-count-badge">Flagged</span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-shield-halved" style="color: var(--danger-red);"></i> Status</div>
                    <div class="detail-value"><span class="status-danger-tag"><?= $is_suspicious ? 'Suspicious' : 'Danger' ?></span></div>
                </div>
            </div>
        </div>

        <div class="action-buttons">
            <a href="index.php" class="btn-scan-again">
                <i class="fa-solid fa-qrcode"></i> Scan Another Product
            </a>
            <a href="index.php" class="btn-home">
                <i class="fa-solid fa-house"></i> Return to Home
            </a>
        </div>
    </main>

    <script>
        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const isDarkMode = document.body.classList.contains('dark-mode');
            document.getElementById('themeIcon').className = isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
        }
        if(localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            document.getElementById('themeIcon').className = 'fa-solid fa-sun';
        }
    </script>
</body>
</html>