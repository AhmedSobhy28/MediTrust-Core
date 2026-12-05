<?php
session_start();
require 'backend/db.php';

// لو المستخدم مسجل دخوله فعلاً وفتح صفحة اللوجين بالغلط، نرجعه للرئيسية
if (isset($_SESSION['user_id']) || isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();
    // A stray space in the role column must never lock someone out.
    if ($user) { $user['role'] = trim((string) $user['role']); }

    if ($user && password_verify($password, $user['password'])) {
        
        // جلب الدور المختار من الواجهة والتحقق من مطابقته مع قاعدة البيانات
        $selected_role = isset($_POST['login_role']) ? $_POST['login_role'] : 'user';

        if ($user['role'] !== $selected_role) {
            $expected_ui = ($user['role'] == 'vip') ? 'Doctor' : 'Patient';
            $error = "Account mismatch! Please log in as $expected_ui.";
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['email'] = $user['email']; 
            
            // --- السطر الجديد لإضافة الصلاحية ---
            $_SESSION['role'] = $user['role']; 
            // The doctor (vip) account is the site admin: it can add medicines and QR codes.
            $_SESSION['is_admin'] = ($user['role'] === 'vip');
            // ------------------------------------

            if (isset($_SESSION['redirect_to'])) {
                $redirect_url = $_SESSION['redirect_to'];
                unset($_SESSION['redirect_to']); 
                header("Location: " . $redirect_url);
            } else {
                header("Location: index.php");
            }
            exit();
        }

    } else {
        $error = "Invalid email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MediTrust</title>

    <link rel="icon" type="image/png" href="logo.png">
    
    <script src="https://unpkg.com/html5-qrcode"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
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
        }

        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-light); margin: 0; padding: 0; color: var(--text-dark); display: flex; flex-direction: column; min-height: 100vh; transition: background-color 0.3s, color 0.3s; }

        /* الهيدر الموحد */
        .header { width: 100%; background: var(--card-bg); padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); box-sizing: border-box; transition: background-color 0.3s; }
        .header-left { display: flex; align-items: center; gap: 10px; text-decoration: none;}
        .logo-img { height: 45px; width: auto; object-fit: contain; } 
        .logo-text-container { display: flex; flex-direction: column; justify-content: center; }
        .logo-title { font-weight: 700; font-size: 24px; line-height: 1.1; letter-spacing: -0.5px; }
        .logo-title .pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .logo-title .secure { color: var(--secure-green); transition: color 0.3s; }
        .logo-tagline { font-size: 11px; color: var(--text-gray); font-weight: 600; letter-spacing: 0.2px; transition: color 0.3s; }

        .header-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        
        /* تأثيرات الأزرار العلوية */
        .btn-scan { 
            background-color: transparent; border: 2px solid var(--secure-green); color: var(--secure-green); 
            text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; 
            display: flex; align-items: center; gap: 6px; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
        }
        .btn-scan i { transition: transform 0.3s ease; }
        .btn-scan:hover { 
            background-color: var(--secure-green); color: white; 
            transform: translateY(-4px); 
            box-shadow: 0 10px 20px rgba(22, 163, 74, 0.3); 
        }
        .btn-scan:hover i { transform: scale(1.2) rotate(-10deg); }

        .btn-admin { 
            background-color: transparent; border: 2px solid var(--pharma-blue); color: var(--pharma-blue); 
            text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; 
            display: flex; align-items: center; gap: 6px; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
        }
        .btn-admin i { transition: transform 0.3s ease; }
        .btn-admin:hover { 
            background-color: var(--pharma-blue); color: white; 
            transform: translateY(-4px); 
            box-shadow: 0 10px 20px rgba(23, 37, 84, 0.2); 
        }
        .btn-admin:hover i { transform: translateY(-3px) scale(1.1); }
        
        body.dark-mode .btn-admin { color: #60a5fa; border-color: #60a5fa; }
        body.dark-mode .btn-admin:hover { 
            background-color: #3b82f6; color: white; 
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3); 
        }

        @keyframes ring-bell {
            0% { transform: rotate(0); }
            20% { transform: rotate(15deg); }
            40% { transform: rotate(-10deg); }
            60% { transform: rotate(10deg); }
            80% { transform: rotate(-5deg); }
            100% { transform: rotate(0); }
        }
        .btn-reminders { 
            background-color: transparent; border: 2px solid #f59e0b; color: #f59e0b; 
            text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; 
            display: flex; align-items: center; gap: 6px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
        }
        .btn-reminders:hover {
            background-color: #f59e0b; color: white; 
            transform: translateY(-4px); 
            box-shadow: 0 10px 20px rgba(245, 158, 11, 0.2);
        }
        .btn-reminders:hover i { animation: ring-bell 0.6s ease-in-out infinite; }
            /* تصميم زرار تسجيل الخروج (Logout) */
.btn-logout { 
    background-color: transparent; 
    border: 2px solid #ef4444; 
    color: #ef4444; 
    text-decoration: none; 
    padding: 6px 14px; 
    border-radius: 8px; 
    font-size: 14px; 
    font-weight: 600; 
    display: flex; 
    align-items: center; 
    gap: 6px; 
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
}
.btn-logout:hover { 
    background-color: #ef4444; 
    color: white; 
    transform: translateY(-4px); 
    box-shadow: 0 10px 20px rgba(239, 68, 68, 0.2); 
}
/* تنسيقه في الوضع الليلي */
body.dark-mode .btn-logout { color: #f87171; border-color: #f87171; }
body.dark-mode .btn-logout:hover { background-color: #ef4444; color: white; box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3); }

        body.dark-mode .btn-reminders { color: #fbbf24; border-color: #fbbf24; }
        body.dark-mode .btn-reminders:hover { background-color: #f59e0b; color: white; box-shadow: 0 10px 20px rgba(245, 158, 11, 0.3); }

        .btn-icon { 
            background: var(--border-color); border: none; width: 38px; height: 38px; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; color: var(--text-dark); font-size: 16px; 
            cursor: pointer; 
            transition: all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); 
        }
        .btn-icon:hover {
            background: var(--pharma-blue); color: white;
            transform: rotate(180deg) scale(1.15);
            box-shadow: 0 8px 15px rgba(23, 37, 84, 0.2);
        }
        body.dark-mode .btn-icon:hover { 
            background: #f59e0b; 
            color: white; 
            box-shadow: 0 8px 15px rgba(245, 158, 11, 0.3); 
        }

        /* المحتوى الرئيسي */
        .main-container { width: 100%; max-width: 900px; padding: 20px; box-sizing: border-box; margin: 0 auto; flex: 1; }

        .scanner-card { max-width: 600px; margin: 0 auto 40px auto; background: var(--card-bg); border-radius: 20px; padding: 30px 20px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.03); transition: 0.3s; }
        .scanner-card h2 { margin: 0 0 10px 0; font-size: 24px; color: var(--text-dark); }
        .scanner-card p { margin: 0 0 25px 0; font-size: 14px; color: var(--text-gray); line-height: 1.5; }
        #reader { width: 100%; border: 2px solid var(--border-color) !important; border-radius: 16px !important; overflow: hidden; background: var(--bg-light); }
        #reader video { width: 100% !important; border-radius: 14px; object-fit: cover; }
        #reader button { background: var(--gradient-primary) !important; color: white !important; border: none !important; padding: 10px 20px !important; border-radius: 8px !important; font-family: 'Poppins', sans-serif !important; font-weight: 600; margin: 10px 0; transition: 0.3s; }

        /* الفوتر الموحد */
        .footer { text-align: center; padding: 25px; margin-top: auto; font-size: 13px; font-weight: 600; color: var(--text-gray); border-top: 1px solid var(--border-color); }
        .footer .f-pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .footer .f-secure { color: var(--secure-green); transition: color 0.3s; }

        /* استجابة الموبايل */
        @media (max-width: 600px) { .header { flex-direction: column; } }

        /* ---- combined design additions ---- */
        .how-strip { max-width: 900px; margin: 0 auto 40px auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .how-step { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 16px; padding: 18px 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
        .how-num { width: 26px; height: 26px; border-radius: 50%; background: var(--gradient-primary); color: #fff; font-size: 13px; font-weight: 700; display: flex; align-items: center; justify-content: center; margin-bottom: 10px; }
        .how-title { font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 4px; }
        .how-text { font-size: 12.5px; color: var(--text-gray); line-height: 1.5; }
        .trust-badge { max-width: 100%; white-space: nowrap; display: inline-flex; align-items: center; gap: 8px; background: rgba(22,163,74,0.08); color: var(--secure-green); border: 1px solid rgba(22,163,74,0.25); border-radius: 999px; padding: 7px 14px; font-size: 12.5px; font-weight: 600; margin: 0 0 18px 0; }
        .footer-about { max-width: 560px; margin: 0 auto 10px auto; text-align: center; font-weight: 400; font-size: 12.5px; line-height: 1.6; color: var(--text-gray); }
        .nav-toggle { display: none; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-dark); font-size: 15px; cursor: pointer; }
        .mobile-menu { display: none; position: absolute; right: 12px; top: 60px; z-index: 50; min-width: 190px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 14px; box-shadow: 0 12px 30px rgba(0,0,0,0.12); padding: 8px; }
        .mobile-menu.open { display: block; }
        .mobile-menu a { display: flex; align-items: center; gap: 10px; padding: 11px 12px; border-radius: 10px; text-decoration: none; font-size: 13.5px; font-weight: 600; color: var(--text-dark); }
        .mobile-menu a + a { margin-top: 2px; }
        .mobile-menu a.mm-admin i { color: var(--pharma-blue); }
        .mobile-menu a.mm-reminders i { color: #f59e0b; }
        .mobile-menu a.mm-logout i { color: #ef4444; }
        .mobile-menu a.mm-login i { color: var(--pharma-blue); }
        .mobile-menu a:active { background: var(--bg-light); }

        @media (max-width: 600px) {
            .how-strip { grid-template-columns: 1fr; max-width: 100%; }
            .header { flex-direction: row; flex-wrap: nowrap; padding: 8px 12px; gap: 8px; position: relative; }
            .logo-img { height: 32px; }
            .logo-tagline { display: none; }
            .logo-title { font-size: 17px; }
            .header-right { gap: 6px; flex-wrap: nowrap; justify-content: flex-end; }
            .header-right .btn-admin, .header-right .btn-reminders, .header-right .btn-logout { display: none; }
            .btn-scan { font-size: 0; padding: 9px 11px; }
            .btn-scan i { font-size: 15px; }
            .nav-toggle { display: inline-flex; }
            .btn-icon { width: 38px; height: 38px; flex: 0 0 auto; }
        }
        @media (max-width: 420px) { .trust-badge { font-size: 11.5px; padding: 6px 10px; gap: 6px; } }
/* ---- design refresh ---- */
        body { font-family: 'Space Grotesk', system-ui, sans-serif; background: linear-gradient(180deg, #eef3f8 0%, #e2e9f1 100%); }
        body::before, body::after { content: ""; position: fixed; border-radius: 50%; filter: blur(90px); z-index: -1; pointer-events: none; }
        body::before { width: 420px; height: 420px; background: rgba(56,189,248,0.22); top: -120px; left: -100px; }
        body::after { width: 380px; height: 380px; background: rgba(45,212,191,0.20); bottom: -120px; right: -100px; }
        .header { background: rgba(255,255,255,0.72); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border-bottom: 1px solid rgba(15,23,42,0.08); box-shadow: none; }
        .logo-tagline { font-family: 'JetBrains Mono', monospace; font-size: 10px; letter-spacing: 0.14em; text-transform: uppercase; }
        .scanner-card { position: relative; background: rgba(255,255,255,0.62); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(15,23,42,0.10); border-radius: 24px; box-shadow: 0 18px 50px rgba(15,23,42,0.08); padding-top: 34px; overflow: hidden; }
        .scanner-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #22d3ee, #34d399); }
        .eyebrow { font-family: 'JetBrains Mono', monospace; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: #0e7490; margin-bottom: 10px; }
        .scanner-card h2 { font-size: 30px; letter-spacing: -0.025em; font-weight: 700; }
        .scanner-card p { font-size: 14.5px; }
        .trust-badge { font-family: 'JetBrains Mono', monospace; font-size: 11.5px; letter-spacing: 0.02em; background: rgba(14,116,144,0.08); color: #0e7490; border: 1px solid rgba(14,116,144,0.28); }
        .trust-badge .pulse { width: 7px; height: 7px; border-radius: 50%; background: #10b981; box-shadow: 0 0 0 0 rgba(16,185,129,0.7); animation: pu 2s infinite; }
        @keyframes pu { 70% { box-shadow: 0 0 0 8px rgba(16,185,129,0); } 100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); } }
        #reader { outline: 1.5px dashed rgba(14,116,144,0.30); outline-offset: 7px; border-color: rgba(15,23,42,0.08) !important; }
        .how-step { background: rgba(255,255,255,0.62); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border: 1px solid rgba(15,23,42,0.09); border-radius: 20px; box-shadow: 0 10px 30px rgba(15,23,42,0.05); }
        .how-num { background: linear-gradient(135deg, #0e7490, #10b981); }
        .how-title { font-size: 15px; letter-spacing: -0.01em; }
        .footer { font-family: 'JetBrains Mono', monospace; font-size: 11.5px; letter-spacing: 0.02em; border-top: 1px solid rgba(15,23,42,0.08); background: rgba(255,255,255,0.45); }
        .footer-about { font-family: 'Space Grotesk', sans-serif; font-size: 12.5px; letter-spacing: 0; }
        .btn-scan, .btn-reminders, .btn-logout, .btn-admin { font-family: 'Space Grotesk', sans-serif; }
        body.dark-mode { background: #0B0B0C; color: #F4F4F5; }
        body.dark-mode::before { background: rgba(34,211,238,0.16); }
        body.dark-mode::after { background: rgba(52,211,153,0.14); }
        body.dark-mode .header { background: rgba(11,11,12,0.72); border-bottom-color: rgba(255,255,255,0.09); }
        body.dark-mode .scanner-card, body.dark-mode .how-step { background: #141416; border-color: rgba(255,255,255,0.09); box-shadow: 0 18px 50px rgba(0,0,0,0.45); }
        body.dark-mode .scanner-card h2, body.dark-mode .how-title { color: #F4F4F5; }
        body.dark-mode .scanner-card p, body.dark-mode .how-text { color: #A1A1AA; }
        body.dark-mode .eyebrow { color: #22d3ee; }
        body.dark-mode .trust-badge { background: rgba(34,211,238,0.10); color: #67e8f9; border-color: rgba(34,211,238,0.28); }
        body.dark-mode #reader { background: #1b1b1f !important; border-color: rgba(255,255,255,0.09) !important; outline-color: rgba(34,211,238,0.30); }
        body.dark-mode .footer { background: transparent; border-top-color: rgba(255,255,255,0.09); color: #A1A1AA; }
        body.dark-mode .footer-about { color: #A1A1AA; }
        body.dark-mode #reader img { filter: invert(1) brightness(1.15); }
        body.dark-mode .btn-icon { background: #1b1b1f; border-color: rgba(255,255,255,0.09); color: #F4F4F5; }
    
        /* ---- v4: layout balance ---- */
        .main-container { display: flex; flex-direction: column; padding: 34px 20px 40px; }
        .main-container > .scanner-card { margin-top: auto; }
        .main-container > .how-strip { margin-bottom: auto; }
        @media (max-width: 600px) { .main-container { padding: 20px 16px 28px; } }
        /* ---- v4: secondary action inside the scanner ---- */
        #html5-qrcode-anchor-scan-type-change { display: inline-flex; align-items: center; justify-content: center; margin-top: 16px; padding: 11px 24px; border-radius: 999px; border: 1px solid rgba(14,116,144,0.28); background: rgba(255,255,255,0.92); color: #0e7490; font-family: 'Space Grotesk', system-ui, sans-serif; font-size: 14px; font-weight: 600; text-decoration: none !important; cursor: pointer; box-shadow: 0 2px 10px rgba(15,23,42,0.05); transition: border-color .2s, background .2s, box-shadow .2s, transform .2s; }
        #html5-qrcode-anchor-scan-type-change:hover { border-color: #22d3ee; background: #ecfeff; transform: translateY(-1px); box-shadow: 0 6px 18px rgba(14,116,144,0.15); }
        #html5-qrcode-button-file-selection { padding: 10px 20px; border-radius: 999px; border: 1px solid rgba(14,116,144,0.28); background: rgba(255,255,255,0.92); color: #0e7490; font-family: 'Space Grotesk', system-ui, sans-serif; font-size: 13.5px; font-weight: 600; cursor: pointer; }
        body.dark-mode #html5-qrcode-anchor-scan-type-change, body.dark-mode #html5-qrcode-button-file-selection { background: #1b1b1f; color: #67e8f9; border-color: rgba(34,211,238,0.28); box-shadow: none; }
        body.dark-mode #html5-qrcode-anchor-scan-type-change:hover { background: rgba(34,211,238,0.12); }
    

        /* ===== auth pages ===== */
        .auth-main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 40px 20px; width: 100%; box-sizing: border-box; }
        .auth-card { position: relative; width: 100%; max-width: 460px; background: rgba(255,255,255,0.72);
                     backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(15,23,42,0.10);
                     border-radius: 24px; box-shadow: 0 18px 50px rgba(15,23,42,0.08); padding: 34px 28px 28px; overflow: hidden; }
        .auth-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #22d3ee, #34d399); }
        body.dark-mode .auth-card { background: rgba(24,24,27,0.72); border-color: rgba(255,255,255,0.09); box-shadow: 0 18px 50px rgba(0,0,0,0.45); }
        .eyebrow { display: flex; align-items: center; gap: 8px; font-family: 'JetBrains Mono', monospace; font-size: 10.5px;
                   letter-spacing: 0.16em; text-transform: uppercase; color: var(--text-gray); }
        .eyebrow::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: #22d3ee; }
        .auth-h2 { font-size: 27px; font-weight: 700; letter-spacing: -0.6px; margin: 10px 0 6px; color: var(--text-dark); }
        .auth-sub { font-size: 14px; color: var(--text-gray); margin: 0 0 22px; line-height: 1.55; }
        .auth-card .form-group { margin-bottom: 16px; }
        .auth-card .form-group label { display: flex; align-items: center; gap: 7px; font-family: 'JetBrains Mono', monospace;
                   font-size: 10.5px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--text-gray); margin-bottom: 7px; font-weight: 500; }
        .auth-card .form-control { width: 100%; box-sizing: border-box; padding: 13px 14px; border-radius: 12px; border: 1px solid var(--border-color);
                   background: rgba(255,255,255,0.6); color: var(--text-dark); font-family: 'Space Grotesk', sans-serif; font-size: 14.5px; transition: .2s; }
        body.dark-mode .auth-card .form-control { background: rgba(15,23,42,0.55); }
        .auth-card .form-control:focus { outline: none; border-color: #22d3ee; box-shadow: 0 0 0 3px rgba(34,211,238,0.16); }
        .role-toggle-container { display: flex; gap: 6px; margin-bottom: 18px; background: rgba(15,23,42,0.05); padding: 5px; border-radius: 999px; }
        body.dark-mode .role-toggle-container { background: rgba(255,255,255,0.06); }
        .role-btn { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 10px 12px; border-radius: 999px;
                    border: none; background: transparent; color: var(--text-gray); font-family: 'Space Grotesk', sans-serif; font-size: 13.5px;
                    font-weight: 600; cursor: pointer; transition: .25s; }
        .role-btn.active { background: linear-gradient(135deg, #0e7490, #10b981); color: #fff; box-shadow: 0 8px 18px rgba(14,116,144,0.28); }
        .btn-submit { width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 9px; padding: 14px; margin-top: 6px;
                      border: none; border-radius: 999px; cursor: pointer; font-family: 'Space Grotesk', sans-serif; font-size: 15px; font-weight: 700;
                      color: #fff; background: linear-gradient(135deg, #0e7490, #10b981); transition: .25s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(14,116,144,0.3); }
        .auth-switch { margin-top: 18px; text-align: center; font-size: 13.5px; color: var(--text-gray); }
        .auth-switch a { color: #0e7490; font-weight: 600; text-decoration: none; }
        body.dark-mode .auth-switch a { color: #67e8f9; }
        .alert-danger, .alert-error, .alert-success { display: flex; align-items: center; gap: 9px; padding: 12px 14px; border-radius: 12px; font-size: 13.5px; margin-bottom: 16px; }
        .alert-danger, .alert-error { background: rgba(220,38,38,0.10); color: #b91c1c; border: 1px solid rgba(220,38,38,0.28); }
        .alert-success { background: rgba(16,185,129,0.12); color: #0e7490; border: 1px solid rgba(16,185,129,0.30); }
        body.dark-mode .alert-danger, body.dark-mode .alert-error { color: #fca5a5; }
        body.dark-mode .alert-success { color: #6ee7b7; }
        @media (max-width: 640px) {
            .auth-main { padding: 22px 12px; }
            .auth-card { padding: 26px 18px 22px; border-radius: 20px; }
            .auth-h2 { font-size: 23px; }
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
            <a href="index.php" class="btn-scan"><i class="fa-solid fa-qrcode"></i> Scan</a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()" aria-label="Toggle dark mode"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        </div>
    </header>

    <main class="auth-main">
        <div class="auth-card">
            <div class="eyebrow">Secure access</div>
            <h2 class="auth-h2">Welcome back</h2>
            <p class="auth-sub">Sign in to reach your dosage reminders, scan history and the admin console.</p>

            <?php if (!empty($error)): ?>
                <div class="alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="role-toggle-container">
                    <button type="button" class="role-btn active" id="btn-user" onclick="setRole('user')">
                        <i class="fa-solid fa-user"></i> Patient
                    </button>
                    <button type="button" class="role-btn" id="btn-vip" onclick="setRole('vip')">
                        <i class="fa-solid fa-user-doctor"></i> Doctor
                    </button>
                </div>
                <input type="hidden" name="login_role" id="login_role" value="user">

                <div class="form-group">
                    <label><i class="fa-solid fa-envelope"></i> Email address</label>
                    <input type="email" class="form-control" name="email" placeholder="you@example.com" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-lock"></i> Password</label>
                    <input type="password" class="form-control" name="password" placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn-submit">Sign in <i class="fa-solid fa-arrow-right-to-bracket"></i></button>

                <div class="auth-switch">Don't have an account? <a href="signup.php">Sign up</a></div>
            </form>
        </div>
    </main>

    <footer class="footer">
        <span class="f-pharma">Medi</span><span class="f-secure">Trust</span> &middot; Smart Packaging System
    </footer>

    <script>
function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const isDarkMode = document.body.classList.contains('dark-mode');
            document.getElementById('themeIcon').className = isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
        }
        function setRole(role) {
            document.getElementById('login_role').value = role;
            document.getElementById('btn-user').classList.toggle('active', role === 'user');
            document.getElementById('btn-vip').classList.toggle('active', role === 'vip');
        }

    </script>
</body>
</html>
