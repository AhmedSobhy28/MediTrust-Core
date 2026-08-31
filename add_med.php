<?php
session_start();
// الاعتماد على user_id بدلاً من email لضمان دقة 100%
if (!isset($_SESSION['user_id'])) { 
    $_SESSION['redirect_to'] = 'add_med.php';
    header("Location: login.php");
    exit();
}

require 'backend/db.php';

$is_success = false;
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("INSERT INTO medicines (product_name, generic_name, dosage_form, strength, storage_temp, max_daily_dose, leaflet_text, media_type, media_url) VALUES (:product_name, :generic_name, :dosage_form, :strength, :storage_temp, :max_daily_dose, :leaflet_text, :media_type, :media_url)");
        
        $stmt->execute([
            ':product_name' => $_POST['product_name'],
            ':generic_name' => $_POST['generic_name'],
            ':dosage_form' => $_POST['dosage_form'],
            ':strength' => $_POST['strength'],
            ':storage_temp' => $_POST['storage_temp'], 
            ':max_daily_dose' => $_POST['max_daily_dose'],
            ':leaflet_text' => $_POST['leaflet_text'],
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
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
        .logo-tagline { font-size: 11px; color: var(--text-gray); font-weight: 600; letter-spacing: 0.2px; transition: color 0.3s; }

        .header-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        
        .btn-dashboard { background-color: transparent; border: 2px solid var(--pharma-blue); color: var(--pharma-blue); text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .btn-dashboard i { transition: transform 0.3s ease; }
        .btn-dashboard:hover { background-color: var(--pharma-blue); color: white; transform: translateY(-4px); box-shadow: 0 10px 20px rgba(23, 37, 84, 0.2); }
        .btn-dashboard:hover i { transform: translateY(-3px) scale(1.1); }
        body.dark-mode .btn-dashboard { color: #60a5fa; border-color: #60a5fa; }
        body.dark-mode .btn-dashboard:hover { background-color: #3b82f6; color: white; box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3); }
        
        .btn-logout { background-color: transparent; border: 2px solid #ef4444; color: #ef4444; text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .btn-logout i { transition: transform 0.3s ease; }
        .btn-logout:hover { background-color: #ef4444; color: white; transform: translateY(-4px); box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3); }
        .btn-logout:hover i { transform: translateX(3px); }

        .btn-icon { background: var(--border-color); border: none; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text-dark); font-size: 16px; cursor: pointer; transition: all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); }
        .btn-icon:hover { background: var(--pharma-blue); color: white; transform: rotate(180deg) scale(1.15); box-shadow: 0 8px 15px rgba(23, 37, 84, 0.2); }
        body.dark-mode .btn-icon:hover { background: #f59e0b; color: white; box-shadow: 0 8px 15px rgba(245, 158, 11, 0.3); }

        .main-container { width: 100%; max-width: 800px; padding: 30px 20px; box-sizing: border-box; margin: 0 auto; flex: 1; }

        .form-card { background: var(--card-bg); border-radius: 20px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); transition: 0.3s; border-top: 5px solid var(--secure-green); box-sizing: border-box; }
        
        .form-header { text-align: center; margin-bottom: 30px; }
        .form-header i { font-size: 40px; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 10px; }
        .form-header h2 { margin: 0 0 5px 0; font-size: 26px; color: var(--text-dark); }
        .form-header p { margin: 0; font-size: 14px; color: var(--text-gray); }

        .alert { padding: 15px; border-radius: 10px; margin-bottom: 25px; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full-width { grid-column: span 2; }

        .form-group { text-align: left; }
        .form-group label { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group label i { color: var(--secure-green); font-size: 14px; }
        
        .form-control { width: 100%; padding: 14px 15px; border: 1px solid var(--border-color); border-radius: 10px; background-color: var(--input-bg); color: var(--text-dark); font-family: 'Poppins', sans-serif; font-size: 14px; transition: all 0.3s; box-sizing: border-box; }
        .form-control:focus { outline: none; border-color: var(--secure-green); box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15); }
        
        textarea.form-control { resize: vertical; min-height: 120px; }

        .btn-submit { grid-column: span 2; background: var(--gradient-primary); color: white; border: none; padding: 16px; border-radius: 10px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 10px; transition: 0.3s; display: flex; justify-content: center; align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(22, 163, 74, 0.2); }
        .btn-submit:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(22, 163, 74, 0.3); }

        .footer { text-align: center; padding: 25px; margin-top: auto; font-size: 13px; font-weight: 600; color: var(--text-gray); border-top: 1px solid var(--border-color); }
        .footer .f-pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .footer .f-secure { color: var(--secure-green); transition: color 0.3s; }

        @media (max-width: 768px) { 
            .form-grid { grid-template-columns: 1fr; } 
            .full-width { grid-column: span 1; }
            .btn-submit { grid-column: span 1; }
            .form-card { padding: 30px 20px; }
        }
        @media (max-width: 600px) { .header { flex-direction: column; gap: 15px;} .header-right { justify-content: center; width: 100%; } }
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
            <a href="index.php" class="btn-dashboard">
                <i class="fa-solid fa-home"></i> Home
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
            
            <div class="form-header">
                <i class="fa-solid fa-capsules"></i>
                <h2>Add New Drug</h2>
                <p>Enter the medicine details to register it and generate a QR code</p>
            </div>

            <?php if ($is_success): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i> Drug has been successfully added to the system!
                </div>
            <?php endif; ?>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="form-grid">
                
                <div class="form-group">
                    <label><i class="fa-solid fa-pills"></i> Product Name</label>
                    <input type="text" class="form-control" name="product_name" placeholder="e.g. Panadol Extra" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-flask"></i> Generic Name</label>
                    <input type="text" class="form-control" name="generic_name" placeholder="e.g. Paracetamol" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-box-open"></i> Dosage Form</label>
                    <input type="text" class="form-control" name="dosage_form" placeholder="e.g. Tablet" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-weight-scale"></i> Strength</label>
                    <input type="text" class="form-control" name="strength" placeholder="e.g. 500 mg" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-temperature-half"></i> Storage Conditions</label>
                    <input type="text" class="form-control" name="storage_temp" placeholder="e.g. Store below 25°C" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-triangle-exclamation" style="color: #ef4444;"></i> Max Daily Dose</label>
                    <input type="text" class="form-control" name="max_daily_dose" placeholder="e.g. 8 Tablets / 24 Hours" required>
                </div>

                <div class="form-group full-width">
                    <label><i class="fa-solid fa-file-medical"></i> Full Leaflet</label>
                    <textarea class="form-control" name="leaflet_text" placeholder="Enter the full medical leaflet details here..." required></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-photo-film"></i> Media Type</label>
                    <select class="form-control" name="media_type">
                        <option value="none">No Media (Text Only)</option>
                        <option value="image">Image (URL or Local Path)</option>
                        <option value="video">Video (YouTube URL)</option>
                        <option value="external_3d">Custom 3D Model (Spline Link)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-link"></i> Media Link (Optional)</label>
                    <input type="text" class="form-control" name="media_url" placeholder="e.g. YouTube, Image path, or Spline 3D Link">
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-qrcode"></i> QR Code Hash</label>
                    <input type="text" class="form-control" name="qr_hash" placeholder="Enter the generated QR code string" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-regular fa-calendar-days"></i> Expiry Date</label>
                    <input type="date" class="form-control" name="expiry_date" required>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Save Drug to System
                </button>

            </form>

        </div>
    </main>

    <footer class="footer">
        Made by <span class="f-pharma">Medi</span><span class="f-secure">Trust</span> Team © 2026
    </footer>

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