<?php
require_once __DIR__ . '/backend/session.php';
if (!isset($_SESSION['is_admin'])) {
    $_SESSION['redirect_to'] = 'qr_export.php';
    header("Location: login.php");
    exit;
}
require 'backend/db.php';
require 'backend/links.php';

$codes = [];
try {
    $codes = $pdo->query(
        "SELECT m.product_name, m.generic_name, m.dosage_form, m.strength,
                q.qr_hash, q.expiry_date
           FROM qr_codes q
           JOIN medicines m ON m.id = q.medicine_id
          WHERE q.is_active = 1
          ORDER BY m.product_name, q.id"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('MediTrust qr export failed: ' . $e->getMessage());
}
$code_count = count($codes);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR codes for printing - MediTrust</title>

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


        /* ===== QR export (labels) ===== */
        .qx-toolbar { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-bottom: 18px; flex-wrap: wrap; }
        .qx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px; }
        .qx-label { border: 1px solid var(--border-color); border-radius: 18px; padding: 16px 14px; text-align: center;
                    background: rgba(255,255,255,0.55); break-inside: avoid; page-break-inside: avoid; }
        body.dark-mode .qx-label { background: rgba(255,255,255,0.03); border-color: rgba(255,255,255,0.10); }
        .qx-label .qr { display: flex; justify-content: center; margin-bottom: 10px; }
        .qx-label .qr canvas, .qx-label .qr img { width: 148px; height: 148px; background: #fff; border-radius: 10px; padding: 6px; }
        .qx-name { font-weight: 700; font-size: 15px; letter-spacing: -0.01em; color: var(--text-dark); }
        .qx-meta { font-size: 12px; color: var(--text-gray); margin-top: 2px; }
        .qx-exp { font-family: 'JetBrains Mono', monospace; font-size: 11px; color: var(--eyebrow); margin-top: 8px; letter-spacing: 0.04em; }
        .qx-hash { font-family: 'JetBrains Mono', monospace; font-size: 9px; color: var(--text-gray); margin-top: 6px; word-break: break-all; }
        .qx-count { font-family: 'JetBrains Mono', monospace; font-size: 11px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--text-gray); }

        @media print {
            @page { size: A4; margin: 10mm; }
            body, body.dark-mode { background: #fff !important; color: #111 !important; }
            body::before, body::after { display: none !important; }
            .header, .qx-toolbar { display: none !important; }
            .main-container, .main-container.wide { padding: 0 !important; max-width: 100% !important; width: 100% !important; margin: 0 !important; }
            .card { background: #fff !important; border: none !important; box-shadow: none !important; backdrop-filter: none !important;
                    -webkit-backdrop-filter: none !important; padding: 0 !important; border-radius: 0 !important; }
            .card::before { display: none !important; }
            .eyebrow, .card h2, .card .sub, .qx-count { color: #111 !important; }
            .card h2 { font-size: 18pt !important; margin-bottom: 2mm !important; }
            .card .sub { margin-bottom: 6mm !important; font-size: 10pt !important; }
            .qx-grid { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; gap: 5mm !important; width: 100% !important; }
            .qx-label { background: #fff !important; border: 1px solid #cbd5e1 !important; border-radius: 8px !important; padding: 4mm !important; }
            .qx-label { display: flex !important; flex-direction: column !important; align-items: center !important; overflow: hidden !important; }
            .qx-label .qr { width: 100% !important; overflow: hidden !important; }
            .qx-label .qr canvas, .qx-label .qr img { width: 30mm !important; height: 30mm !important; max-width: 100% !important; max-height: 30mm !important; object-fit: contain !important; padding: 0 !important; border-radius: 0 !important; display: block !important; }
            .qx-name, .qx-meta, .qx-hash { color: #111 !important; }
            .qx-exp { color: #0e7490 !important; }
        }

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
            <a href="add_med.php" class="btn-link"><i class="fa-solid fa-capsules"></i> Add Drug</a>
            <a href="patients.php" class="btn-link"><i class="fa-solid fa-user-injured"></i> Patients</a>
            <a href="medicines.php" class="btn-link nav-active"><i class="fa-solid fa-pills"></i> Medicines</a>
            <a href="logout.php" class="btn-link"><i class="fa-solid fa-right-from-bracket"></i> Log out</a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()" aria-label="Toggle dark mode"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        </div>
    </header>

    <main class="main-container wide">
        <div class="card">
            <div class="eyebrow">Admin Console</div>
            <h2>QR codes for printing</h2>
            <p class="sub">Every active QR code as a printable label - code, medicine, dosage and expiry.</p>

            <div class="qx-toolbar">
                <span class="qx-count"><?= $code_count ?> label<?= $code_count === 1 ? '' : 's' ?></span>
                <a href="medicines.php" class="btn-link"><i class="fa-solid fa-arrow-left"></i> Medicines</a>
                <a href="#" class="btn-link" onclick="window.print(); return false;"><i class="fa-solid fa-print"></i> Print / Save as PDF</a>
            </div>

            <?php if ($code_count === 0): ?>
                <div class="empty">
                    <i class="fa-solid fa-qrcode"></i>
                    <strong>No QR codes to print yet</strong>
                    Add a medicine and its QR code, then come back here to print the labels.
                </div>
            <?php else: ?>
                <div class="qx-grid">
                    <?php foreach ($codes as $c): ?>
                        <div class="qx-label">
                            <div class="qr" data-hash="<?= htmlspecialchars($c['qr_hash']) ?>" data-url="<?= htmlspecialchars(meditrust_leaflet_url($c['qr_hash'])) ?>"></div>
                            <div class="qx-name"><?= htmlspecialchars($c['product_name']) ?></div>
                            <div class="qx-meta"><?= htmlspecialchars(trim($c['dosage_form'] . ' ' . $c['strength'])) ?></div>
                            <div class="qx-exp">EXP <?= htmlspecialchars($c['expiry_date'] ?: 'not set') ?></div>
                            <div class="qx-hash"><?= htmlspecialchars($c['qr_hash']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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

    <script src="qrcode.min.js"></script>
    <script>
        document.querySelectorAll('.qr[data-hash]').forEach(function (el) {
            new QRCode(el, {
                text: el.getAttribute('data-url') || el.getAttribute('data-hash'),
                width: 148,
                height: 148,
                correctLevel: QRCode.CorrectLevel.M
            });
        });
    </script>
</body>
</html>
