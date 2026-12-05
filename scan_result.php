<?php
// ظبط توقيت السيرفر على توقيت مصر
date_default_timezone_set('Africa/Cairo');

// الاتصال بقاعدة البيانات
require_once 'backend/db.php'; 

// استلام ID الدواء اللي الباك اند بعته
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

// ---- الحالة والتحقق: منطق مشترك مع leaflet.php ----
require_once 'backend/verdict.php';
$verdict = meditrust_verdict($pdo, $medicine);
extract($verdict, EXTR_OVERWRITE);

// leaflet is reached by QR hash, not by sequential id
$leaflet_hash = null;
try {
    $lh = $pdo->prepare("SELECT qr_hash FROM qr_codes WHERE medicine_id = ? ORDER BY (expiry_date IS NULL), expiry_date DESC LIMIT 1");
    $lh->execute([$med_id]);
    $leaflet_hash = $lh->fetchColumn();
} catch (Throwable $e) {
    error_log('MediTrust scan_result leaflet hash failed: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verified Medicine - MediTrust</title>

    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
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
            --eyebrow: #0e7490;
        }

        body.dark-mode {
            --pharma-blue: #3b82f6;
            --secure-green: #22c55e;
            --text-dark: #f8fafc;
            --text-gray: #94a3b8;
            --bg-light: #0f172a;
            --card-bg: #1e293b;
            --border-color: #334155;
            --logo-text-pharma: #f8fafc;
            --eyebrow: #22d3ee;
        }

        * { box-sizing: border-box; }

        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-light); margin: 0; padding: 0; color: var(--text-dark); display: flex; flex-direction: column; min-height: 100vh; transition: background-color 0.3s, color 0.3s; }

        /* الهيدر الموحد */
        .header { width: 100%; background: var(--card-bg); padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: background-color 0.3s; }
        .header-left { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .logo-img { height: 45px; width: auto; object-fit: contain; }
        .logo-text-container { display: flex; flex-direction: column; justify-content: center; }
        .logo-title { font-weight: 700; font-size: 24px; line-height: 1.1; letter-spacing: -0.5px; color: var(--logo-text-pharma); transition: color 0.3s; }
        .logo-title .accent { color: var(--secure-green); }
        .logo-tagline { font-size: 11px; color: var(--text-gray); font-weight: 600; letter-spacing: 0.2px; transition: color 0.3s; }
        .header-right { display: flex; align-items: center; gap: 10px; justify-content: flex-end; }

        .btn-scan {
            background-color: transparent; border: 2px solid var(--secure-green); color: var(--secure-green);
            text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600;
            display: flex; align-items: center; gap: 6px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .btn-scan:hover { background-color: var(--secure-green); color: white; transform: translateY(-4px); box-shadow: 0 10px 20px rgba(22, 163, 74, 0.3); }

        .btn-icon { background: var(--border-color); border: none; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text-dark); font-size: 16px; cursor: pointer; transition: 0.3s; }
        .btn-icon:hover { transform: translateY(-2px); }

        /* المحتوى الرئيسي */
        .main-container { width: 100%; max-width: 900px; padding: 34px 20px 40px; margin: 0 auto; flex: 1; display: flex; flex-direction: column; justify-content: center; }

        /* الكارت الرئيسي */
        .verification-card {
            position: relative;
            display: flex;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            overflow: hidden;
            margin-bottom: 22px;
            box-shadow: 0 18px 50px rgba(15,23,42,0.08);
            transition: 0.3s;
        }
        .verification-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #22d3ee, #34d399); }

        /* نبضة لون حوالين الكارت حسب حالة المسحة */
        @keyframes card-glow-safe { 0%, 100% { box-shadow: 0 18px 50px rgba(16,185,129,0.16), 0 0 0 0 rgba(16,185,129,0); border-color: rgba(16,185,129,0.30); } 50% { box-shadow: 0 18px 50px rgba(16,185,129,0.26), 0 0 26px 3px rgba(16,185,129,0.30); border-color: rgba(16,185,129,0.62); } }
        @keyframes card-glow-expired { 0%, 100% { box-shadow: 0 18px 50px rgba(245,158,11,0.16), 0 0 0 0 rgba(245,158,11,0); border-color: rgba(245,158,11,0.30); } 50% { box-shadow: 0 18px 50px rgba(245,158,11,0.26), 0 0 26px 3px rgba(245,158,11,0.32); border-color: rgba(245,158,11,0.62); } }
        @keyframes card-glow-suspicious { 0%, 100% { box-shadow: 0 18px 50px rgba(234,88,12,0.16), 0 0 0 0 rgba(234,88,12,0); border-color: rgba(234,88,12,0.30); } 50% { box-shadow: 0 18px 50px rgba(234,88,12,0.26), 0 0 26px 3px rgba(234,88,12,0.32); border-color: rgba(234,88,12,0.62); } }
        @keyframes card-glow-counterfeit { 0%, 100% { box-shadow: 0 18px 50px rgba(220,38,38,0.16), 0 0 0 0 rgba(220,38,38,0); border-color: rgba(220,38,38,0.30); } 50% { box-shadow: 0 18px 50px rgba(220,38,38,0.26), 0 0 26px 3px rgba(220,38,38,0.32); border-color: rgba(220,38,38,0.62); } }
        .verification-card.state-safe { animation: card-glow-safe 2.4s ease-in-out infinite; border-color: rgba(16,185,129,0.30); }
        .verification-card.state-expired { animation: card-glow-expired 2.4s ease-in-out infinite; border-color: rgba(245,158,11,0.30); }
        .verification-card.state-suspicious { animation: card-glow-suspicious 2.4s ease-in-out infinite; border-color: rgba(234,88,12,0.30); }
        .verification-card.state-counterfeit { animation: card-glow-counterfeit 2.4s ease-in-out infinite; border-color: rgba(220,38,38,0.30); }
        @media (prefers-reduced-motion: reduce) {
            .verification-card.state-safe, .verification-card.state-expired, .verification-card.state-suspicious, .verification-card.state-counterfeit { animation: none; }
            .verification-card.state-safe { box-shadow: 0 18px 50px rgba(16,185,129,0.20), 0 0 20px 2px rgba(16,185,129,0.22); border-color: rgba(16,185,129,0.55); }
            .verification-card.state-expired { box-shadow: 0 18px 50px rgba(245,158,11,0.20), 0 0 20px 2px rgba(245,158,11,0.24); border-color: rgba(245,158,11,0.55); }
            .verification-card.state-suspicious { box-shadow: 0 18px 50px rgba(234,88,12,0.20), 0 0 20px 2px rgba(234,88,12,0.24); border-color: rgba(234,88,12,0.55); }
            .verification-card.state-counterfeit { box-shadow: 0 18px 50px rgba(220,38,38,0.20), 0 0 20px 2px rgba(220,38,38,0.24); border-color: rgba(220,38,38,0.55); }
        }

        .v-left { padding: 38px 32px; flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; border-right: 1px solid var(--border-color); }
        .shield-wrapper { position: relative; width: 88px; height: 88px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #0e7490, #10b981); border-radius: 50%; color: white; font-size: 38px; margin-bottom: 22px; animation: icon-pulse-green 2.5s infinite; }
        @keyframes icon-pulse-green {
            0% { box-shadow: 0 0 0 0 rgba(16,185,129,0.45); }
            70% { box-shadow: 0 0 0 18px rgba(16,185,129,0); }
            100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); }
        }
        .v-left h2 { margin: 0 0 8px 0; font-size: 26px; color: var(--text-dark); font-weight: 700; letter-spacing: -0.025em; }
        .v-left .auth-text { font-size: 13px; color: var(--text-gray); font-weight: 500; margin: 0 0 14px 0; }

        .badge-original { display: inline-flex; align-items: center; gap: 8px; background: rgba(16,185,129,0.10); color: #0e7490; border: 1px solid rgba(16,185,129,0.30); border-radius: 999px; padding: 7px 14px; font-family: 'JetBrains Mono', monospace; font-size: 11.5px; letter-spacing: 0.02em; font-weight: 500; }
        .badge-original .pulse { width: 7px; height: 7px; border-radius: 50%; background: #10b981; box-shadow: 0 0 0 0 rgba(16,185,129,0.7); animation: pu 2s infinite; }
        @keyframes pu { 70% { box-shadow: 0 0 0 8px rgba(16,185,129,0); } 100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); } }

        /* القسم الأيمن (التفاصيل) */
        .v-right { padding: 32px; flex: 1.35; display: flex; flex-direction: column; justify-content: center; gap: 2px; }
        .detail-row { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 13px 0; border-bottom: 1px solid var(--border-color); }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { display: flex; align-items: center; gap: 10px; color: var(--text-gray); font-weight: 600; font-size: 13px; }
        .detail-label i { color: #0e7490; }
        .detail-value { font-weight: 600; color: var(--text-dark); font-size: 14px; text-align: right; display: flex; align-items: center; gap: 8px; }
        .med-name-highlight { font-size: 16px; font-weight: 700; letter-spacing: -0.01em; }
        .status-safe { background: rgba(16,185,129,0.12); color: #047857; border: 1px solid rgba(16,185,129,0.30); padding: 3px 9px; border-radius: 999px; font-family: 'JetBrains Mono', monospace; font-size: 10.5px; letter-spacing: 0.08em; text-transform: uppercase; }
        .status-warn { background: rgba(245,158,11,0.14); color: #b45309; border: 1px solid rgba(245,158,11,0.35); padding: 3px 9px; border-radius: 999px; font-family: 'JetBrains Mono', monospace; font-size: 10.5px; letter-spacing: 0.08em; text-transform: uppercase; }
        .status-danger { background: rgba(220,38,38,0.12); color: #b91c1c; border: 1px solid rgba(220,38,38,0.32); padding: 3px 9px; border-radius: 999px; font-family: 'JetBrains Mono', monospace; font-size: 10.5px; letter-spacing: 0.08em; text-transform: uppercase; }

        /* الحالة بتتحكم في شكل الكارت كله */
        .state-suspicious .shield-wrapper { background: linear-gradient(135deg, #b45309, #f59e0b); animation: icon-pulse-amber 2.5s infinite; }
        .state-counterfeit .shield-wrapper { background: linear-gradient(135deg, #991b1b, #dc2626); animation: icon-pulse-red 2.5s infinite; }
        @keyframes icon-pulse-amber {
            0% { box-shadow: 0 0 0 0 rgba(245,158,11,0.45); }
            70% { box-shadow: 0 0 0 18px rgba(245,158,11,0); }
            100% { box-shadow: 0 0 0 0 rgba(245,158,11,0); }
        }
        @keyframes icon-pulse-red {
            0% { box-shadow: 0 0 0 0 rgba(220,38,38,0.45); }
            70% { box-shadow: 0 0 0 18px rgba(220,38,38,0); }
            100% { box-shadow: 0 0 0 0 rgba(220,38,38,0); }
        }
        .state-suspicious .verification-card::before, .state-suspicious.verification-card::before { background: linear-gradient(90deg, #f59e0b, #f97316); }
        .state-counterfeit .verification-card::before, .state-counterfeit.verification-card::before { background: linear-gradient(90deg, #dc2626, #ef4444); }
        .state-suspicious .badge-original { background: rgba(245,158,11,0.12); color: #b45309; border-color: rgba(245,158,11,0.35); }
        .state-suspicious .badge-original .pulse { background: #f59e0b; }
        .state-counterfeit .badge-original { background: rgba(220,38,38,0.10); color: #b91c1c; border-color: rgba(220,38,38,0.30); }
        .state-counterfeit .badge-original .pulse { background: #dc2626; }
        .state-suspicious .btn-leaflet { background: linear-gradient(135deg, #b45309, #f59e0b); box-shadow: 0 10px 24px rgba(180,83,9,0.22); }
        .state-counterfeit .btn-leaflet { background: linear-gradient(135deg, #991b1b, #dc2626); box-shadow: 0 10px 24px rgba(153,27,27,0.22); }
        .state-suspicious .btn-scan-again { border-color: rgba(245,158,11,0.45); color: #b45309; }
        .state-counterfeit .btn-scan-again { border-color: rgba(220,38,38,0.45); color: #b91c1c; }
        .state-suspicious .v-left h2 { color: #b45309; }
        .state-counterfeit .v-left h2 { color: #b91c1c; }
        body.dark-mode .status-danger { background: rgba(248,113,113,0.14); color: #fca5a5; border-color: rgba(248,113,113,0.30); }
        body.dark-mode .state-suspicious .v-left h2 { color: #fbbf24; }
        body.dark-mode .state-counterfeit .v-left h2 { color: #f87171; }
        body.dark-mode .state-suspicious .badge-original { background: rgba(245,158,11,0.14); color: #fcd34d; border-color: rgba(245,158,11,0.35); }
        body.dark-mode .state-counterfeit .badge-original { background: rgba(220,38,38,0.16); color: #fca5a5; border-color: rgba(220,38,38,0.30); }

        /* الأزرار */
        .action-buttons { display: flex; gap: 14px; }
        .btn-leaflet { flex: 1; background: linear-gradient(135deg, #0e7490, #10b981); color: white; text-decoration: none; padding: 15px; border-radius: 999px; font-weight: 600; font-size: 15px; text-align: center; transition: 0.2s; display: flex; justify-content: center; align-items: center; gap: 8px; box-shadow: 0 10px 24px rgba(14,116,144,0.22); }
        .btn-leaflet:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(14,116,144,0.28); }
        .btn-scan-again { flex: 1; background: rgba(255,255,255,0.92); color: #0e7490; text-decoration: none; padding: 15px; border-radius: 999px; font-weight: 600; font-size: 15px; text-align: center; transition: 0.2s; display: flex; justify-content: center; align-items: center; gap: 8px; border: 1px solid rgba(14,116,144,0.28); }
        .btn-scan-again:hover { background: #ecfeff; transform: translateY(-1px); box-shadow: 0 6px 18px rgba(14,116,144,0.15); }

        .footer { text-align: center; padding: 22px; margin-top: auto; font-size: 12px; font-weight: 600; color: var(--text-gray); border-top: 1px solid var(--border-color); }
        .footer .f-accent { color: var(--secure-green); }

        /* ---- design refresh ---- */
        body { font-family: 'Space Grotesk', system-ui, sans-serif; background: linear-gradient(180deg, #eef3f8 0%, #e2e9f1 100%); }
        body::before, body::after { content: ""; position: fixed; border-radius: 50%; filter: blur(90px); z-index: -1; pointer-events: none; }
        body::before { width: 420px; height: 420px; background: rgba(56,189,248,0.22); top: -120px; left: -100px; }
        body::after { width: 380px; height: 380px; background: rgba(45,212,191,0.20); bottom: -120px; right: -100px; }
        .header { background: rgba(255,255,255,0.72); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border-bottom: 1px solid rgba(15,23,42,0.08); box-shadow: none; }
        .logo-tagline { font-family: 'JetBrains Mono', monospace; font-size: 10px; letter-spacing: 0.14em; text-transform: uppercase; }
        .verification-card { background: rgba(255,255,255,0.62); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(15,23,42,0.10); }
        .eyebrow { font-family: 'JetBrains Mono', monospace; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: var(--eyebrow); margin-bottom: 10px; }
        .btn-scan, .btn-leaflet, .btn-scan-again { font-family: 'Space Grotesk', sans-serif; }
        .footer { font-family: 'JetBrains Mono', monospace; font-size: 11.5px; letter-spacing: 0.02em; border-top: 1px solid rgba(15,23,42,0.08); background: rgba(255,255,255,0.45); }

        body.dark-mode { background: #0B0B0C; color: #F4F4F5; }
        body.dark-mode::before { background: rgba(34,211,238,0.16); }
        body.dark-mode::after { background: rgba(52,211,153,0.14); }
        body.dark-mode .header { background: rgba(11,11,12,0.72); border-bottom-color: rgba(255,255,255,0.09); }
        body.dark-mode .verification-card { background: #141416; border-color: rgba(255,255,255,0.09); box-shadow: 0 18px 50px rgba(0,0,0,0.45); }
        body.dark-mode .v-left { border-right-color: rgba(255,255,255,0.09); }
        body.dark-mode .detail-row { border-bottom-color: rgba(255,255,255,0.09); }
        body.dark-mode .detail-label { color: #A1A1AA; }
        body.dark-mode .detail-label i { color: #22d3ee; }
        body.dark-mode .v-left h2, body.dark-mode .detail-value { color: #F4F4F5; }
        body.dark-mode .v-left .auth-text { color: #A1A1AA; }
        body.dark-mode .badge-original { background: rgba(34,211,238,0.10); color: #67e8f9; border-color: rgba(34,211,238,0.28); }
        body.dark-mode .status-safe { background: rgba(52,211,153,0.12); color: #6ee7b7; border-color: rgba(52,211,153,0.30); }
        body.dark-mode .btn-scan-again { background: #1b1b1f; color: #67e8f9; border-color: rgba(34,211,238,0.28); }
        body.dark-mode .btn-scan-again:hover { background: rgba(34,211,238,0.12); }
        body.dark-mode .footer { background: transparent; border-top-color: rgba(255,255,255,0.09); color: #A1A1AA; }
        body.dark-mode .btn-icon { background: #1b1b1f; border: 1px solid rgba(255,255,255,0.09); color: #F4F4F5; }

        /* استجابة الموبايل */
        @media (max-width: 768px) {
            .verification-card { flex-direction: column; }
            .v-left { border-right: none; border-bottom: 1px solid var(--border-color); padding: 32px 20px; }
            .v-right { padding: 24px 20px; }
            .action-buttons { flex-direction: column; }
        }
        @media (max-width: 600px) {
            .header { padding: 8px 12px; gap: 8px; }
            .logo-img { height: 32px; }
            .logo-tagline { display: none; }
            .logo-title { font-size: 17px; }
            .btn-scan { font-size: 0; padding: 9px 11px; }
            .btn-scan i { font-size: 15px; }
            .main-container { padding: 20px 16px 28px; }
        }

        /* الحالات الأربعة: أخضر / كهرماني (منتهي) / برتقالي (مشبوه) / أحمر (مزيف) */
        .state-expired .shield-wrapper { background: linear-gradient(135deg, #b45309, #f59e0b); animation: icon-pulse-amber 2.5s infinite; }
        .state-expired .verification-card::before, .state-expired.verification-card::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .state-expired .badge-original { background: rgba(245,158,11,0.12); color: #b45309; border-color: rgba(245,158,11,0.35); }
        .state-expired .badge-original .pulse { background: #f59e0b; }
        .state-expired .btn-leaflet { background: linear-gradient(135deg, #b45309, #f59e0b); }
        .state-expired .btn-scan-again { border-color: rgba(245,158,11,0.45); color: #b45309; }
        .state-expired .v-left h2 { color: #b45309; }
        body.dark-mode .state-expired .v-left h2 { color: #fbbf24; }
        .state-suspicious .shield-wrapper { background: linear-gradient(135deg, #c2410c, #f97316); animation: icon-pulse-orange 2.5s infinite; }
        .state-suspicious .verification-card::before, .state-suspicious.verification-card::before { background: linear-gradient(90deg, #ea580c, #f97316); }
        .state-suspicious .badge-original { background: rgba(249,115,22,0.12); color: #c2410c; border-color: rgba(249,115,22,0.35); }
        .state-suspicious .badge-original .pulse { background: #f97316; }
        .state-suspicious .btn-leaflet { background: linear-gradient(135deg, #c2410c, #f97316); }
        .state-suspicious .btn-scan-again { border-color: rgba(249,115,22,0.45); color: #c2410c; }
        .state-suspicious .v-left h2 { color: #c2410c; }
        body.dark-mode .state-suspicious .v-left h2 { color: #fb923c; }
        @keyframes icon-pulse-orange {
            0% { box-shadow: 0 0 0 0 rgba(249,115,22,0.45); }
            70% { box-shadow: 0 0 0 18px rgba(249,115,22,0); }
            100% { box-shadow: 0 0 0 0 rgba(249,115,22,0); }
        }
        .status-suspicious { background: rgba(249,115,22,0.14); color: #c2410c; border: 1px solid rgba(249,115,22,0.35); padding: 3px 9px; border-radius: 999px; font-family: 'JetBrains Mono', monospace; font-size: 10.5px; letter-spacing: 0.08em; text-transform: uppercase; }
        body.dark-mode .status-suspicious { background: rgba(249,115,22,0.16); color: #fdba74; border-color: rgba(249,115,22,0.35); }
    </style>
</head>
<body class="<?= $state_class ?>">

    <header class="header">
        <a href="index.php" class="header-left">
            <img src="logo.png" alt="MediTrust logo" class="logo-img">
            <div class="logo-text-container">
                <div class="logo-title">Medi<span class="accent">Trust</span></div>
                <div class="logo-tagline">Smart Packaging System</div>
            </div>
        </a>
        <div class="header-right">
            <a href="index.php" class="btn-scan"><i class="fa-solid fa-qrcode"></i> Scan</a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()" aria-label="Toggle dark mode"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        </div>
    </header>

    <main class="main-container">

        <div class="verification-card <?= $state_class ?>">

            <div class="v-left">
                <div class="shield-wrapper">
                    <i class="fa-solid <?= $hero_icon ?>"></i>
                </div>
                <div class="eyebrow">Medicine Verification</div>
                <h2><?= htmlspecialchars($hero_title) ?></h2>
                <p class="auth-text"><?= $hero_text ?></p>
                <div class="badge-original"><span class="pulse"></span> <?= htmlspecialchars($hero_pill) ?></div>
            </div>

            <div class="v-right">

                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-capsules"></i> Medicine Name</div>
                    <div class="detail-value med-name-highlight"><?= htmlspecialchars($med_name) ?></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="fa-regular fa-clock"></i> Scan Time</div>
                    <div class="detail-value"><?= $scan_time ?></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-location-dot"></i> Scan Location</div>
                    <div class="detail-value"><?= htmlspecialchars($scan_location_label) ?></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-chart-simple"></i> Scan Count</div>
                    <div class="detail-value"><?= htmlspecialchars($scan_count_label) ?> <span class="<?= $status_class ?>"><?= htmlspecialchars($status_display) ?></span></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label"><i class="fa-solid fa-shield-halved"></i> Status</div>
                    <div class="detail-value"><?= htmlspecialchars($status_row_label) ?></div>
                </div>

            </div>
        </div>

        <div class="action-buttons">
            <a href="leaflet.php?<?= $leaflet_hash ? 'hash=' . urlencode($leaflet_hash) : 'id=' . (int) $medicine['id'] ?>" class="btn-leaflet">
                <i class="fa-solid fa-file-medical"></i> Smart Leaflet
            </a>
            <a href="index.php" class="btn-scan-again">
                <i class="fa-solid fa-qrcode"></i> Scan Another
            </a>
        </div>

    </main>

    <footer class="footer">
        Medi<span class="f-accent">Trust</span> &middot; Smart Packaging System
    </footer>

    <script>
        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const isDarkMode = document.body.classList.contains('dark-mode');
            document.getElementById('themeIcon').className = isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
        }
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            document.getElementById('themeIcon').className = 'fa-solid fa-sun';
        }
    </script>
</body>
</html>
