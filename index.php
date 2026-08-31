<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediTrust - Verify Medicine</title>
    
    <link rel="icon" type="image/png" href="logo.png">
    
    <script src="https://unpkg.com/html5-qrcode"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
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

        /* الأقسام والتيم */
        .section-title { font-size: 22px; color: var(--text-dark); margin-bottom: 30px; margin-top: 20px; text-align: center; font-weight: 700; }
        .team-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 40px; }
        .supervisor-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 40px; }
        
        .person-card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 25px 10px 15px 10px; text-align: center; position: relative; z-index: 1; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .person-card:hover { transform: translateY(-8px); border-color: var(--secure-green); box-shadow: 0 10px 20px rgba(22, 163, 74, 0.1); }
        
        .img-placeholder { width: 50px; height: 50px; background: transparent; border-radius: 50%; margin: 0 auto 10px auto; display: flex; align-items: center; justify-content: center; font-size: 20px; color: var(--pharma-blue); border: 2px dashed var(--pharma-blue); transition: 0.3s; }
        .person-card:hover .img-placeholder { background: var(--gradient-primary); border-color: transparent; color: white; }
        
        /* 🚀 الكلاس الجديد الخاص بصور التيم */
        .team-photo {
            width: 100%;
            height: 100%;
            object-fit: cover; /* بيضمن إن الصورة تملأ الدايرة من غير ما تتمط */
            border-radius: 50%;
            padding: 2px; /* مسافة بسيطة بتخلي الـ Hover Gradient يظهر كبرواز ملون حوالين الصورة */
            box-sizing: border-box;
            transition: 0.3s;
        }
        .person-card:hover .team-photo {
            transform: scale(1.05); /* زووم بسيط للصورة مع الـ Hover بيدي إحساس احترافي */
        }
        
        .person-name { font-size: 13px; font-weight: 700; color: var(--text-dark); margin: 0; }
        .supervisor-name { font-size: 14px; font-weight: 800; margin: 0; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        
        .role-badge { position: absolute; top: 15px; left: 50%; transform: translateX(-50%); z-index: -1; background: var(--gradient-primary); color: white; font-size: 11px; font-weight: 700; padding: 6px 16px; border-radius: 20px; box-shadow: 0 0 15px rgba(22, 163, 74, 0.5); opacity: 0; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .person-card:hover .role-badge { top: -16px; opacity: 1; }
        .badge-leader { background: #f59e0b; box-shadow: 0 0 15px #f59e0b; color: #fff; }
        .badge-supervisor { background: var(--gradient-primary); box-shadow: 0 0 15px rgba(22, 163, 74, 0.4); color: #fff; }

        /* الفوتر الموحد */
        .footer { text-align: center; padding: 25px; margin-top: auto; font-size: 13px; font-weight: 600; color: var(--text-gray); border-top: 1px solid var(--border-color); }
        .footer .f-pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .footer .f-secure { color: var(--secure-green); transition: color 0.3s; }

        /* استجابة الموبايل */
        @media (max-width: 900px) { .team-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .team-grid { grid-template-columns: repeat(2, 1fr); } .supervisor-grid { grid-template-columns: 1fr; } .header { flex-direction: column; } }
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
            <a href="add_med.php" class="btn-admin"><i class="fa-solid fa-capsules"></i> Add Drug</a>
            <a href="reminders.php" class="btn-reminders"><i class="fa-solid fa-bell"></i> Reminders</a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        </div>
    </header>

    <main class="main-container">
        <div class="scanner-card">
            <h2>Verify Your Medicine</h2>
            <p>Scan the QR code on the packaging to verify authenticity and access smart leaflets.</p>
            <div id="reader"></div>
        </div>

        <h3 class="section-title">Meet The MediTrust Team</h3>
        <div class="team-grid">
            <div class="person-card"><div class="role-badge badge-leader">Leader</div><div class="img-placeholder"><img src="image/Nada.png" alt="Nada" class="team-photo"></div><p class="person-name">Nada Ahmed Said</p></div>
            <div class="person-card"><div class="role-badge">Member</div><div class="img-placeholder"><img src="image/Fatma.png" alt="Fatma" class="team-photo"></div><p class="person-name">Fatma Ragab Mohamed</p></div>
            <div class="person-card"><div class="role-badge">Member</div><div class="img-placeholder"><img src="image/Monica.png" alt="Monica" class="team-photo"></div><p class="person-name">Monica Moheb Gerges</p></div>
            <div class="person-card"><div class="role-badge">Member</div><div class="img-placeholder"><img src="image/Rewan.png" alt="Rewan" class="team-photo"></div><p class="person-name">Rewan Ramadan Khamis</p></div>
            
            <div class="person-card"><div class="role-badge">Member</div><div class="img-placeholder"><img src="image/Martina.png" alt="Martina" class="team-photo"></div><p class="person-name">Martina Ayman</p></div>
            <div class="person-card"><div class="role-badge">Member</div><div class="img-placeholder"><img src="image/Manar.png" alt="Manar" class="team-photo"></div><p class="person-name">Manar Salama</p></div>
            <div class="person-card"><div class="role-badge">Member</div><div class="img-placeholder"><img src="image/Malak.png" alt="Malak" class="team-photo"></div><p class="person-name">Malak Ahmed</p></div>
            <div class="person-card"><div class="role-badge">Member</div><div class="img-placeholder"><img src="image/Osama.png" alt="Osama" class="team-photo"></div><p class="person-name">Osama Helal</p></div>
        </div>

        <h3 class="section-title">Supervised By</h3>
        <div class="supervisor-grid">
            <div class="person-card"><div class="role-badge badge-supervisor">Supervisor</div><div class="img-placeholder"><img src="image/Dr_Osama.png" alt="Dr. Osama" class="team-photo"></div><p class="supervisor-name">Dr. Osama El-Nahhas</p></div>
            <div class="person-card"><div class="role-badge badge-supervisor">Supervisor</div><div class="img-placeholder"><img src="image/Dr_Radwa.png" alt="Dr. Radwa" class="team-photo"></div><p class="supervisor-name">Dr. Radwa Radi</p></div>
            <div class="person-card"><div class="role-badge badge-supervisor">Supervisor</div><div class="img-placeholder"><img src="image/Eng_Mohamed.png" alt="Eng. Mohamed" class="team-photo"></div><p class="supervisor-name">Eng. Mohamed Said</p></div>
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

        const config = { fps: 10, qrbox: {width: 250, height: 250}, aspectRatio: 1.0, rememberLastUsedCamera: true };
        
        function onScanSuccess(decodedText) {
            html5QrcodeScanner.clear();
            
            document.getElementById('reader').innerHTML = `
                <div style="padding: 60px 20px; text-align: center;">
                    <i class="fa-solid fa-shield-halved fa-beat" style="font-size: 40px; color: var(--secure-green);"></i>
                    <p style="margin-top: 15px; font-weight: 600; color: var(--text-dark);">Verifying Algorithms...</p>
                </div>
            `;
            
            // العداد الوهمي المحلي بنحتفظ بيه كاحتياطي فقط
            let scanHistory = JSON.parse(localStorage.getItem('qr_scan_history') || '{}');
            scanHistory[decodedText] = (scanHistory[decodedText] || 0) + 1;
            localStorage.setItem('qr_scan_history', JSON.stringify(scanHistory));
            let currentScanCount = scanHistory[decodedText];

            fetch('backend/verify_qr.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ qr_hash: decodedText })
            })
            .then(response => {
                if (!response.ok) throw new Error("Network Error");
                return response.json();
            })
            .then(data => {
                if (data.scan_count >= 5 || data.status === 'Suspicious' || data.status === 'Dangerous') {
                    window.location.href = 'scan_alert.php?status=' + encodeURIComponent(data.status) + '&msg=' + encodeURIComponent(data.message) + '&hash=' + encodeURIComponent(decodedText) + '&count=' + data.scan_count;
                } 
                else if (data.status === 'Safe') {
                    // التوجيه لصفحة النتيجة الخضراء الأول
                    window.location.href = 'scan_result.php?id=' + data.medicine_id;
                }
                else {
                    window.location.href = 'scan_alert.php?status=' + encodeURIComponent(data.status || 'DANGEROUS') + '&msg=' + encodeURIComponent(data.message || 'Unknown Product. Possible Counterfeit Product.') + '&hash=' + encodeURIComponent(decodedText) + '&count=' + (data.scan_count || currentScanCount);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                window.location.href = 'scan_alert.php?status=System Error&msg=Unrecognized format or connection error.&hash=' + encodeURIComponent(decodedText) + '&count=' + currentScanCount;
            });
        }
        
        let html5QrcodeScanner = new Html5QrcodeScanner("reader", config);
        html5QrcodeScanner.render(onScanSuccess);
    </script>
</body>
</html>