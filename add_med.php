<?php
require_once __DIR__ . '/backend/session.php';

// 1. التأكد من تسجيل الدخول
if (!isset($_SESSION['user_id'])) { 
    $_SESSION['redirect_to'] = 'add_med.php';
    header("Location: login.php");
    exit();
}

// 2. التأكد من وجود الصلاحية وأنها VIP حصراً
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'vip') {
    // طرد المستخدم للرئيسية مع رسالة تنبيه بدلاً من الشاشة البيضاء
    echo "<script>alert('عذراً، هذه الصلاحية متاحة فقط للحسابات المعتمدة (VIP Users).'); window.location.href='index.php';</script>";
    exit();
}

require 'backend/db.php';
require_once __DIR__ . '/backend/csrf.php';

$is_success = false;
$error_msg = "";
$tr_failed = false;
$tr_errors = [];
$saved_without_arabic = false;
$leaflet_ar_warn = [];

// keeps whatever was typed when the form comes back after a failed translation
$fv = function ($key, $default = '') {
    $val = (string) ($_POST[$key] ?? $default);
    return htmlspecialchars($val, ENT_QUOTES);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !meditrust_csrf_ok()) {
    $error_msg = 'This form expired before it was sent. Reload the page and try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $allow_no_arabic = (isset($_POST['allow_no_arabic']) && $_POST['allow_no_arabic'] === '1');
        $leaflet_en = trim((string) ($_POST['leaflet_text_en'] ?? ''));

        // Arabic is machine translated once, here, at save time. Both providers are tried;
        // if neither answers, nothing is written and the form comes back with a retry.
        $leaflet_ar = null;
        $leaflet_ar_engine = null;
        $leaflet_ar_warn = [];
        try {
            require_once __DIR__ . '/backend/translate.php';
            // brand/product name stays in Latin script; the generic name follows MEDITRUST_PROTECT_GENERIC
            $tr = meditrust_translate_ar(
                $leaflet_en,
                meditrust_name_terms($_POST['product_name'] ?? '', $_POST['generic_name'] ?? '')
            );
            if (!empty($tr['ok'])) {
                $leaflet_ar = $tr['text'];
                $leaflet_ar_engine = $tr['engine'];
                $leaflet_ar_warn = $tr['missing_numbers'] ?? [];
            } else {
                $leaflet_ar_engine = 'failed';
                $tr_failed = true;
                if (!empty($tr['lingva_error'])) { $tr_errors[] = (string) $tr['lingva_error']; }
                if (!empty($tr['mymemory_error'])) { $tr_errors[] = (string) $tr['mymemory_error']; }
                if (!$tr_errors) { $tr_errors[] = (string) ($tr['error'] ?? 'no provider returned Arabic'); }
            }
        } catch (Throwable $e) {
            error_log('MediTrust leaflet translation failed: ' . $e->getMessage());
            $leaflet_ar_engine = 'failed';
            $tr_failed = true;
            $tr_errors[] = $e->getMessage();
        }
        if ($tr_failed && !$allow_no_arabic) {
            // Nothing is written. The form comes back filled in, with the reason and a retry.
        } else {
            $stmt = $pdo->prepare("INSERT INTO medicines (product_name, generic_name, dosage_form, strength, storage_temp, max_daily_dose, leaflet_text, leaflet_text_en, leaflet_text_ar, leaflet_text_ar_engine, media_type, media_url) VALUES (:product_name, :generic_name, :dosage_form, :strength, :storage_temp, :max_daily_dose, :leaflet_text, :leaflet_text_en, :leaflet_text_ar, :leaflet_text_ar_engine, :media_type, :media_url)");

            $stmt->execute([
                ':product_name' => $_POST['product_name'],
                ':generic_name' => $_POST['generic_name'],
                ':dosage_form' => $_POST['dosage_form'],
                ':strength' => $_POST['strength'],
                ':storage_temp' => $_POST['storage_temp'],
                ':max_daily_dose' => $_POST['max_daily_dose'],
                ':leaflet_text' => $leaflet_en,
                ':leaflet_text_en' => $leaflet_en,
                ':leaflet_text_ar' => ($leaflet_ar !== null && $leaflet_ar !== '' ? $leaflet_ar : null),
                ':leaflet_text_ar_engine' => $leaflet_ar_engine,
                ':media_type' => $_POST['media_type'] ?? 'none',
                ':media_url' => $_POST['media_url'] ?? null
            ]);

            $medicine_id = $pdo->lastInsertId();

            $stmt_qr = $pdo->prepare("INSERT INTO qr_codes (qr_hash, medicine_id, expiry_date, is_active) VALUES (:qr_hash, :medicine_id, :expiry_date, 1)");
        
            $stmt_qr->execute([
                ':qr_hash' => $_POST['qr_hash'],
                ':medicine_id' => $medicine_id,
                ':expiry_date' => $_POST['expiry_date']
            ]);

            $is_success = true; 
            if ($tr_failed) { $saved_without_arabic = true; }
        }

    } catch (PDOException $e) {
        $error_msg = "Error saving drug: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Drug - MediTrust</title>

    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>

        :root {
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --logo-text: #172554;
            --secure-green: #16a34a;
            --eyebrow: #0e7490;
        }
        body.dark-mode {
            --text-dark: #f8fafc;
            --text-gray: #94a3b8;
            --card-bg: #141416;
            --border-color: #334155;
            --logo-text: #f8fafc;
            --secure-green: #22c55e;
            --eyebrow: #22d3ee;
        }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; min-height: 100vh; display: flex; flex-direction: column; color: var(--text-dark);
               font-family: 'Space Grotesk', system-ui, sans-serif; background: linear-gradient(180deg, #eef3f8 0%, #e2e9f1 100%); transition: background .3s, color .3s; }
        body::before, body::after { content: ""; position: fixed; border-radius: 50%; filter: blur(90px); z-index: -1; pointer-events: none; }
        body::before { width: 420px; height: 420px; background: rgba(56,189,248,0.22); top: -120px; left: -100px; }
        body::after { width: 380px; height: 380px; background: rgba(45,212,191,0.20); bottom: -120px; right: -100px; }

        .header { width: 100%; padding: 12px 20px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center;
                  background: rgba(255,255,255,0.72); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
                  border-bottom: 1px solid rgba(15,23,42,0.08); }
        .header-left { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .logo-img { height: 45px; width: auto; object-fit: contain; }
        .logo-text-container { display: flex; flex-direction: column; justify-content: center; }
        .logo-title { font-weight: 700; font-size: 24px; line-height: 1.1; letter-spacing: -0.5px; color: var(--logo-text); }
        .logo-title .accent { color: var(--secure-green); }
        .logo-tagline { font-family: 'JetBrains Mono', monospace; font-size: 10px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--text-gray); }
        .header-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        .btn-link { text-decoration: none; font-size: 14px; font-weight: 600; color: var(--eyebrow); border: 1px solid rgba(14,116,144,0.28);
                    padding: 7px 14px; border-radius: 999px; display: inline-flex; align-items: center; gap: 6px; transition: .2s; }
        .btn-link:hover { background: rgba(14,116,144,0.08); }
        .btn-icon { background: rgba(255,255,255,0.9); border: 1px solid rgba(15,23,42,0.10); width: 38px; height: 38px; border-radius: 50%;
                    display: flex; align-items: center; justify-content: center; color: var(--text-dark); cursor: pointer; transition: .2s; }

        .main-container { width: 100%; max-width: 700px; margin: 0 auto; padding: 40px 20px; flex: 1; }
        .card { position: relative; background: rgba(255,255,255,0.62); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
                border: 1px solid rgba(15,23,42,0.10); border-radius: 24px; box-shadow: 0 18px 50px rgba(15,23,42,0.08);
                padding: 34px 28px 28px; overflow: hidden; }
        .card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #22d3ee, #34d399); }
        .eyebrow { font-family: 'JetBrains Mono', monospace; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: var(--eyebrow); margin-bottom: 8px; }
        .card h2 { margin: 0 0 6px 0; font-size: 28px; letter-spacing: -0.025em; font-weight: 700; }
        .card .sub { margin: 0 0 24px 0; font-size: 14px; color: var(--text-gray); }

        .form-group { margin-bottom: 18px; text-align: left; }
        .form-group label { display: flex; align-items: center; gap: 8px; font-family: 'JetBrains Mono', monospace; font-size: 10.5px;
                            letter-spacing: 0.12em; text-transform: uppercase; font-weight: 500; color: var(--text-gray); margin-bottom: 8px; }
        .form-group label i { color: #0e7490; }
        .form-group input, .form-group textarea { width: 100%; padding: 13px 15px; border: 1px solid rgba(15,23,42,0.12); border-radius: 14px;
                            background: rgba(255,255,255,0.85); color: var(--text-dark); font-family: 'Space Grotesk', system-ui, sans-serif;
                            font-size: 14px; transition: .2s; }
        .form-group textarea { min-height: 110px; resize: vertical; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #22d3ee; box-shadow: 0 0 0 3px rgba(34,211,238,0.18); }
        .btn-primary { width: 100%; margin-top: 6px; padding: 15px; border: none; border-radius: 999px; cursor: pointer;
                       background: linear-gradient(135deg, #0e7490, #10b981); color: #fff; font-family: 'Space Grotesk', system-ui, sans-serif;
                       font-size: 15px; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 8px;
                       box-shadow: 0 10px 24px rgba(14,116,144,0.22); transition: .2s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(14,116,144,0.28); }
        .footer { text-align: center; padding: 22px; font-family: 'JetBrains Mono', monospace; font-size: 11.5px; color: var(--text-gray);
                  border-top: 1px solid rgba(15,23,42,0.08); background: rgba(255,255,255,0.45); }
        .footer .f-accent { color: var(--secure-green); }

        body.dark-mode { background: #0B0B0C; color: #F4F4F5; }
        body.dark-mode::before { background: rgba(34,211,238,0.16); }
        body.dark-mode::after { background: rgba(52,211,153,0.14); }
        body.dark-mode .header { background: rgba(11,11,12,0.72); border-bottom-color: rgba(255,255,255,0.09); }
        body.dark-mode .card { background: #141416; border-color: rgba(255,255,255,0.09); box-shadow: 0 18px 50px rgba(0,0,0,0.45); }
        body.dark-mode .form-group input, body.dark-mode .form-group textarea { background: #1b1b1f; border-color: rgba(255,255,255,0.09); color: #F4F4F5; }
        body.dark-mode .btn-icon { background: #1b1b1f; border-color: rgba(255,255,255,0.09); color: #F4F4F5; }
        body.dark-mode .btn-link { color: #67e8f9; border-color: rgba(34,211,238,0.28); }
        body.dark-mode .footer { background: transparent; border-top-color: rgba(255,255,255,0.09); color: #A1A1AA; }
        @media (max-width: 600px) {
            .header { padding: 8px 12px; }
            .logo-img { height: 32px; }
            .logo-tagline { display: none; }
            .logo-title { font-size: 17px; }
            .main-container { padding: 20px 16px 28px; }
            .card { padding: 26px 18px 20px; }
            .btn-link { font-size: 12.5px; padding: 8px 11px; gap: 6px; }
            .header-right { gap: 6px; justify-content: flex-start; }
        }
    
        .main-container.wide { max-width: 1040px; }
        .card + .card { margin-top: 22px; }
        .nav-active { background: rgba(14,116,144,0.10); }
        .stat-grid { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 12px; margin: 0 0 4px; }
        .stat { border: 1px solid rgba(15,23,42,0.10); border-radius: 18px; padding: 14px 16px; background: rgba(255,255,255,0.55); }
        .stat .n { font-size: 28px; font-weight: 700; line-height: 1.15; }
        .stat .l { font-family: 'JetBrains Mono', monospace; font-size: 10px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--text-gray); margin-top: 4px; }
        .table-wrap { overflow-x: auto; margin: 0 -4px; }
        table.data { width: 100%; border-collapse: collapse; font-size: 14px; }
        .data th { font-family: 'JetBrains Mono', monospace; font-size: 10.5px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--text-gray);
                   text-align: left; padding: 10px 12px; border-bottom: 1px solid rgba(15,23,42,0.12); font-weight: 500; white-space: nowrap; }
        .data td { padding: 12px; border-bottom: 1px solid rgba(15,23,42,0.07); vertical-align: middle; }
        .data tr:last-child td { border-bottom: none; }
        .data tfoot td { font-weight: 600; border-top: 1px solid rgba(15,23,42,0.12); border-bottom: none; }
        .mono { font-family: 'JetBrains Mono', monospace; font-size: 13px; }
        .muted { color: var(--text-gray); }
        .empty { text-align: center; padding: 30px 12px; color: var(--text-gray); font-size: 14px; }
        .empty i { display: block; font-size: 26px; margin-bottom: 10px; color: #22d3ee; }
        .empty strong { display: block; color: var(--text-dark); font-size: 15px; margin-bottom: 4px; }
        .state-icon { width: 84px; height: 84px; margin: 6px auto 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 34px; }
        .state-icon.ok { background: rgba(16,185,129,0.12); color: #059669; border: 1px solid rgba(16,185,129,0.35); }
        .state-icon.bad { background: rgba(239,68,68,0.10); color: #dc2626; border: 1px solid rgba(239,68,68,0.30); }
        .center { text-align: center; }
        .btn-row { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 22px; }
        .btn-primary.inline { width: auto; margin: 0; padding: 13px 26px; }
        .btn-ghost { display: inline-flex; align-items: center; gap: 8px; padding: 13px 24px; border-radius: 999px; text-decoration: none;
                     border: 1px solid rgba(14,116,144,0.28); color: var(--eyebrow); font-weight: 600; font-size: 15px; transition: .2s; }
        .btn-ghost:hover { background: rgba(14,116,144,0.08); }
        .section-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
        .section-head h3 { margin: 0; font-size: 19px; letter-spacing: -0.02em; }
        .pill { font-family: 'JetBrains Mono', monospace; font-size: 10.5px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--eyebrow);
                border: 1px solid rgba(14,116,144,0.28); padding: 4px 10px; border-radius: 999px; white-space: nowrap; }
        .card-sub { margin: 26px 0 0; padding-top: 22px; border-top: 1px solid rgba(15,23,42,0.08); }
        body.dark-mode .stat { background: #1b1b1f; border-color: rgba(255,255,255,0.09); }
        body.dark-mode .data th { border-bottom-color: rgba(255,255,255,0.12); }
        body.dark-mode .data td { border-bottom-color: rgba(255,255,255,0.07); }
        body.dark-mode .data tfoot td { border-top-color: rgba(255,255,255,0.12); }
        body.dark-mode .btn-ghost { color: #67e8f9; border-color: rgba(34,211,238,0.28); }
        body.dark-mode .state-icon.ok { background: rgba(16,185,129,0.16); color: #34d399; }
        body.dark-mode .state-icon.bad { background: rgba(239,68,68,0.16); color: #f87171; }
        body.dark-mode .card-sub { border-top-color: rgba(255,255,255,0.09); }
        @media (max-width: 700px) { .stat-grid { grid-template-columns: 1fr 1fr; } }


        /* ===== add medicine form ===== */
        .af-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .af-field.full { grid-column: 1 / -1; }
        .af-field label { display: flex; align-items: center; gap: 8px; font-family: 'JetBrains Mono', monospace; font-size: 10.5px;
                          letter-spacing: 0.12em; text-transform: uppercase; color: var(--text-gray); margin-bottom: 7px; }
        .af-field input, .af-field textarea, .af-field select {
            width: 100%; box-sizing: border-box; padding: 13px 14px; border-radius: 12px; border: 1px solid var(--border-color);
            background: rgba(255,255,255,0.55); color: var(--text-dark); font-family: 'Space Grotesk', sans-serif; font-size: 14px; outline: none; transition: .2s; }
        body.dark-mode .af-field input, body.dark-mode .af-field textarea, body.dark-mode .af-field select {
            background: #141416; border-color: #334155; color: #f8fafc; }
        .af-field input:focus, .af-field textarea:focus, .af-field select:focus { border-color: var(--eyebrow); box-shadow: 0 0 0 3px rgba(34,211,238,0.14); }
        .af-field textarea { min-height: 130px; resize: vertical; }
        .af-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; flex-wrap: wrap; }
        .af-btn { display: inline-flex; align-items: center; gap: 8px; padding: 13px 24px; border-radius: 999px; border: none; cursor: pointer;
                  font-family: 'Space Grotesk', sans-serif; font-size: 14.5px; font-weight: 600; color: #fff;
                  background: linear-gradient(135deg, #0e7490, #10b981); transition: .2s; text-decoration: none; }
        .af-btn:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(14,116,144,0.28); }
        .af-btn.ghost { background: transparent; color: var(--eyebrow); border: 1px solid rgba(14,116,144,0.30); }
        .af-banner { display: flex; align-items: center; gap: 10px; padding: 13px 16px; border-radius: 12px; font-size: 14px; margin-bottom: 18px; }
        .af-banner.ok { background: rgba(16,185,129,0.12); color: #0e7490; border: 1px solid rgba(16,185,129,0.30); }
        .af-banner.bad { background: rgba(220,38,38,0.10); color: #b91c1c; border: 1px solid rgba(220,38,38,0.28); }
        body.dark-mode .af-banner.ok { color: #6ee7b7; }
        body.dark-mode .af-banner.bad { color: #fca5a5; }
        @media (max-width: 700px) { .af-grid { grid-template-columns: 1fr; } }

    </style>
</head>
<body>

    <header class="header">
        <a href="index.php" class="header-left">
            <img src="logo.png" alt="MediTrust logo" class="logo-img">
            <div class="logo-text-container">
                <div class="logo-title">Medi<span class="accent">Trust</span></div>
                <div class="logo-tagline">Smart Packaging System</div>
            </div>
        </a>
        <div class="header-right">
            <a href="admin_dashboard.php" class="btn-link"><i class="fa-solid fa-table-columns"></i> Dashboard</a>
            <a href="add_med.php" class="btn-link nav-active"><i class="fa-solid fa-capsules"></i> Add Drug</a>
            <a href="patients.php" class="btn-link"><i class="fa-solid fa-user-injured"></i> Patients</a>
            <a href="medicines.php" class="btn-link"><i class="fa-solid fa-pills"></i> Medicines</a>
            <a href="logout.php" class="btn-link"><i class="fa-solid fa-right-from-bracket"></i> Log out</a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()" aria-label="Toggle dark mode"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        </div>
    </header>

    <main class="main-container wide">
        <div class="card">
            <div class="eyebrow">Admin Console</div>
            <h2>Add New Drug</h2>
            <p class="sub">Register a medicine, its leaflet and its QR code in one go.</p>

            <?php if ($tr_failed && !$saved_without_arabic): ?>
                <div class="af-banner bad"><i class="fa-solid fa-language"></i> Nothing was saved: the Arabic translation failed on every provider<?= $tr_errors ? ' (' . htmlspecialchars(implode(' / ', $tr_errors)) . ')' : '' ?>. Everything you typed is still in the form below. Press <strong>Retry translation</strong> to try again, or save the English leaflet only.</div>
            <?php elseif ($is_success): ?>
                <div class="af-banner ok"><i class="fa-solid fa-circle-check"></i> Medicine saved with its QR code. It is live on the scan page now.<?= $saved_without_arabic ? ' Saved with the English leaflet only, so the Arabic view will say it is not available yet.' : ' Arabic leaflet translated automatically.' ?><?= (!empty($leaflet_ar_warn) ? ' Check these numbers against the English text: ' . htmlspecialchars(implode(', ', $leaflet_ar_warn)) . '.' : '') ?></div>
            <?php elseif (!empty($error_msg)): ?>
                <div class="af-banner bad"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>

            <form method="POST" action="add_med.php">
                <?= meditrust_csrf_field() ?>
                <div class="af-grid">
                    <div class="af-field">
                        <label><i class="fa-solid fa-pills"></i> Product Name</label>
                        <input type="text" name="product_name" placeholder="e.g. Panadol Extra" value="<?= $fv('product_name') ?>" required>
                    </div>
                    <div class="af-field">
                        <label><i class="fa-solid fa-flask"></i> Generic Name</label>
                        <input type="text" name="generic_name" placeholder="e.g. Paracetamol" value="<?= $fv('generic_name') ?>">
                    </div>
                    <div class="af-field">
                        <label><i class="fa-solid fa-capsules"></i> Dosage Form</label>
                        <input type="text" name="dosage_form" placeholder="e.g. Tablet" value="<?= $fv('dosage_form') ?>">
                    </div>
                    <div class="af-field">
                        <label><i class="fa-solid fa-weight-scale"></i> Strength</label>
                        <input type="text" name="strength" placeholder="e.g. 500 mg" value="<?= $fv('strength') ?>">
                    </div>
                    <div class="af-field">
                        <label><i class="fa-solid fa-temperature-low"></i> Storage Conditions</label>
                        <input type="text" name="storage_temp" placeholder="e.g. Store below 25C" value="<?= $fv('storage_temp') ?>">
                    </div>
                    <div class="af-field">
                        <label><i class="fa-solid fa-triangle-exclamation"></i> Max Daily Dose</label>
                        <input type="text" name="max_daily_dose" placeholder="e.g. 8 Tablets / 24 Hours" value="<?= $fv('max_daily_dose') ?>">
                    </div>
                    <div class="af-field full">
                        <label><i class="fa-solid fa-file-medical"></i> Full Leaflet - English</label>
                        <textarea name="leaflet_text_en" placeholder="Enter the full medical leaflet in English..." required><?= $fv('leaflet_text_en') ?></textarea>
                    </div>
                    <div class="af-field full">
                        <label><i class="fa-solid fa-language"></i> Arabic Leaflet</label>
                        <div class="af-note" style="font-size:13px;color:var(--text-gray);margin:-2px 0 2px;">
                            Generated automatically from the English leaflet when you save. You do not type it here.
                        </div>
                    </div>
                    <div class="af-field">
                        <label><i class="fa-solid fa-photo-film"></i> Media Type</label>
                        <?php $media_val = (string) ($_POST['media_type'] ?? 'none'); ?>
                        <select name="media_type">
                            <option value="none"<?= $media_val === 'none' ? ' selected' : '' ?>>None</option>
                            <option value="image"<?= $media_val === 'image' ? ' selected' : '' ?>>Image</option>
                            <option value="video"<?= $media_val === 'video' ? ' selected' : '' ?>>Video</option>
                        </select>
                    </div>
                    <div class="af-field">
                        <label><i class="fa-solid fa-link"></i> Media Link (optional)</label>
                        <input type="text" name="media_url" placeholder="https://..." value="<?= $fv('media_url') ?>">
                    </div>
                    <div class="af-field">
                        <label><i class="fa-solid fa-qrcode"></i> QR Code Hash (scan result)</label>
                        <input type="text" name="qr_hash" placeholder="Paste the code carried by the box" value="<?= $fv('qr_hash') ?>" required>
                    </div>
                    <div class="af-field">
                        <label><i class="fa-regular fa-calendar"></i> Expiry Date</label>
                        <input type="date" name="expiry_date" value="<?= $fv('expiry_date') ?>" required>
                    </div>
                </div>

                <div class="af-actions">
                    <a href="admin_dashboard.php" class="af-btn ghost"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
                    <?php if ($tr_failed && !$saved_without_arabic): ?>
                        <button type="submit" name="allow_no_arabic" value="1" class="af-btn ghost"><i class="fa-solid fa-language"></i> Save with English leaflet only</button>
                        <button type="submit" class="af-btn"><i class="fa-solid fa-rotate-right"></i> Retry translation</button>
                    <?php else: ?>
                        <button type="submit" class="af-btn"><i class="fa-solid fa-floppy-disk"></i> Save to System</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </main>

    <script>
        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            document.getElementById('themeIcon').className = isDark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            document.getElementById('themeIcon').className = 'fa-solid fa-sun';
        }
    </script>
</body>
</html>
