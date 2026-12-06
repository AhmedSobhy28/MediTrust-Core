<?php
require_once __DIR__ . '/backend/session.php';
// لو مش داخل كأدمن، اطرده لصفحة الدخول
if (!isset($_SESSION['is_admin'])) {
    $_SESSION['redirect_to'] = 'admin_dashboard.php';
    header("Location: login.php");
    exit;
}
require 'backend/db.php';
require_once __DIR__ . '/backend/csrf.php';

$patient_count  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE TRIM(role) <> 'vip'")->fetchColumn();
$medicine_count = (int) $pdo->query("SELECT COUNT(*) FROM medicines")->fetchColumn();
$total_scans    = (int) $pdo->query("SELECT COUNT(*) FROM scan_history")->fetchColumn();

$reminders = $pdo->query(
    "SELECT r.id, r.dose_amount, r.reminder_time, r.days_of_week,
            u.email AS patient_email, m.product_name
       FROM reminders r
       LEFT JOIN users u ON u.id = r.user_id
       LEFT JOIN medicines m ON m.id = r.medicine_id
      ORDER BY u.email ASC, r.reminder_time ASC"
)->fetchAll(PDO::FETCH_ASSOC);
$reminder_count = count($reminders);

$unknown = [];
try {
    $unknown = $pdo->query(
        "SELECT qr_hash, COUNT(*) AS times, MAX(scan_timestamp) AS last_seen
           FROM unknown_scans
          GROUP BY qr_hash
          ORDER BY last_seen DESC
          LIMIT 50"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('MediTrust unknown scan list failed: ' . $e->getMessage());
}
// توقيت السيرفر UTC، بنعرضه بتوقيت القاهرة زي باقي التطبيق
try {
    $cairo_tz = new DateTimeZone('Africa/Cairo');
    // ساعة السيرفر مش UTC، فبنقيس الفرق بينها وبين الوقت الحقيقي مرة واحدة
    $db_now = $pdo->query("SELECT NOW()")->fetchColumn();
    $server_offset = strtotime($db_now) - time();
    foreach ($unknown as $i => $u) {
        if (empty($u['last_seen'])) { continue; }
        $real_ts = strtotime($u['last_seen']) - $server_offset;
        $d = new DateTime('@' . $real_ts);
        $d->setTimezone($cairo_tz);
        $unknown[$i]['last_seen_local'] = $d->format('d M Y - h:i A');
    }
} catch (Throwable $e) {
    error_log('MediTrust unknown scan timezone failed: ' . $e->getMessage());
}
$unknown_count = count($unknown);
$unknown_total = 0;
foreach ($unknown as $u) { $unknown_total += (int) $u['times']; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MediTrust</title>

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
        .days-cell { font-family: 'JetBrains Mono', monospace; font-size: 11.5px; letter-spacing: 0.06em; color: var(--text-gray);
                     white-space: normal; line-height: 1.6; max-width: 190px; }
        @media (max-width: 700px) { .days-cell { font-size: 10.5px; letter-spacing: 0.04em; } }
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
            <a href="admin_dashboard.php" class="btn-link nav-active"><i class="fa-solid fa-table-columns"></i> Dashboard</a>
            <a href="add_med.php" class="btn-link"><i class="fa-solid fa-capsules"></i> Add Drug</a>
            <a href="patients.php" class="btn-link"><i class="fa-solid fa-user-injured"></i> Patients</a>
            <a href="medicines.php" class="btn-link"><i class="fa-solid fa-pills"></i> Medicines</a>
            <a href="logout.php" class="btn-link"><i class="fa-solid fa-right-from-bracket"></i> Log out</a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()" aria-label="Toggle dark mode"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        </div>
    </header>

    <main class="main-container wide">
        <div class="card">
            <div class="eyebrow">Admin Console</div>
            <h2>Add New Medicine</h2>
            <p class="sub">Register a medicine and its QR code in the database.</p>

            <form action="admin_process.php" method="POST">
                <?= meditrust_csrf_field() ?>
                <div class="form-group">
                    <label><i class="fa-solid fa-pills"></i> Product Name</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-file-medical"></i> Leaflet Text</label>
                    <textarea name="leaflet" required></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-qrcode"></i> QR Code Hash (Scan result)</label>
                    <input type="text" name="qr_hash" required>
                </div>
                <div class="form-group">
                    <label><i class="fa-regular fa-calendar"></i> Expiry Date</label>
                    <input type="date" name="expiry" required>
                </div>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save to System</button>
            </form>
        </div>

        <div class="card">
            <div class="eyebrow">Overview</div>
            <h2>System at a glance</h2>
            <p class="sub">Live counts from the database.</p>

            <div class="stat-grid">
                <a class="stat" href="patients.php" style="text-decoration:none; color:inherit; display:block;">
                    <div class="n"><?= $patient_count ?></div>
                    <div class="l">Patients</div>
                </a>
                <a class="stat" href="medicines.php" style="text-decoration:none; color:inherit; display:block;">
                    <div class="n"><?= $medicine_count ?></div>
                    <div class="l">Medicines</div>
                </a>
                <div class="stat">
                    <div class="n"><?= $total_scans ?></div>
                    <div class="l">Scans recorded</div>
                </div>
            </div>

            <div class="card-sub">
                <div class="section-head">
                    <h3>Unregistered codes scanned</h3>
                    <span class="pill"><?= $unknown_total ?> scans</span>
                </div>

                <?php if ($unknown_count === 0): ?>
                    <div class="empty">
                        <i class="fa-solid fa-shield-halved"></i>
                        <strong>No unknown codes scanned</strong>
                        Every scan so far matched a registered QR code.
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Times scanned</th>
                                    <th>Last seen</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($unknown as $u): ?>
                                    <tr>
                                        <td class="mono"><?= htmlspecialchars($u['qr_hash']) ?></td>
                                        <td class="mono"><?= (int) $u['times'] ?></td>
                                        <td class="mono muted"><?= htmlspecialchars($u['last_seen_local'] ?? $u['last_seen']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card-sub">
                <div class="section-head">
                    <h3>Reminders created by patients</h3>
                    <span class="pill"><?= $reminder_count ?> total</span>
                </div>

                <?php if ($reminder_count === 0): ?>
                    <div class="empty">
                        <i class="fa-solid fa-bell-slash"></i>
                        <strong>No reminders yet</strong>
                        Patients have not created any reminders. New ones will appear here with who made them and for which medicine.
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Medicine</th>
                                    <th>Dose</th>
                                    <th>Time</th>
                                    <th>Days</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reminders as $r): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($r['patient_email'] ?? 'unknown patient') ?></td>
                                        <td><?= htmlspecialchars($r['product_name'] ?? 'deleted medicine') ?></td>
                                        <td class="mono"><?= htmlspecialchars($r['dose_amount']) ?></td>
                                        <td class="mono"><?= htmlspecialchars(substr($r['reminder_time'], 0, 5)) ?></td>
                                        <td class="days-cell"><?php
                                            $day_map = ['0'=>'Sun','1'=>'Mon','2'=>'Tue','3'=>'Wed','4'=>'Thu','5'=>'Fri','6'=>'Sat'];
                                            $day_labels = [];
                                            foreach (explode(',', (string) $r['days_of_week']) as $d) {
                                                $d = trim($d);
                                                if ($d === '') { continue; }
                                                $day_labels[] = $day_map[$d] ?? $d;
                                            }
                                            echo htmlspecialchars(implode(' ', $day_labels));
                                        ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
