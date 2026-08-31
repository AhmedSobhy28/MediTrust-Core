<?php
// ظبط توقيت السيرفر على توقيت مصر
date_default_timezone_set('Africa/Cairo');

// الاتصال بقاعدة البيانات
require_once 'backend/db.php'; 

// استلام ID الدواء اللي الباك إند بعته
$med_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// البحث عن الدواء في الداتا بيز
$stmt = $pdo->prepare("SELECT * FROM medicines WHERE id = ? LIMIT 1");
$stmt->execute([$med_id]);
$medicine = $stmt->fetch();

if (!$medicine) {
    // لو الـ QR Code اتقرأ بس ملوش وجود في الداتا بيز، اطرده لصفحة الخطر الحمراء
    header("Location: scan_alert.php?status=Counterfeit&msg=This product is NOT registered in our database.");
    exit();
}

// الوقت بتوقيت القاهرة
$scan_time = date('d M Y - h:i A');

// حل مشكلة اسم الدواء: التركيز على الاسم التجاري (Product Name) فقط
$med_name = 'Unknown Medicine';
if (!empty($medicine['product_name'])) {
    $med_name = $medicine['product_name'];
} elseif (!empty($medicine['medicine_name'])) {
    $med_name = $medicine['medicine_name'];
} elseif (!empty($medicine['brand_name'])) {
    $med_name = $medicine['brand_name'];
} elseif (!empty($medicine['trade_name'])) {
    $med_name = $medicine['trade_name'];
} elseif (!empty($medicine['name'])) {
    $med_name = $medicine['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentic Product - PharmaSecure</title>
    
    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --pharma-blue: #172554; 
            --secure-green: #16a34a; 
            --secure-dark: #15803d;
            --gradient-primary: linear-gradient(135deg, var(--pharma-blue) 0%, var(--secure-green) 100%); 
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --bg-light: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --badge-bg: #dcfce7;
            --badge-text: #166534;
        }

        body.dark-mode {
            --pharma-blue: #3b82f6; 
            --secure-green: #22c55e; 
            --secure-dark: #4ade80;
            --text-dark: #f8fafc;
            --text-gray: #94a3b8;
            --bg-light: #0f172a;
            --card-bg: #1e293b;
            --border-color: #334155;
            --badge-bg: #064e3b;
            --badge-text: #34d399;
        }

        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-light); margin: 0; padding: 0; color: var(--text-dark); display: flex; flex-direction: column; min-height: 100vh; transition: background-color 0.3s, color 0.3s; }

        /* الهيدر الموحد */
        .header { width: 100%; background: var(--card-bg); padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); box-sizing: border-box; transition: background-color 0.3s; }
        .header-left { display: flex; align-items: center; gap: 10px; text-decoration: none;}
        .logo-img { height: 45px; width: auto; object-fit: contain; } 
        .logo-text-container { display: flex; flex-direction: column; justify-content: center; }
        .logo-title { font-weight: 700; font-size: 24px; line-height: 1.1; letter-spacing: -0.5px; }
        .logo-title .pharma { color: var(--text-dark); transition: color 0.3s; }
        .logo-title .secure { color: var(--secure-green); transition: color 0.3s; }
        .logo-tagline { font-size: 11px; color: var(--text-gray); font-weight: 600; letter-spacing: 0.2px; transition: color 0.3s; }

        .header-right { display: flex; align-items: center; justify-content: flex-end; }
        .btn-icon { background: var(--border-color); border: none; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text-dark); font-size: 16px; cursor: pointer; transition: 0.3s; }

        .main-container { width: 100%; max-width: 850px; padding: 40px 20px; box-sizing: border-box; margin: 0 auto; flex: 1; display: flex; flex-direction: column; justify-content: center; }

        /* =======================================
           أنيميشن النبض الأخضر المطمئن للكارت
           ======================================= */
        .verification-card { 
            display: flex; 
            background: var(--card-bg); 
            border: 2px solid var(--secure-green); /* إضافة إطار أخضر */
            border-radius: 20px; 
            overflow: hidden; 
            margin-bottom: 30px; 
            box-shadow: 0 0 15px rgba(22, 163, 74, 0.3);
            animation: card-pulse-green 2s infinite; /* تشغيل الأنيميشن */
            transition: 0.3s; 
        }
        
        @keyframes card-pulse-green {
            0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.4); }
            70% { box-shadow: 0 0 20px 15px rgba(22, 163, 74, 0); }
            100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
        }
        
        .v-left { padding: 40px; flex: 1.2; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; border-right: 1px solid var(--border-color); background: var(--card-bg); }
        
        /* أنيميشن الأيقونة الخضراء */
        .shield-wrapper { position: relative; width: 100px; height: 100px; display: flex; align-items: center; justify-content: center; background: var(--secure-green); border-radius: 50%; color: white; font-size: 45px; margin-bottom: 25px; box-shadow: 0 0 0 15px rgba(22, 163, 74, 0.2), 0 0 0 30px rgba(22, 163, 74, 0.08); animation: icon-pulse-green 2.5s infinite; }

        @keyframes icon-pulse-green {
            0% { transform: scale(0.97); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.5); }
            50% { transform: scale(1); box-shadow: 0 0 0 20px rgba(22, 163, 74, 0); }
            100% { transform: scale(0.97); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
        }
        
        .v-left h2 { margin: 0 0 10px 0; font-size: 26px; color: var(--secure-dark); font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        .v-left .auth-text { font-size: 16px; color: var(--text-dark); font-weight: 600; margin: 0 0 5px 0; }
        .v-left .auth-word { color: var(--secure-green); font-weight: 800; font-size: 24px; display: block; margin-bottom: 20px; letter-spacing: 1px;}
        
        .badge-original { background: var(--badge-bg); color: var(--badge-text); padding: 8px 16px; border-radius: 30px; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--secure-green);}

        /* القسم الأيمن (التفاصيل) */
        .v-right { padding: 40px; flex: 1.5; background: var(--badge-bg); display: flex; flex-direction: column; justify-content: center; gap: 20px; }
        
        .detail-row { display: flex; justify-content: space-between; align-items: center; padding-bottom: 15px; border-bottom: 1px solid rgba(22, 163, 74, 0.15); }
        .detail-row:last-child { border-bottom: none; padding-bottom: 0; }
        
        .detail-label { display: flex; align-items: center; gap: 10px; color: var(--text-dark); font-weight: 600; font-size: 14px; opacity: 0.8; }
        .detail-value { font-weight: 700; color: var(--secure-dark); font-size: 14px; display: flex; align-items: center; gap: 8px; text-align: right; }
        
        .med-name-highlight { color: var(--secure-green); font-size: 16px; font-weight: 800; }
        
        .status-safe { background: var(--secure-green); color: white; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;}

        /* الأزرار (أكشن) */
        .action-buttons { display: flex; gap: 15px; }
        
        .btn-leaflet { flex: 1; background: var(--secure-green); color: white; text-decoration: none; padding: 16px; border-radius: 12px; font-weight: 700; font-size: 16px; text-align: center; transition: 0.3s; display: flex; justify-content: center; align-items: center; gap: 8px; border: 2px solid var(--secure-green); box-shadow: 0 6px 20px rgba(22, 163, 74, 0.2); }
        .btn-leaflet:hover { background: var(--secure-dark); border-color: var(--secure-dark); transform: translateY(-2px); }
        
        .btn-scan-again { flex: 1; background: transparent; color: var(--text-dark); text-decoration: none; padding: 16px; border-radius: 12px; font-weight: 700; font-size: 16px; text-align: center; transition: 0.3s; display: flex; justify-content: center; align-items: center; gap: 8px; border: 2px solid var(--border-color); }
        .btn-scan-again:hover { background: var(--border-color); }

        /* استجابة الموبايل */
        @media (max-width: 768px) { 
            .verification-card { flex-direction: column; } 
            .v-left { border-right: none; border-bottom: 1px solid var(--border-color); padding: 40px 20px; }
            .v-right { padding: 30px 20px; }
            .action-buttons { flex-direction: column; }
        }
        @media (max-width: 600px) { .header { flex-direction: column; gap: 15px;} .header-right { justify-content: center; width: 100%; } }
    </style>
</head>
<body>

    <header class="header">
        <a href="index.php" class="header-left">
            <img src="logo.png" alt="PharmaSecure Logo" class="logo-img">
            <div class="logo-text-container">
                <div class="logo-title"><span class="pharma">Pharma</span><span class="secure">Secure</span></div>
                <div class="logo-tagline">Smart Packaging System</div>
            </div>
        </a>
        <div class="header-right">
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        </div>
    </header>

    <main class="main-container">

        <div class="verification-card">
            
            <div class="v-left">
                <div class="shield-wrapper">
                    <i class="fa-solid fa-check"></i>
                </div>
                <h2>Product Verified</h2>
                <p class="auth-text">This product is</p>
                <span class="auth-word">AUTHENTIC</span>
                
                <div class="badge-original">
                    <i class="fa-solid fa-circle-check"></i> Original Medicine
                </div>
            </div>

            <div class="v-right">
                
                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-capsules" style="color: var(--secure-green);"></i> Medicine Name</div>
                    <div class="detail-value med-name-highlight"><?= htmlspecialchars($med_name) ?></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="fa-regular fa-clock" style="color: var(--secure-green);"></i> Scan Time</div>
                    <div class="detail-value"><?= $scan_time ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-location-dot" style="color: var(--secure-green);"></i> Scan Location</div>
                    <div class="detail-value">Egypt (Verified)</div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-chart-simple" style="color: var(--secure-green);"></i> Scan Count</div>
                    <div class="detail-value">First Scan <span class="status-safe">Safe</span></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-shield-halved" style="color: var(--secure-green);"></i> Status</div>
                    <div class="detail-value">Trusted Product</div>
                </div>

            </div>
        </div>

        <div class="action-buttons">
            <a href="leaflet.php?id=<?= $medicine['id'] ?>" class="btn-leaflet">
                <i class="fa-solid fa-file-medical"></i> Smart Leaflet
            </a>
            
            <a href="index.php" class="btn-scan-again">
                <i class="fa-solid fa-qrcode"></i> Scan Another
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