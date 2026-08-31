<?php
require 'backend/db.php';
$medicine_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($medicine_id === 0) die("Invalid ID.");

$stmt = $pdo->prepare("SELECT * FROM medicines WHERE id = :id");
$stmt->execute(['id' => $medicine_id]);
$medicine = $stmt->fetch();
if (!$medicine) die("Medicine not found.");

$storage_data = "";
if (!empty($medicine['storage_conditions'])) {
    $storage_data = $medicine['storage_conditions'];
} elseif (!empty($medicine['storage_temp'])) {
    $storage_data = $medicine['storage_temp'];
} else {
    $storage_data = "Please refer to the original packaging.";
}

// ==========================================
// خوارزمية استخراج ID اليوتيوب
// ==========================================
// ==========================================
// خوارزمية استخراج ID اليوتيوب (النسخة الشاملة)
// ==========================================
function getYouTubeEmbedUrl($url) {
    $youtube_id = '';
    // الخوارزمية دي بتصطاد أي لينك (عادي، Shorts، موبايل، Embed)
    if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=|shorts/)|youtu\.be/)([^"&?/\s]{11})%i', $url, $match)) {
        $youtube_id = $match[1];
    }
    return !empty($youtube_id) ? 'https://www.youtube.com/embed/' . $youtube_id : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($medicine['product_name']) ?> - Smart Leaflet</title>
    
    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* المتغيرات والألوان */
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
            --danger-bg: #fef2f2;
            --danger-border: #fca5a5;
            --danger-text: #b91c1c;
            --btn-control-bg: #e2e8f0;
            --btn-control-text: #334155;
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
            --danger-bg: #450a0a;
            --danger-border: #7f1d1d;
            --danger-text: #fca5a5;
            --btn-control-bg: #334155;
            --btn-control-text: #f8fafc;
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
        .btn-icon { background: var(--border-color); border: none; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text-dark); font-size: 16px; cursor: pointer; transition: 0.3s; }

        .main-container { width: 100%; max-width: 800px; padding: 30px 20px; box-sizing: border-box; margin: 0 auto; flex: 1; }

        .leaflet-card { background: var(--card-bg); border-radius: 20px; padding: 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.04); transition: 0.3s; border-top: 5px solid var(--pharma-blue); box-sizing: border-box; }
        
        .controls-wrapper { display: flex; gap: 10px; margin-bottom: 30px; background: var(--bg-light); padding: 12px; border-radius: 12px; border: 1px solid var(--border-color); }
        .controls-wrapper button { font-family: 'Poppins', sans-serif; background: var(--btn-control-bg); color: var(--btn-control-text); border: none; padding: 10px 5px; border-radius: 8px; cursor: pointer; font-weight: 600; flex: 1; transition: 0.3s; font-size: 13px; display: flex; justify-content: center; align-items: center; gap: 6px; }
        .controls-wrapper button:hover { opacity: 0.8; transform: translateY(-2px); }
        .btn-audio { background: var(--secure-green) !important; color: white !important; box-shadow: 0 4px 15px rgba(22, 163, 74, 0.2); }

        .medicine-header { text-align: center; margin-bottom: 35px; border-bottom: 2px solid var(--border-color); padding-bottom: 25px; }
        .medicine-header h2 { color: var(--pharma-blue); font-weight: 800; font-size: 32px; margin: 0 0 10px 0; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        
        /* تنسيقات صندوق الصورة/الفيديو */
        .media-container { width: 100%; border-radius: 15px; overflow: hidden; margin-bottom: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); border: 2px solid var(--border-color); background: #000; }
        .media-container iframe { display: block; width: 100%; height: 350px; border: none; }
        .media-container img { display: block; width: 100%; height: auto; object-fit: contain; }

        .info-group { margin-bottom: 25px; }
        .info-label { display: flex; align-items: center; gap: 8px; color: var(--text-gray); font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
        .info-label i { color: var(--secure-green); font-size: 14px; }
        .info-value { display: block; color: var(--text-dark); font-size: 16px; font-weight: 500; line-height: 1.6; transition: font-size 0.2s; }

        .max-dose-box { background: var(--danger-bg); padding: 18px 20px; border-radius: 12px; border-left: 5px solid var(--danger-text); margin: 30px 0; border-right: 1px solid var(--danger-border); border-top: 1px solid var(--danger-border); border-bottom: 1px solid var(--danger-border); }
        .max-dose-box .info-label { color: var(--danger-text); }
        .max-dose-box .info-label i { color: var(--danger-text); }
        .max-dose-box .info-value { color: var(--danger-text); font-weight: 700; font-size: 18px; }

        .full-leaflet-content { padding: 20px; background: var(--bg-light); border-radius: 12px; border: 1px solid var(--border-color); margin-top: 10px; }
        .full-leaflet-content .info-value { color: var(--text-dark); font-weight: 400; }

        .btn-back-scanner { display: block; width: 100%; background: transparent; color: var(--text-dark); text-align: center; text-decoration: none; border: 2px solid var(--border-color); padding: 16px; border-radius: 12px; font-weight: 700; font-size: 16px; transition: 0.3s; margin-top: 40px; box-sizing: border-box; }
        .btn-back-scanner:hover { background: var(--border-color); }
        .btn-back-scanner i { margin-right: 8px; }

        .footer { text-align: center; padding: 25px; margin-top: auto; font-size: 13px; font-weight: 600; color: var(--text-gray); border-top: 1px solid var(--border-color); }
        .footer .f-pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .footer .f-secure { color: var(--secure-green); transition: color 0.3s; }

        @media (max-width: 768px) { .leaflet-card { padding: 30px 20px; } .medicine-header h2 { font-size: 26px; } .media-container iframe { height: 250px; } }
        @media (max-width: 600px) { .header { flex-direction: column; gap: 15px;} .header-right { justify-content: center; width: 100%; } .controls-wrapper { flex-direction: column; } }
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
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()">
                <i class="fa-solid fa-moon" id="themeIcon"></i>
            </button>
        </div>
    </header>

    <main class="main-container">
        <div class="leaflet-card">
            
            <div class="controls-wrapper">
                <button onclick="changeFontSize(1)"><i class="fa-solid fa-magnifying-glass-plus"></i> A+ (Larger)</button>
                <button onclick="changeFontSize(-1)"><i class="fa-solid fa-magnifying-glass-minus"></i> A- (Smaller)</button>
                <button class="btn-audio" onclick="readAloud()"><i class="fa-solid fa-volume-high"></i> Read Aloud</button>
            </div>

            <div id="content-to-read">
                
                <div class="medicine-header">
                    <h2><?= htmlspecialchars($medicine['product_name']) ?></h2>
                </div>

                <?php 
                $media_type = isset($medicine['media_type']) ? $medicine['media_type'] : 'none';
                $media_url = isset($medicine['media_url']) ? $medicine['media_url'] : '';

                if ($media_type === 'video' && !empty($media_url)): 
                    $embed_url = getYouTubeEmbedUrl($media_url);
                    if ($embed_url):
                ?>
                    <div class="media-container">
                        <iframe src="<?= htmlspecialchars($embed_url) ?>" allowfullscreen></iframe>
                    </div>

                <?php endif; elseif ($media_type === 'image' && !empty($media_url)): ?>
                    <div class="media-container" id="mediaBox" style="background: transparent; box-shadow: none; border: none; margin-bottom: 30px;">
                        <img src="<?= htmlspecialchars($media_url) ?>" alt="Medicine Details" style="width: 100%; border-radius: 12px; display: block;" onerror="document.getElementById('mediaBox').style.display='none';">
                    </div>

<?php elseif ($media_type === 'external_3d' && !empty($media_url)): ?>
                    <div class="media-container" style="border: 2px solid var(--border-color); background: transparent; border-radius: 15px; overflow: hidden; margin-bottom: 30px; height: 320px; display: flex; justify-content: center; align-items: center;">
                        
                        <iframe src="<?= htmlspecialchars($media_url) ?>" frameborder="0" width="100%" height="100%" style="border: none; background: transparent;" allowtransparency="true" scrolling="no"></iframe>
                    
                    </div>
                <?php endif; ?>

                <div class="info-group">
                    <span class="info-label"><i class="fa-solid fa-flask"></i> Generic Name</span>
                    <span class="info-value"><?= htmlspecialchars($medicine['generic_name']) ?></span>
                </div>

                <div class="info-group">
                    <span class="info-label"><i class="fa-solid fa-pills"></i> Dosage Form & Strength</span>
                    <span class="info-value">
                        <?= htmlspecialchars($medicine['dosage_form']) ?> 
                        <?php if(!empty($medicine['strength'])): ?>
                            - <?= htmlspecialchars($medicine['strength']) ?>
                        <?php endif; ?>
                    </span>
                </div>

                <div class="info-group">
                    <span class="info-label"><i class="fa-solid fa-temperature-half"></i> Storage Conditions</span>
                    <span class="info-value"><?= htmlspecialchars($storage_data) ?></span>
                </div>
                
                <?php if(!empty($medicine['max_daily_dose'])): ?>
                    <div class="info-group max-dose-box">
                        <span class="info-label"><i class="fa-solid fa-triangle-exclamation"></i> Maximum Daily Dose</span>
                        <span class="info-value"><?= htmlspecialchars($medicine['max_daily_dose']) ?></span>
                    </div>
                <?php endif; ?>

                <div class="info-group">
                    <span class="info-label"><i class="fa-solid fa-file-medical"></i> Full Leaflet</span>
                    <div class="full-leaflet-content">
                        <span class="info-value"><?= nl2br(htmlspecialchars($medicine['leaflet_text'])) ?></span>
                    </div>
                </div>

            </div>

            <a href="index.php" class="btn-back-scanner">
                <i class="fa-solid fa-qrcode"></i> Back to Scanner
            </a>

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

        let currentFontSize = 16;
        const textContainer = document.getElementById('content-to-read');

        function changeFontSize(step) {
            currentFontSize += (step * 2);
            if(currentFontSize < 14) currentFontSize = 14;
            if(currentFontSize > 28) currentFontSize = 28;
            
            const values = document.querySelectorAll('.info-value');
            values.forEach(val => {
                val.style.fontSize = currentFontSize + 'px';
            });
        }

function readAloud() {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
                
                // هنا بناخد النص ونحوله لحروف صغيرة عشان الروبوت يقرأه ككلمة مش كاختصار
                let textToRead = textContainer.innerText.toLowerCase(); 
                
                const utterance = new SpeechSynthesisUtterance(textToRead);
                
                // تحديد اللغة الإنجليزية عشان النطق الطبي يكون دقيق
                utterance.lang = 'en-US'; 
                utterance.rate = 0.9;
                
                window.speechSynthesis.speak(utterance);
            } else {
                alert("Sorry, your browser does not support text-to-speech.");
            }
        }
    </script>
</body>
</html>