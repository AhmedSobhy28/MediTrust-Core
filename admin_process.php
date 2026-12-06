<?php
require_once __DIR__ . '/backend/session.php';
// لو مش داخل كأدمن، اطرده لصفحة الدخول
if (empty($_SESSION['is_admin'])) {
    $_SESSION['redirect_to'] = 'admin_dashboard.php';
    header("Location: login.php");
    exit;
}
require 'backend/db.php';
require_once __DIR__ . '/backend/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: admin_dashboard.php");
    exit;
}

// Only a form rendered by this site may add a medicine.
if (!meditrust_csrf_ok()) {
    header("Location: admin_dashboard.php?expired=1");
    exit;
}

$name    = trim($_POST['name'] ?? '');
$leaflet = trim($_POST['leaflet'] ?? '');
$qr_hash = trim($_POST['qr_hash'] ?? '');
$expiry  = trim($_POST['expiry'] ?? '');
$batch   = trim($_POST['batch_number'] ?? '');

$state = 'ok';
$title = 'Medicine added';
$message = '';
$detail = '';
$saved_name = $name;

if ($name === '' || $qr_hash === '' || $expiry === '') {
    $state = 'bad';
    $title = 'Missing details';
    $message = 'The medicine was not saved because a required field was empty.';
    $detail = 'Go back, fill in the product name, the QR code hash and the expiry date, then save again.';
} else {
    try {
        $pdo->beginTransaction();

        // 0. منع تكرار نفس كود الـ QR
        $check = $pdo->prepare("SELECT id FROM qr_codes WHERE qr_hash = ? LIMIT 1");
        $check->execute([$qr_hash]);
        if ($check->fetch()) {
            throw new RuntimeException('This QR code hash is already registered.');
        }

        // 1. إضافة الدواء (الأعمدة الإجبارية اللي مش في الفورم بتتكتب فاضية)
        $stmt1 = $pdo->prepare("INSERT INTO medicines (product_name, generic_name, dosage_form, storage_temp, leaflet_text) VALUES (?, '', '', '', ?)");
        $stmt1->execute([$name, $leaflet]);
        $med_id = $pdo->lastInsertId();

        // 2. إضافة الـ QR Code (batch_number إجبارى في الداتا بيز)
        $stmt2 = $pdo->prepare("INSERT INTO qr_codes (medicine_id, qr_hash, batch_number, expiry_date) VALUES (?, ?, ?, ?)");
        $stmt2->execute([$med_id, $qr_hash, $batch, $expiry]);

        $pdo->commit();

        $message = 'The medicine is registered and its QR code is ready to print.';
        $detail = $saved_name . ' · code ' . $qr_hash;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('MediTrust admin_process failed: ' . $e->getMessage());
        $state = 'bad';
        $title = ($e instanceof RuntimeException) ? 'Could not save this medicine' : 'Something went wrong';
        $message = ($e instanceof RuntimeException) ? $e->getMessage() : 'Please check the details and try again.';
        $detail = 'Nothing was written to the database.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Result - MediTrust</title>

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

        .header { width: 100%; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center;
                  background: rgba(255,255,255,0.72); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
                  border-bottom: 1px solid rgba(15,23,42,0.08); }
        .header-left { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .logo-img { height: 45px; width: auto; object-fit: contain; }
        .logo-text-container { display: flex; flex-direction: column; justify-content: center; }
        .logo-title { font-weight: 700; font-size: 24px; line-height: 1.1; letter-spacing: -0.5px; color: var(--logo-text); }
        .logo-title .accent { color: var(--secure-green); }
        .logo-tagline { font-family: 'JetBrains Mono', monospace; font-size: 10px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--text-gray); }
        .header-right { display: flex; align-items: center; gap: 10px; }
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

    <main class="main-container">
        <div class="card center" style="max-width: 640px; margin: 0 auto;">
            <div class="state-icon <?= $state === 'ok' ? 'ok' : 'bad' ?>">
                <i class="fa-solid <?= $state === 'ok' ? 'fa-check' : 'fa-triangle-exclamation' ?>"></i>
            </div>
            <div class="eyebrow">Admin Console</div>
            <h2 style="margin-bottom: 10px;"><?= htmlspecialchars($title) ?></h2>
            <p class="sub" style="margin-bottom: 6px;"><?= htmlspecialchars($message) ?></p>
            <?php if ($detail !== ''): ?>
                <p class="mono muted" style="margin: 0;"><?= htmlspecialchars($detail) ?></p>
            <?php endif; ?>

            <div class="btn-row">
                <a href="admin_dashboard.php" class="btn-primary inline" style="text-decoration:none;">
                    <i class="fa-solid fa-table-columns"></i> Back to dashboard
                </a>
                <?php if ($state === 'ok'): ?>
                    <a href="add_med.php" class="btn-ghost"><i class="fa-solid fa-plus"></i> Add another</a>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="footer">
        Medi<span class="f-accent">Trust</span> &middot; Smart Packaging System
    </footer>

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
