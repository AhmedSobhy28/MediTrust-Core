<?php
require_once __DIR__ . '/backend/session.php';
// لو مش داخل كأدمن، اطرده لصفحة الدخول
if (!isset($_SESSION['is_admin'])) {
    $_SESSION['redirect_to'] = 'medicines.php';
    header("Location: login.php");
    exit;
}
require 'backend/db.php';

$notice = '';
$notice_bad = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) ? $_POST['action'] : '') === 'delete_medicine') {
    $csrf_ok = !empty($_SESSION['med_delete_token']) && isset($_POST['csrf']) && hash_equals($_SESSION['med_delete_token'], (string) $_POST['csrf']);
    if (!$csrf_ok) {
        $notice = 'That delete request was not recognised. Reload the page and try again.';
        $notice_bad = true;
    } else {
        $delete_id = isset($_POST['medicine_id']) ? (int) $_POST['medicine_id'] : 0;
        try {
            $find = $pdo->prepare("SELECT product_name FROM medicines WHERE id = ? LIMIT 1");
            $find->execute([$delete_id]);
            $found = $find->fetch(PDO::FETCH_ASSOC);
            if (!$found) {
                $notice = 'That medicine is already gone.';
                $notice_bad = true;
            } else {
                $delete_name = (string) $found['product_name'];
                // A reminder belongs to a patient, so a medicine someone still takes is not ours to remove.
                $rem = $pdo->prepare("SELECT COUNT(*) FROM reminders WHERE medicine_id = ?");
                $rem->execute([$delete_id]);
                $rem_count = (int) $rem->fetchColumn();
                if ($rem_count > 0) {
                    $notice = $delete_name . ' still has ' . $rem_count . ' patient reminder' . ($rem_count === 1 ? '' : 's') . ' pointing at it, so nothing was deleted. Clear those reminders first.';
                    $notice_bad = true;
                } else {
                    $pdo->beginTransaction();
                    $pdo->prepare("DELETE FROM scan_history WHERE qr_code_id IN (SELECT id FROM qr_codes WHERE medicine_id = ?)")->execute([$delete_id]);
                    $pdo->prepare("DELETE FROM qr_codes WHERE medicine_id = ?")->execute([$delete_id]);
                    $pdo->prepare("DELETE FROM medicines WHERE id = ?")->execute([$delete_id]);
                    $pdo->commit();
                    $notice = $delete_name . ' deleted, with its QR code and its scan rows.';
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('MediTrust medicine delete failed: ' . $e->getMessage());
            $notice = 'Could not delete that medicine: ' . $e->getMessage();
            $notice_bad = true;
        }
    }
}

if (empty($_SESSION['med_delete_token'])) {
    $_SESSION['med_delete_token'] = bin2hex(random_bytes(16));
}
$csrf_delete = $_SESSION['med_delete_token'];

$medicines = $pdo->query(
    "SELECT m.id, m.product_name, COUNT(s.id) AS scans
       FROM medicines m
       LEFT JOIN qr_codes q ON q.medicine_id = m.id
       LEFT JOIN scan_history s ON s.qr_code_id = q.id
      GROUP BY m.id, m.product_name
      ORDER BY m.product_name"
)->fetchAll(PDO::FETCH_ASSOC);
$medicine_count = count($medicines);
$total_scans = 0;
foreach ($medicines as $row) { $total_scans += (int) $row['scans']; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicines - MediTrust</title>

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

        /* ---- delete control ---- */
        .row-del { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 50%;
                   border: 1px solid rgba(220,38,38,0.28); background: transparent; color: #b91c1c; cursor: pointer; transition: .2s; }
        .row-del:hover { background: rgba(220,38,38,0.10); border-color: rgba(220,38,38,0.5); }
        body.dark-mode .row-del { color: #fca5a5; border-color: rgba(248,113,113,0.32); }
        body.dark-mode .row-del:hover { background: rgba(248,113,113,0.14); }
        .notice { display: flex; align-items: center; gap: 10px; padding: 13px 16px; border-radius: 12px; font-size: 14px; margin-bottom: 18px; }
        .notice.ok { background: rgba(16,185,129,0.12); color: #0e7490; border: 1px solid rgba(16,185,129,0.30); }
        .notice.bad { background: rgba(220,38,38,0.10); color: #b91c1c; border: 1px solid rgba(220,38,38,0.28); }
        body.dark-mode .notice.ok { color: #6ee7b7; }
        body.dark-mode .notice.bad { color: #fca5a5; }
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
            <h2>Medicines</h2>
            <p class="sub">Registered medicines and how often each one has been scanned.</p>

            <?php if ($notice !== ''): ?>
                <div class="notice <?= $notice_bad ? 'bad' : 'ok' ?>"><i class="fa-solid <?= $notice_bad ? 'fa-triangle-exclamation' : 'fa-circle-check' ?>"></i> <?= htmlspecialchars($notice) ?></div>
            <?php endif; ?>
            <div style="display:flex;justify-content:flex-end;margin-bottom:14px;">
                <a href="qr_export.php" class="btn-link" style="display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border-radius:10px;"><i class="fa-solid fa-print"></i> Print QR codes</a>
            </div>

            <div class="stat-grid" style="grid-template-columns: 1fr 1fr;">
                <div class="stat">
                    <div class="n"><?= $medicine_count ?></div>
                    <div class="l">Medicines registered</div>
                </div>
                <div class="stat">
                    <div class="n"><?= $total_scans ?></div>
                    <div class="l">Total scans</div>
                </div>
            </div>

            <?php if ($medicine_count === 0): ?>
                <div class="empty">
                    <i class="fa-solid fa-prescription-bottle-medical"></i>
                    <strong>No medicines registered</strong>
                    Add a medicine from the dashboard and it will show up here.
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr><th>#</th><th>Medicine</th><th style="text-align:right;">Scans</th><th style="text-align:right;">Delete</th></tr>
                        </thead>
                        <tbody>
                            <?php $i = 0; foreach ($medicines as $row): $i++; ?>
                                <tr>
                                    <td class="mono muted"><?= $i ?></td>
                                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                                    <td class="mono" style="text-align:right;"><?= (int) $row['scans'] ?></td>
                                    <td style="text-align:right;">
                                        <form method="POST" action="medicines.php" style="display:inline;margin:0;" onsubmit='return confirm(<?= json_encode('Delete ' . $row['product_name'] . "?\n\nThis removes the medicine, its QR code and its scan rows. It cannot be undone.") ?>);'>
                                            <input type="hidden" name="action" value="delete_medicine">
                                            <input type="hidden" name="medicine_id" value="<?= (int) $row['id'] ?>">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf_delete) ?>">
                                            <button type="submit" class="row-del" title="Delete <?= htmlspecialchars($row['product_name']) ?>" aria-label="Delete <?= htmlspecialchars($row['product_name']) ?>"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td></td>
                                <td>Total scans across all medicines</td>
                                <td class="mono" style="text-align:right;"><?= $total_scans ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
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
