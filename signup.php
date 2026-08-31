<?php
session_start();
require 'backend/db.php';

// لو المستخدم مسجل دخوله فعلاً وفتح صفحة إنشاء حساب بالغلط، نرجعه للرئيسية
if (isset($_SESSION['user_id']) || isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // التأكد من عدم تكرار الإيميل في قاعدة البيانات
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    
    if ($stmt->fetch()) {
        $error = "This email is already registered!";
    } else {
        // تشفير كلمة المرور (Security Best Practice)
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        $insert = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (:name, :email, :pass)");
        if ($insert->execute(['name' => $name, 'email' => $email, 'pass' => $hashed_password])) {
            $success = "Account created successfully! You can now login.";
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - MediTrust</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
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
        .logo-tagline { font-size: 11px; color: var(--logo-text-pharma); opacity: 0.8; font-weight: 600; letter-spacing: 0.2px; transition: color 0.3s; }

        .header-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        
        /* تأثيرات الأزرار العلوية */
        .btn-scan { background-color: transparent; border: 2px solid var(--secure-green); color: var(--secure-green); text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .btn-scan i { transition: transform 0.3s ease; }
        .btn-scan:hover { background-color: var(--secure-green); color: white; transform: translateY(-4px); box-shadow: 0 10px 20px rgba(22, 163, 74, 0.3); }
        .btn-scan:hover i { transform: scale(1.2) rotate(-10deg); }

        @keyframes ring-bell { 0% { transform: rotate(0); } 20% { transform: rotate(15deg); } 40% { transform: rotate(-10deg); } 60% { transform: rotate(10deg); } 80% { transform: rotate(-5deg); } 100% { transform: rotate(0); } }
        .btn-reminders { background-color: transparent; border: 2px solid #f59e0b; color: #f59e0b; text-decoration: none; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .btn-reminders:hover { background-color: #f59e0b; color: white; transform: translateY(-4px); box-shadow: 0 10px 20px rgba(245, 158, 11, 0.2); }
        .btn-reminders:hover i { animation: ring-bell 0.6s ease-in-out infinite; }
        body.dark-mode .btn-reminders { color: #fbbf24; border-color: #fbbf24; }
        body.dark-mode .btn-reminders:hover { background-color: #f59e0b; color: white; box-shadow: 0 10px 20px rgba(245, 158, 11, 0.3); }

        .btn-icon { background: var(--border-color); border: none; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text-dark); font-size: 16px; cursor: pointer; transition: all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); }
        .btn-icon:hover { background: var(--pharma-blue); color: white; transform: rotate(180deg) scale(1.15); box-shadow: 0 8px 15px rgba(23, 37, 84, 0.2); }
        body.dark-mode .btn-icon:hover { background: #f59e0b; color: white; box-shadow: 0 8px 15px rgba(245, 158, 11, 0.3); }

        .main-container { width: 100%; padding: 20px; box-sizing: border-box; display: flex; justify-content: center; align-items: center; flex: 1; }

        .form-card { width: 100%; max-width: 450px; background: var(--card-bg); border-radius: 20px; padding: 40px 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); transition: 0.3s; border-top: 5px solid var(--secure-green); box-sizing: border-box; }
        
        .form-header { text-align: center; margin-bottom: 25px; }
        .form-header i { font-size: 45px; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 15px; }
        .form-header h2 { margin: 0 0 5px 0; font-size: 26px; color: var(--text-dark); }
        .form-header p { margin: 0; font-size: 14px; color: var(--text-gray); }

        /* تنسيق الرسايل (Error & Success) المتجاوبة مع الدارك مود */
        .alert { padding: 12px 15px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px; border-left: 4px solid; }
        .alert-error { background-color: #fef2f2; color: #b91c1c; border-color: #ef4444; }
        .alert-success { background-color: #f0fdf4; color: #15803d; border-color: #22c55e; }
        body.dark-mode .alert-error { background-color: #450a0a; color: #fca5a5; border-color: #ef4444; }
        body.dark-mode .alert-success { background-color: #052e16; color: #86efac; border-color: #22c55e; }

        .form-group { margin-bottom: 18px; text-align: left; }
        .form-group label { display: block; font-size: 14px; font-weight: 600; color: var(--text-dark); margin-bottom: 8px; }
        .form-control { width: 100%; padding: 14px 15px; border: 1px solid var(--border-color); border-radius: 10px; background-color: var(--input-bg); color: var(--text-dark); font-family: 'Poppins', sans-serif; font-size: 14px; transition: all 0.3s; box-sizing: border-box; }
        .form-control:focus { outline: none; border-color: var(--secure-green); box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15); }

        .btn-submit { width: 100%; background: var(--gradient-primary); color: white; border: none; padding: 15px; border-radius: 10px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 10px; transition: 0.3s; display: flex; justify-content: center; align-items: center; gap: 8px; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(22, 163, 74, 0.3); }

        .signup-link { text-align: center; margin-top: 25px; font-size: 14px; color: var(--text-gray); }
        .signup-link a { color: var(--secure-green); font-weight: 700; text-decoration: none; transition: 0.3s; }
        .signup-link a:hover { color: var(--pharma-blue); }

        .footer { text-align: center; padding: 20px; margin-top: auto; font-size: 13px; font-weight: 600; color: var(--text-gray); border-top: 1px solid var(--border-color); }
        .footer .f-pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .footer .f-secure { color: var(--secure-green); transition: color 0.3s; }

        @media (max-width: 600px) { 
            .header-right { justify-content: center; width: 100%; margin-top: 10px; }
            .header { flex-direction: column; }
            .form-card { padding: 30px 20px; }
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
            <a href="index.php" class="btn-scan">
                <i class="fa-solid fa-qrcode"></i> Scan
            </a>
            <a href="reminders.php" class="btn-reminders">
                <i class="fa-solid fa-bell"></i> Reminders
            </a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()">
                <i class="fa-solid fa-moon" id="themeIcon"></i>
            </button>
        </div>
    </header>

    <main class="main-container">
        <div class="form-card">
            
            <div class="form-header">
                <i class="fa-solid fa-user-plus"></i>
                <h2>Create an Account</h2>
                <p>Join MediTrust to manage your medication reminders.</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= $error ?></div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= $success ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" class="form-control" name="name" placeholder="e.g. Ahmed Sobhy" required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" class="form-control" name="email" placeholder="Enter your email" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" class="form-control" name="password" placeholder="Create a strong password" required minlength="6">
                </div>

                <button type="submit" class="btn-submit">
                    Sign Up <i class="fa-solid fa-user-check"></i>
                </button>

                <div class="signup-link">
                    Already have an account? <a href="login.php">Log in here</a>
                </div>
            </form>

        </div>
    </main>

    <footer class="footer">
        Made by <span class="f-pharma">Medi</span><span class="f-secure">Trust</span> Team © 2026
    </footer>

    <script>
        const themeToggleBtn = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        
        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const isDarkMode = document.body.classList.contains('dark-mode');
            themeIcon.className = isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
        }
        
        if(localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            themeIcon.className = 'fa-solid fa-sun';
        }
    </script>
</body>
</html>