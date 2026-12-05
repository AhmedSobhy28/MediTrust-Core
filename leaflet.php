<?php
// leaflet.php - public smart leaflet, resolved by QR hash, shown in one language at a time.
date_default_timezone_set('Africa/Cairo');
session_start();
require 'backend/db.php';
require 'backend/verdict.php';
require 'backend/links.php';

$hash = isset($_GET['hash']) ? trim((string) $_GET['hash']) : '';
$legacy_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// ---- language: chosen per visitor, remembered in the session ----
$lang = isset($_GET['lang']) ? strtolower(trim((string) $_GET['lang'])) : '';
if ($lang !== 'ar' && $lang !== 'en') {
    $lang = isset($_SESSION['leaflet_lang']) && $_SESSION['leaflet_lang'] === 'ar' ? 'ar' : 'en';
}
$_SESSION['leaflet_lang'] = $lang;
$is_ar = ($lang === 'ar');

$t = $is_ar ? [
    'scan' => 'مسح', 'my_scans' => 'سجلي', 'reminders' => 'التذكيرات', 'logout' => 'خروج',
    'signin' => 'تسجيل الدخول', 'dashboard' => 'لوحة التحكم', 'add_drug' => 'إضافة دواء',
    'patients' => 'المرضى', 'medicines' => 'الأدوية',
    'bigger' => 'تكبير الخط', 'smaller' => 'تصغير الخط', 'read' => 'اقرأ لي', 'stop_read' => 'إيقاف القراءة',
    'size_group' => 'حجم الخط', 'pr_tag' => 'نظام التغليف الذكي', 'pr_from' => 'طُبع من meditrust.great-site.net',
    'pr_foot' => 'MediTrust · نظام التغليف الذكي', 'pr_page' => 'صفحة', 'printed' => 'تاريخ الطباعة',
    'print' => 'طباعة', 'back' => 'رجوع إلى الماسح', 'generic' => 'الاسم العلمي',
    'dosage' => 'الشكل الدوائي والتركيز', 'storage' => 'ظروف التخزين', 'max_dose' => 'أقصى جرعة يومية',
    'leaflet' => 'النشرة الداخلية',
    'expired_strip' => 'الدواء منتهي الصلاحية - لا تستخدمه', 'expired_strip_date' => 'منتهي في',
    'invalid_title' => 'مسح غير صالح',
    'invalid_body' => 'هذا الرمز ليس رمز دواء صالحاً في MediTrust وغير مسجل لدينا، لذلك لا توجد نشرة لعرضها.',
    'invalid_hint' => 'إذا مسحت الرمز من علبة، تحقق منه مع الصيدلي.',
    'invalid_btn' => 'رجوع إلى الماسح',
    'missing_lang' => 'النشرة غير متاحة بالعربية حالياً.',
    'missing_other' => 'اقرأها بالإنجليزية',
    'missing_both' => 'النشرة غير متاحة حالياً — راجع العلبة',
    'footer' => 'صُنع بواسطة فريق MediTrust © 2026',
    'theme' => 'تبديل الوضع الليلي',
    'no_ar_voice' => 'لا يوجد صوت عربي مثبت على هذا الجهاز، لذلك لا يمكن قراءة النشرة العربية بصوت عربي.',
    'no_voice' => 'لا يوجد صوت مثبت على هذا الجهاز.',
    'safe_t' => 'منتج موثّق', 'safe_x' => 'هذا المنتج أصلي ومطابق للسجل المسجل لدينا.', 'safe_p' => 'دواء أصلي',
    'exp_t' => 'الدواء منتهي الصلاحية - لا تستخدمه',
    'exp_x' => 'هذا دواء مسجل لكنه تجاوز تاريخ صلاحيته. لا تستخدمه، واطلب من الطبيب أو الصيدلي علبة سارية.',
    'exp_p' => 'لا تستخدمه',
    'sus_t' => 'نشاط مسح مريب',
    'sus_x' => 'تم مسح هذا الكود من موقع مختلف خلال آخر 24 ساعة، وهذا قد يعني نسخة مقلدة. تحقق من العلبة قبل استخدام الدواء.',
    'sus_p' => 'تحقق قبل الاستخدام',
    'cf_t' => 'خطر تقليد - لا تستخدمه',
    'cf_x' => 'هذا الكود غير مسجل كما هو متوقع وقد يكون مقلداً. لا تستخدم هذا الدواء وأبلغ الطبيب أو الصيدلي.',
    'cf_p' => 'لا تستخدمه',
] : [
    'scan' => 'Scan', 'my_scans' => 'My scans', 'reminders' => 'Reminders', 'logout' => 'Log out',
    'signin' => 'Sign in', 'dashboard' => 'Dashboard', 'add_drug' => 'Add Drug',
    'patients' => 'Patients', 'medicines' => 'Medicines',
    'bigger' => 'Larger text', 'smaller' => 'Smaller text', 'read' => 'Read Aloud', 'stop_read' => 'Stop reading',
    'size_group' => 'Text size', 'pr_tag' => 'Smart Packaging System', 'pr_from' => 'Printed from meditrust.great-site.net',
    'pr_foot' => 'MediTrust · Smart Packaging System', 'pr_page' => 'Page', 'printed' => 'Printed',
    'print' => 'Print', 'back' => 'Back to Scanner', 'generic' => 'Generic Name',
    'dosage' => 'Dosage Form & Strength', 'storage' => 'Storage Conditions', 'max_dose' => 'Maximum Daily Dose',
    'leaflet' => 'Full Leaflet',
    'expired_strip' => 'EXPIRED MEDICINE - DO NOT USE', 'expired_strip_date' => 'expired',
    'invalid_title' => 'Not a valid scan',
    'invalid_body' => 'This code is not a valid MediTrust medicine code. It is not registered with us, so there is no leaflet to show.',
    'invalid_hint' => 'If you scanned it from a box, check the code with your pharmacist.',
    'invalid_btn' => 'Back to scanner',
    'missing_lang' => 'This leaflet is not available in Arabic yet.',
    'missing_other' => 'Read it in English',
    'missing_both' => 'Leaflet not available right now, please refer to the package.',
    'footer' => 'Made by MediTrust Team © 2026',
    'theme' => 'Toggle dark mode',
    'no_ar_voice' => 'No Arabic voice is installed on this device, so the Arabic leaflet cannot be read aloud.',
    'no_voice' => 'No speech voice is installed on this device.',
    'safe_t' => 'Product Verified', 'safe_x' => 'This product is authentic and matches the registered record.', 'safe_p' => 'Original Medicine',
    'exp_t' => 'Product Expired - Do Not Use',
    'exp_x' => 'This is a registered medicine, but it is past its expiry date. Do not use it. Ask your doctor or pharmacist for a valid box.',
    'exp_p' => 'Do Not Use',
    'sus_t' => 'Suspicious Scan Activity',
    'sus_x' => 'This code was scanned from a different location in the last 24 hours, which can mean a cloned code. Check the box carefully before you use this medicine.',
    'sus_p' => 'Check Before Use',
    'cf_t' => 'Counterfeit Risk - Do Not Use',
    'cf_x' => 'This code is not registered as expected and may be counterfeit. Do not use this medicine. Tell your doctor or pharmacist.',
    'cf_p' => 'Do Not Use',
];

// pull a YouTube id out of any usual link shape
function getYouTubeEmbedUrl($url) {
    $youtube_id = '';
    if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=|shorts/)|youtu\.be/)([^"&?/\s]{11})%i', $url, $match)) {
        $youtube_id = $match[1];
    }
    return !empty($youtube_id) ? 'https://www.youtube.com/embed/' . $youtube_id : '';
}

function mt_leaflet_html($text, $is_ar)
{
    $parts = [];
    foreach (preg_split('/\R/u', (string) $text) as $line) {
        $t = trim($line);
        if ($t === '') { $parts[] = ''; continue; }
        $head = false;
        if (mb_strlen($t, 'UTF-8') <= 42 && !preg_match('/[.!?،؛:]$/u', $t)) {
            if (!$is_ar) {
                $letters = preg_replace('/[^A-Za-z]/', '', $t);
                if ($letters !== '' && strtoupper($letters) === $letters) { $head = true; }
            } elseif (preg_match('/^(دواعي|الجرعة|تحذيرات|التخزين|الاستعمال|طريقة|الآثار|موانع|التحذيرات)/u', $t)) {
                $head = true;
            }
        }
        $parts[] = $head ? '<span class="pr-h">' . htmlspecialchars($t) . '</span>' : htmlspecialchars($t);
    }
    return implode('<br>', $parts);
}

function mt_icon($name, $size = 20) {
    $p = [
        'minus'     => '<line x1="5" y1="12" x2="19" y2="12"/>',
        'plus'      => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'speaker'   => '<path d="M11 5 6 9H3v6h3l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 6a9 9 0 0 1 0 12"/>',
        'printer'   => '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 17h12v4H6z"/>',
        'flask'     => '<path d="M9 3h6"/><path d="M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4A2 2 0 0 0 19 18l-5-9V3"/>',
        'pill'      => '<rect x="2.5" y="8.5" width="19" height="7" rx="3.5" transform="rotate(-45 12 12)"/><line x1="9" y1="9" x2="15" y2="15"/>',
        'thermo'    => '<path d="M14 14.8V4a2 2 0 1 0-4 0v10.8a4 4 0 1 0 4 0z"/>',
        'alert'     => '<path d="M12 3.5 2.5 20h19L12 3.5z"/><line x1="12" y1="9.5" x2="12" y2="14"/><line x1="12" y1="16.8" x2="12" y2="16.9"/>',
        'file'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="13" y2="17"/>',
        'shield-ok' => '<path d="M12 3l7 3v6c0 4.4-3 8-7 9-4-1-7-4.6-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
        'shield-x'  => '<path d="M12 3l7 3v6c0 4.4-3 8-7 9-4-1-7-4.6-7-9V6l7-3z"/><line x1="9.5" y1="9.5" x2="14.5" y2="14.5"/><line x1="14.5" y1="9.5" x2="9.5" y2="14.5"/>',
        'qr'        => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3"/><path d="M14 20h3"/><path d="M20 20h1"/>',
        'lang'      => '<circle cx="12" cy="12" r="9"/><path d="M3.5 9h17"/><path d="M3.5 15h17"/><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18z"/>',
        'back'      => '<path d="M10 5 3 12l7 7"/><path d="M3 12h13a5 5 0 0 1 0 10"/>',
        'robot'     => '<rect x="4" y="7" width="16" height="12" rx="3"/><line x1="12" y1="3" x2="12" y2="7"/><line x1="9" y1="12" x2="9" y2="12.1"/><line x1="15" y1="12" x2="15" y2="12.1"/>',
    ];
    if (!isset($p[$name])) { return ''; }
    return '<svg class="mt-i" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[$name] . '</svg>';
}

$qr = null;
$medicine = null;
try {
    if ($hash !== '') {
        $st = $pdo->prepare("SELECT * FROM qr_codes WHERE qr_hash = :h LIMIT 1");
        $st->execute(['h' => $hash]);
        $qr = $st->fetch();
    } elseif ($legacy_id > 0) {
        $st = $pdo->prepare("SELECT * FROM qr_codes WHERE medicine_id = :m ORDER BY (expiry_date IS NULL), expiry_date DESC LIMIT 1");
        $st->execute(['m' => $legacy_id]);
        $qr = $st->fetch();
    }
    if ($qr) {
        $st = $pdo->prepare("SELECT * FROM medicines WHERE id = :m LIMIT 1");
        $st->execute(['m' => $qr['medicine_id']]);
        $medicine = $st->fetch();
    }
} catch (Throwable $e) {
    error_log('MediTrust leaflet lookup failed: ' . $e->getMessage());
}

$found = ($qr && $medicine);
$verdict = $found ? meditrust_verdict($pdo, $medicine) : null;

$storage_data = '';
if ($found) {
    if (!empty($medicine['storage_conditions'])) {
        $storage_data = $medicine['storage_conditions'];
    } elseif (!empty($medicine['storage_temp'])) {
        $storage_data = $medicine['storage_temp'];
    } else {
        $storage_data = $is_ar ? 'راجع العلبة الأصلية.' : 'Please refer to the original packaging.';
    }
}

// leaflet text for the selected language only - never the other language, never translated
$text_ar = isset($medicine['leaflet_text_ar']) ? trim((string) $medicine['leaflet_text_ar']) : '';
$text_en = isset($medicine['leaflet_text_en']) ? trim((string) $medicine['leaflet_text_en']) : '';
$legacy_text = isset($medicine['leaflet_text']) ? trim((string) $medicine['leaflet_text']) : '';
if ($text_en === '' && $legacy_text !== '') { $text_en = $legacy_text; }
$selected_text = $is_ar ? $text_ar : $text_en;
$other_lang = $is_ar ? 'en' : 'ar';
$other_has_text = $is_ar ? ($text_en !== '') : ($text_ar !== '');

$is_logged_in = isset($_SESSION['user_id']);
$role = isset($_SESSION['role']) ? trim((string) $_SESSION['role']) : '';
$is_vip = ($role === 'vip') || !empty($_SESSION['is_admin']);

$lang_qs = $found ? 'hash=' . urlencode((string) $qr['qr_hash']) : '';
?>
<!DOCTYPE html>
<html lang="<?= $is_ar ? 'ar' : 'en' ?>" dir="<?= $is_ar ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $found ? htmlspecialchars($medicine['product_name']) . ($is_ar ? ' - النشرة الذكية' : ' - Smart Leaflet') : htmlspecialchars($t['invalid_title']) . ' - MediTrust' ?></title>

    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Noto+Naskh+Arabic:wght@400;600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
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
            --verdict: #16a34a;
            --ink: #0f172a;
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
            --verdict: #22c55e;
            --ink: #f8fafc;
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

        .leaflet-card { background: var(--card-bg); border-radius: 20px; padding: 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.04); transition: 0.3s; border-top: 5px solid var(--verdict); box-sizing: border-box; }
        
        /* ===== toolbar: one segmented size control, two ghost buttons, all neutral ===== */
        .lt-toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 26px; }
        .lt-seg { display: inline-flex; align-items: stretch; height: 42px; border: 1px solid var(--border-color);
                  border-radius: 11px; background: var(--card-bg); overflow: hidden; flex: 0 0 auto; }
        .lt-seg-btn { width: 42px; height: 40px; border: 0; background: transparent; color: var(--text-gray); cursor: pointer;
                      display: inline-flex; align-items: center; justify-content: center; transition: color .18s, background .18s; }
        .lt-seg-btn:hover { color: var(--text-dark); background: rgba(100,116,139,0.10); }
        .lt-seg-val { display: inline-flex; align-items: center; justify-content: center; min-width: 44px; padding: 0 6px;
                      border-left: 1px solid var(--border-color); border-right: 1px solid var(--border-color);
                      color: var(--text-dark); font-weight: 700; font-size: 15px; line-height: 1; user-select: none; }
        .lt-btn { height: 42px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 0 16px;
                  border: 1px solid var(--border-color); border-radius: 11px; background: var(--card-bg); color: var(--text-gray);
                  font-family: inherit; font-size: 13.5px; font-weight: 600; cursor: pointer;
                  transition: color .18s, border-color .18s, background .18s; }
        .lt-btn:hover { color: var(--text-dark); border-color: var(--text-gray); }
        .lt-btn .lt-i { display: inline-flex; }
        .lt-btn.lt-icon-only { width: 42px; padding: 0; }
        .lt-btn.is-speaking { background: var(--ink); border-color: var(--ink); color: var(--card-bg); }
        .lt-btn.is-speaking:hover { color: var(--card-bg); border-color: var(--ink); }
        .mt-i { display: block; flex: 0 0 auto; }
        @media (max-width: 430px) {
            .lt-toolbar { gap: 6px; flex-wrap: nowrap; }
            .lt-seg { flex: 0 0 auto; }
            .lt-seg-btn { width: 40px; height: 40px; }
            .lt-seg-val { flex: 0 0 32px; min-width: 32px; padding: 0 2px; font-size: 14px; }
            .lt-btn { flex: 1 1 auto; padding: 0 10px; font-size: 13px; gap: 6px; min-width: 0; }
            .lt-btn .lt-label { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .lt-btn.lt-icon-only { flex: 0 0 40px; width: 40px; padding: 0; }
        }

        .medicine-header { text-align: center; margin-bottom: 35px; border-bottom: 2px solid var(--border-color); padding-bottom: 25px; }
        .medicine-header h2 { color: var(--text-dark); font-weight: 800; font-size: 32px; margin: 0 0 12px 0; }
        .medicine-header .mh-rule { height: 3px; width: 64px; margin: 0 auto; border-radius: 999px;
                                    background: linear-gradient(90deg, var(--verdict) 0%, var(--verdict) 55%, rgba(0,0,0,0) 100%); }
        
        /* تنسيقات صندوق الصورة/الفيديو */
        .media-container { width: 100%; border-radius: 15px; overflow: hidden; margin-bottom: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); border: 2px solid var(--border-color); background: #000; }
        .media-container iframe { display: block; width: 100%; height: 350px; border: none; }
        .media-container img { display: block; width: 100%; height: auto; object-fit: contain; }

        .info-group { margin-bottom: 25px; }
        .info-label { display: flex; align-items: center; gap: 8px; color: var(--text-gray); font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
        .info-label .mt-i { color: var(--text-gray); }
        .info-label i { color: var(--text-gray); font-size: 14px; }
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
        .btn-back-scanner .mt-i { display: inline-block; vertical-align: -3px; margin-right: 8px; }

        .footer { text-align: center; padding: 25px; margin-top: auto; font-size: 13px; font-weight: 600; color: var(--text-gray); border-top: 1px solid var(--border-color); }
        .footer .f-pharma { color: var(--logo-text-pharma); transition: color 0.3s; }
        .footer .f-secure { color: var(--secure-green); transition: color 0.3s; }

        @media (max-width: 768px) { .leaflet-card { padding: 30px 20px; } .medicine-header h2 { font-size: 26px; } .media-container iframe { height: 250px; } }
        @media (max-width: 600px) { .header { flex-direction: column; gap: 15px;} .header-right { justify-content: center; width: 100%; } .controls-wrapper { flex-direction: column; } }
            /* pnav */
        .pnav { display:inline-flex; align-items:center; gap:6px; text-decoration:none; padding:6px 14px; border-radius:8px;
                font-size:14px; font-weight:600; border:1px solid var(--border-color); color:var(--text-dark); transition:.25s; }
        .pnav:hover { border-color:var(--text-gray); background:rgba(100,116,139,0.10); }
        .pnav-warn { border-color:var(--border-color); color:var(--text-dark); }
        .pnav-warn:hover { border-color:#f59e0b; color:#b45309; background:rgba(245,158,11,0.10); }
        .pnav-out { border-color:var(--border-color); color:var(--text-dark); }
        .pnav-out:hover { border-color:#ef4444; color:#b91c1c; background:rgba(239,68,68,0.08); }
    
        @media (max-width: 640px) {
            .header { flex-wrap: wrap !important; row-gap: 10px; }
            .header-right { width: 100%; justify-content: flex-end; flex-wrap: wrap; gap: 8px !important; }
            .pnav { padding: 5px 10px !important; font-size: 12.5px !important; }
            .pnav i { font-size: 12px !important; }
        }
    

        /* ===== verdict / expired banners ===== */
        .alert-strip { width: 100%; box-sizing: border-box; padding: 16px 20px; display: flex; align-items: center; gap: 14px;
                       font-family: 'Poppins', sans-serif; font-weight: 700; font-size: 15px; line-height: 1.45; }
        .alert-strip i { font-size: 22px; flex: 0 0 auto; }
        .alert-strip .as-ar { display: block; width: 100%; text-align: right; font-family: 'Noto Naskh Arabic', 'Segoe UI', Tahoma, sans-serif;
                              direction: rtl; font-weight: 600; font-size: 14.5px; opacity: 0.95; margin-top: 3px; }
        .alert-strip.expired { background: #b91c1c; color: #fff; }
        .alert-strip.expired .as-main { font-size: 16.5px; letter-spacing: 0.2px; }
        .alert-strip.suspicious { background: #b45309; color: #fff; }
        .alert-strip.counterfeit { background: #7f1d1d; color: #fff; }

        .verdict-banner { position: relative; display: flex; align-items: flex-start; gap: 14px; padding: 18px 20px; border-radius: 14px;
                          margin-bottom: 26px; border: 1px solid transparent; font-family: 'Poppins', sans-serif; }
        .verdict-banner .vb-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                          font-size: 18px; flex: 0 0 auto; color: #fff; }
        .verdict-banner h3 { margin: 0 0 4px; font-size: 17px; font-weight: 700; }
        .verdict-banner p { margin: 0; font-size: 13.5px; line-height: 1.55; }
        .verdict-banner .vb-pill { display: inline-flex; align-items: center; gap: 6px; margin-top: 9px; padding: 5px 12px; border-radius: 999px;
                          font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
        .vb-safe { background: rgba(22,163,74,0.10); border-color: rgba(22,163,74,0.35); color: #14532d; }
        .vb-safe .vb-icon { background: #16a34a; }
        .vb-safe .vb-pill { background: rgba(22,163,74,0.16); color: #14532d; }
        .vb-expired { background: rgba(220,38,38,0.09); border-color: rgba(220,38,38,0.35); color: #7f1d1d; }
        .vb-expired .vb-icon { background: #dc2626; }
        .vb-expired .vb-pill { background: rgba(220,38,38,0.16); color: #7f1d1d; }
        .vb-suspicious { background: rgba(245,158,11,0.12); border-color: rgba(245,158,11,0.4); color: #78350f; }
        .vb-suspicious .vb-icon { background: #f59e0b; }
        .vb-suspicious .vb-pill { background: rgba(245,158,11,0.2); color: #78350f; }
        .vb-counterfeit { background: rgba(127,29,29,0.10); border-color: rgba(127,29,29,0.4); color: #7f1d1d; }
        .vb-counterfeit .vb-icon { background: #7f1d1d; }
        .vb-counterfeit .vb-pill { background: rgba(127,29,29,0.16); color: #7f1d1d; }
        body.dark-mode .vb-safe { background: rgba(22,163,74,0.16); color: #bbf7d0; }
        body.dark-mode .vb-safe .vb-pill { color: #bbf7d0; }
        body.dark-mode .vb-expired { background: rgba(220,38,38,0.18); color: #fecaca; }
        body.dark-mode .vb-expired .vb-pill { color: #fecaca; }
        body.dark-mode .vb-suspicious { background: rgba(245,158,11,0.18); color: #fde68a; }
        body.dark-mode .vb-suspicious .vb-pill { color: #fde68a; }
        body.dark-mode .vb-counterfeit { background: rgba(127,29,29,0.28); color: #fecaca; }
        body.dark-mode .vb-counterfeit .vb-pill { color: #fecaca; }

        /* ===== leaflet body blocks ===== */
        .leaf-block { font-size: 16px; line-height: 1.7; color: var(--text-dark); }
        .leaf-block + .leaf-block { margin-top: 18px; padding-top: 18px; border-top: 1px dashed var(--border-color); }
        .leaf-ar { direction: rtl; text-align: right; font-family: 'Noto Naskh Arabic', 'Segoe UI', Tahoma, sans-serif;
                   font-size: 17.5px; line-height: 2.05; }
        .leaf-en { direction: ltr; text-align: left; }
        .leaf-empty { display: flex; flex-direction: column; gap: 6px; padding: 18px 20px; border-radius: 12px;
                      background: rgba(100,116,139,0.10); border: 1px dashed var(--border-color); }
        .leaf-empty .le-ar { direction: rtl; text-align: right; font-family: 'Noto Naskh Arabic', 'Segoe UI', Tahoma, sans-serif;
                             font-weight: 600; font-size: 16.5px; }
        .leaf-empty .le-en { font-size: 14px; color: var(--text-gray); }


        /* ===== invalid scan page ===== */
        .invalid-card { max-width: 560px; margin: 40px auto; background: var(--card-bg); border-radius: 20px; padding: 40px 30px;
                        text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.06); border-top: 5px solid var(--danger-text); }
        .invalid-card .ic-icon { width: 64px; height: 64px; border-radius: 50%; margin: 0 auto 18px; display: flex; align-items: center;
                        justify-content: center; background: var(--danger-bg); color: var(--danger-text); font-size: 26px; }
        .invalid-card h2 { margin: 0 0 8px; font-size: 24px; color: var(--text-dark); }
        .invalid-card p { margin: 0 0 6px; color: var(--text-gray); font-size: 14.5px; line-height: 1.6; }
        .invalid-card .ic-ar { direction: rtl; font-family: 'Noto Naskh Arabic', 'Segoe UI', Tahoma, sans-serif; font-size: 15.5px; }
        .invalid-card .ic-btn { display: inline-flex; align-items: center; gap: 9px; margin-top: 22px; padding: 14px 26px; border-radius: 11px;
                        background: var(--ink); color: var(--card-bg); text-decoration: none; font-weight: 700; font-size: 15px; }
        body.dark-mode .invalid-card { background: #1e293b; }

        /* ===== print: paper, not screen ===== */
        @page {
            size: A4;
            margin: 0;
        }
        .pr-head, .pr-med, .pr-band, .pr-rule { display: none; }

        @media print {
            html, body { background: #fff !important; color: #000 !important;
                         -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .pr-band, .verdict-banner, .verdict-banner .vb-pill, .max-dose-box, .pr-rule, .pr-logo, .pr-h,
            .info-label .mt-i, .pr-name .pn-a, .pr-name .pn-b {
                -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important;
            }

            /* full-width brand band at the top of page 1 */
            .pr-band { display: none !important; }
            html[dir="rtl"] .pr-band { background-image: linear-gradient(270deg, #0e7490 0%, #22d3ee 50%, #16a34a 100%) !important; }

            /* thin gradient hairline above the footer, on every page */
            .pr-rule { display: none !important; }
            html[dir="rtl"] .pr-rule { background-image: linear-gradient(270deg, #0e7490 0%, #22d3ee 50%, #16a34a 100%) !important; }
            html { min-height: 0 !important; height: auto !important; }
            body { display: block !important; font-size: 11pt !important; line-height: 1.45 !important;
                   padding: 12mm !important; min-height: 0 !important; height: auto !important; }
            *, *::before, *::after { box-shadow: none !important; text-shadow: none !important; }
            .header, .footer, .lt-toolbar, .voice-notice, .btn-back-scanner, .media-container, .lang-btn { display: none !important; }
            .main-container { padding: 0 !important; max-width: 100% !important; display: block !important; }
            .leaflet-card, .invalid-card { background: #fff !important; border: 0 !important; border-radius: 0 !important;
                                           padding: 0 !important; margin: 0 !important; max-width: 100% !important; }

            /* every decorative background is stripped; the verdict colour survives as a rule and a badge */
            .verdict-banner, .verdict-banner .vb-pill, .full-leaflet-content, .leaf-empty, .max-dose-box,
            .info-group, .alert-strip, .mt-note, .medicine-header, .leaflet-card { background: transparent !important; background-image: none !important; }

            /* print-only header */
            .pr-head { display: flex !important; justify-content: space-between; align-items: flex-start; gap: 6mm;
                       border-bottom: 1.5px solid #000; padding-bottom: 1.5mm; margin-bottom: 3mm; }
            .pr-brand { display: flex; align-items: center; gap: 3mm; }
            .pr-logo { height: 11mm; width: auto; }
            .pr-name { font-size: 15pt; font-weight: 700; color: #000; line-height: 1.1; }
            .pr-name .pn-a { color: #0b1220 !important; }
            .pr-name .pn-b { color: #16a34a !important; }
            .pr-tag { font-size: 7.5pt; letter-spacing: 0.08em; text-transform: uppercase; color: #444; margin-top: 1mm; }
            .pr-meta { text-align: right; font-size: 8pt; color: #333; line-height: 1.5; }

            /* print-only name + QR row */
            .pr-med { display: flex !important; flex-wrap: wrap; justify-content: center !important; align-items: center !important;
                      gap: 3mm 5mm; margin: 0 0 3mm; padding: 0; border: 0; break-inside: avoid; text-align: center; }
            .pr-med-text { flex: 0 1 auto; max-width: 120mm; }
            .pr-med-text h2 { font-size: 17pt !important; line-height: 1.25 !important; margin: 0 !important; color: #000 !important;
                              font-weight: 700 !important; text-align: center !important; }
            html[dir="rtl"] .pr-med-text h2 { text-align: right !important; }
            .pr-qr { flex: 0 0 auto; text-align: center; }
            .pr-qr canvas, .pr-qr img { width: 21mm !important; height: 21mm !important; display: block !important; margin: 0 auto;
                                        padding: 1.5mm !important; background: #fff !important; box-sizing: content-box !important; }
            .pr-qr canvas { display: none !important; }
            .pr-qr-code { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 5.6pt; color: #000; margin-top: 1.2mm;
                          white-space: nowrap; max-width: 34mm; direction: ltr; unicode-bidi: isolate; text-align: center; }
            .medicine-header { display: none !important; }

            /* verdict box: clean border, verdict colour on the left edge only */
            .verdict-banner { display: block !important; max-width: 138mm; margin: 0 auto 3.5mm !important;
                              text-align: center !important; border: 1px solid rgba(var(--verdict-rgb), 0.55) !important;
                              border-radius: 14px !important; padding: 4mm 6mm !important; break-inside: avoid;
                              background-color: rgba(var(--verdict-rgb), 0.08) !important;
                              background-image: none !important; }
            .verdict-banner .vb-icon { display: none !important; }
            .verdict-banner h3 { font-size: 13pt !important; margin: 0 0 1.5mm !important; color: #000 !important; }
            .verdict-banner p { font-size: 9.5pt !important; color: #000 !important; margin: 0 !important; line-height: 1.4 !important; }
            .verdict-banner .vb-pill { display: inline-block !important; margin-top: 2.5mm !important; padding: 1mm 3mm !important;
                                       border: 1px solid var(--verdict) !important; border-radius: 2px !important;
                                       background-color: rgba(var(--verdict-rgb), 0.16) !important; background-image: none !important;
                                       color: var(--verdict-ink) !important; font-size: 7.5pt !important; letter-spacing: 0.06em !important; }
            html[dir="rtl"] .verdict-banner { border-left: 1px solid #999 !important; border-right: 4px solid var(--verdict) !important; }

            .alert-strip { border: 1px solid #000 !important; border-left: 4px solid var(--verdict) !important; color: #000 !important;
                           padding: 3mm 4mm !important; font-size: 10pt !important; break-inside: avoid; }
            .alert-strip i { color: #000 !important; }
            .alert-strip.expired, .alert-strip.suspicious, .alert-strip.counterfeit { background: #fff !important; color: #000 !important; }

            /* body copy */
            .info-group { margin: 0 0 3.2mm !important; break-inside: avoid; }
            .info-group.info-leaflet { break-inside: auto !important; margin-bottom: 0 !important; }
            .info-label { display: block !important; font-size: 7.5pt !important; letter-spacing: 0.08em !important; color: #000 !important;
                          margin-bottom: 1mm !important; }
            .info-label .mt-i { display: inline-block !important; width: 3.6mm !important; height: 3.6mm !important;
                                vertical-align: -0.6mm !important; margin: 0 2.6mm 0 0 !important; }
            html[dir="rtl"] .info-label .mt-i { margin: 0 0 0 2.6mm !important; }
            .info-label .mt-i { color: #0e7490 !important; opacity: 0.9; width: 10px !important; height: 10px !important; }
            .info-value { font-size: 10.5pt !important; color: #000 !important; line-height: 1.45 !important;
                          padding-left: 6.2mm !important; }
            html[dir="rtl"] .info-value { padding-left: 0 !important; padding-right: 6.2mm !important; }
            .info-group > *:not(.info-label) { padding-left: 6.2mm !important; }
            html[dir="rtl"] .info-group > *:not(.info-label) { padding-left: 0 !important; padding-right: 6.2mm !important; }
            .max-dose-box { background-color: var(--danger-bg) !important; background-image: none !important;
                            border: 1px solid var(--danger-border) !important; border-radius: 14px !important;
                            padding: 3mm 4mm 3mm 0 !important; margin: 0 0 3.5mm !important; break-inside: avoid; }
            .max-dose-box .info-label, .max-dose-box .info-label .mt-i { color: var(--danger-text) !important; }
            .max-dose-box .info-value { color: #000 !important; }
            html[dir="rtl"] .max-dose-box { padding: 3mm 0 3mm 4mm !important; }

            .full-leaflet-content { border: 0 !important; padding: 0 !important; margin: 0 !important; break-inside: auto; }
            .leaf-block { font-size: 10.5pt !important; line-height: 1.3 !important; color: #000 !important;
                          break-inside: auto; orphans: 2; widows: 2; }
            .leaf-block .pr-h { display: block; margin: 1.2mm 0 0.4mm; padding-left: 3mm; border-left: 3px solid #0e7490;
                                font-weight: 700; color: #000 !important; break-after: avoid; }
            .leaf-block .pr-h + br { display: none; }
            html[dir="rtl"] .leaf-block .pr-h { padding-left: 0; padding-right: 3mm;
                                border-left: 0; border-right: 3px solid #0e7490; }
            .leaf-block + .leaf-block { border-top: 1px dashed #bbb !important; padding-top: 2mm !important; margin-top: 2mm !important; }
            html[dir="rtl"] .leaf-block { line-height: 1.26 !important; }
            html[dir="rtl"] .leaf-block + .leaf-block { padding-top: 1.5mm !important; margin-top: 1.5mm !important; }
            .leaf-empty { border: 1px dashed #666 !important; padding: 3mm !important; }
            .leaf-empty .le-msg, .leaf-empty .le-en, .leaf-empty .le-ar { color: #000 !important; }
            .leaf-empty .le-switch { display: none !important; }
            .mt-note { display: block !important; border: 0 !important; padding: 0 0 2mm !important; color: #000 !important;
                       font-size: 8pt !important; background: transparent !important; }
            .mt-note .mt-i { display: none !important; }

            /* print footer inside the page margin, with the gradient hairline as its top edge */
            .pr-foot { display: flex !important; justify-content: space-between; align-items: baseline;
                       position: fixed; left: 12mm; right: 12mm; bottom: 12mm; padding-top: 2.5mm;
                       border-top: 2px solid #0e7490;
                       border-image: linear-gradient(90deg, #0e7490 0%, #22d3ee 50%, #16a34a 100%) 1;
                       font-family: 'Poppins', sans-serif; font-size: 8.5pt; color: #172554;
                       background: transparent !important; }
            html[dir="rtl"] .pr-foot { border-image: linear-gradient(270deg, #0e7490 0%, #22d3ee 50%, #16a34a 100%) 1; }

            /* dark mode: the page follows the site's night theme */
            html.dark-mode, html:has(body.dark-mode), body.dark-mode { background: #0f172a !important; color: #e2e8f0 !important;
                                                -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body.dark-mode .leaflet-card, body.dark-mode .main-container, body.dark-mode .full-leaflet-content { background: transparent !important; }
            body.dark-mode .pr-name .pn-a { color: #f8fafc !important; }
            body.dark-mode .pr-name .pn-b { color: #22c55e !important; }
            body.dark-mode .pr-head { border-bottom-color: #334155 !important; }
            body.dark-mode .pr-meta, body.dark-mode .pr-tag { color: #cbd5e1 !important; }
            body.dark-mode .pr-med { border-color: #334155 !important; }
            body.dark-mode .pr-med-text h2 { color: #f8fafc !important; }
            body.dark-mode .pr-qr-code { color: #e2e8f0 !important; }
            body.dark-mode .verdict-banner { background-color: rgba(var(--verdict-rgb), 0.20) !important; border-color: var(--verdict) !important; }
            body.dark-mode .verdict-banner h3, body.dark-mode .verdict-banner p { color: #f1f5f9 !important; }
            body.dark-mode .verdict-banner .vb-pill { background-color: rgba(var(--verdict-rgb), 0.28) !important;
                                                      border-color: var(--verdict) !important; color: #f1f5f9 !important; }
            body.dark-mode .info-label { color: #cbd5e1 !important; }
            body.dark-mode .info-label .mt-i { color: #22d3ee !important; }
            body.dark-mode .info-value, body.dark-mode .leaf-block { color: #e2e8f0 !important; }
            body.dark-mode .leaf-block .pr-h { color: #f8fafc !important; border-color: #22d3ee !important; }
            body.dark-mode .leaf-block + .leaf-block { border-top-color: #334155 !important; }
            body.dark-mode .max-dose-box .info-value { color: #f8fafc !important; }
            body.dark-mode .pr-foot { color: #cbd5e1 !important; }
            body.dark-mode .mt-note { color: #cbd5e1 !important; }
        }

    

        /* ===== language mode ===== */
        html[dir="rtl"] body { font-family: 'Cairo', 'Noto Naskh Arabic', 'Segoe UI', Tahoma, sans-serif; }
        html[dir="rtl"] .leaf-block, html[dir="rtl"] .info-value, html[dir="rtl"] .info-label,
        html[dir="rtl"] .verdict-banner h3, html[dir="rtl"] .verdict-banner p,
        html[dir="rtl"] .alert-strip, html[dir="rtl"] .invalid-card { text-align: right; }
        html[dir="rtl"] .info-label { letter-spacing: 0; }
        /* values stay exactly as stored: each line takes its own base direction, so an English
           value with a leading number keeps the number in front inside an Arabic page */
        html[dir="rtl"] .info-value, html[dir="rtl"] .leaf-block, html[dir="rtl"] .medicine-header h2,
        html[dir="rtl"] .verdict-banner h3, html[dir="rtl"] .verdict-banner p, html[dir="rtl"] .vb-pill,
        html[dir="rtl"] .leaf-empty .le-msg { unicode-bidi: plaintext; }
        html[dir="rtl"] .max-dose-box { border-left: none; border-right: 5px solid var(--danger-text); }
        html[dir="rtl"] .leaf-block { font-size: 17.5px; line-height: 2; }
        html[dir="rtl"] .medicine-header h2 { letter-spacing: 0; }
        html[dir="rtl"] .btn-back-scanner i { margin-right: 0; margin-left: 8px; }

        .lang-btn { display: inline-flex; align-items: center; justify-content: center; gap: 3px; text-decoration: none;
                    flex: 0 0 auto; }
        .lang-btn i { font-size: 10.5px; }
        .lang-btn .lang-code { font-size: 11px; font-weight: 800; line-height: 1; letter-spacing: 0.02em; }
        html[dir="rtl"] .lang-btn .lang-code { font-family: 'Cairo', sans-serif; font-size: 12.5px; }

        .leaf-empty { display: flex; flex-direction: column; gap: 8px; padding: 20px; border-radius: 12px;
                      background: rgba(100,116,139,0.10); border: 1px dashed var(--border-color); }
        .mt-note { display: inline-flex; align-items: center; gap: 7px; margin-bottom: 12px; padding: 7px 13px; border-radius: 999px;
                   background: rgba(245,158,11,0.12); border: 1px solid rgba(245,158,11,0.4); color: #78350f;
                   font-size: 12px; font-weight: 700; font-family: 'Cairo', 'Noto Naskh Arabic', sans-serif; }
        body.dark-mode .mt-note { color: #fde68a; }
        .leaf-empty .le-msg { font-weight: 600; font-size: 15.5px; }
        .leaf-empty .le-switch { display: inline-flex; align-items: center; gap: 7px; margin-top: 4px; align-self: flex-start;
                      padding: 9px 16px; border-radius: 999px; border: 1px solid rgba(14,116,144,0.35); color: #0e7490;
                      text-decoration: none; font-size: 13px; font-weight: 700; }
        .leaf-empty .le-switch:hover { background: rgba(100,116,139,0.14); border-color: var(--text-gray); }
        body.dark-mode .leaf-empty .le-switch { color: #67e8f9; border-color: rgba(34,211,238,0.35); }
        .voice-notice { margin: -14px 0 24px; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; line-height: 1.5;
                        background: rgba(245,158,11,0.12); border: 1px solid rgba(245,158,11,0.4); color: #78350f; }
        body.dark-mode .voice-notice { color: #fde68a; }
        @media print { .voice-notice, .lang-btn { display: none !important; } }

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
            <a href="index.php" class="pnav"><i class="fa-solid fa-qrcode"></i> <?= $t['scan'] ?></a>
            <?php if ($is_vip): ?>
                <a href="admin_dashboard.php" class="pnav"><i class="fa-solid fa-table-columns"></i> <?= $t['dashboard'] ?></a>
                <a href="add_med.php" class="pnav"><i class="fa-solid fa-capsules"></i> <?= $t['add_drug'] ?></a>
                <a href="patients.php" class="pnav"><i class="fa-solid fa-user-injured"></i> <?= $t['patients'] ?></a>
                <a href="medicines.php" class="pnav"><i class="fa-solid fa-pills"></i> <?= $t['medicines'] ?></a>
                <a href="logout.php" class="pnav pnav-out"><i class="fa-solid fa-right-from-bracket"></i> <?= $t['logout'] ?></a>
            <?php elseif ($is_logged_in): ?>
                <a href="my_scans.php" class="pnav"><i class="fa-solid fa-clock-rotate-left"></i> <?= $t['my_scans'] ?></a>
                <a href="reminders.php" class="pnav pnav-warn"><i class="fa-solid fa-bell"></i> <?= $t['reminders'] ?></a>
                <a href="logout.php" class="pnav pnav-out"><i class="fa-solid fa-right-from-bracket"></i> <?= $t['logout'] ?></a>
            <?php else: ?>
                <a href="login.php" class="pnav"><i class="fa-solid fa-right-to-bracket"></i> <?= $t['signin'] ?></a>
            <?php endif; ?>
            <a class="btn-icon lang-btn" href="?<?= $lang_qs ?><?= $lang_qs ? '&' : '' ?>lang=<?= $is_ar ? 'en' : 'ar' ?>"
               aria-label="<?= $is_ar ? 'Switch to English' : 'Switch to Arabic' ?>"
               title="<?= $is_ar ? 'Switch to English / التبديل إلى الإنجليزية' : 'Switch to Arabic / التبديل إلى العربية' ?>">
                <i class="fa-solid fa-globe"></i><span class="lang-code"><?= $is_ar ? 'ع' : 'EN' ?></span>
            </a>
            <button class="btn-icon" id="themeToggle" onclick="toggleTheme()" aria-label="<?= $t['theme'] ?>">
                <i class="fa-solid fa-moon" id="themeIcon"></i>
            </button>
        </div>
    </header>

<?php if (!$found): ?>
    <main class="main-container">
        <div class="invalid-card">
            <div class="ic-icon"><?= mt_icon('alert', 30) ?></div>
            <h2><?= $t['invalid_title'] ?></h2>
            <p><?= $t['invalid_body'] ?></p>
            <p><?= $t['invalid_hint'] ?></p>
            <a href="index.php" class="ic-btn"><?= mt_icon('qr', 18) ?> <?= $t['invalid_btn'] ?></a>
        </div>
    </main>
<?php else: ?>
    <?php
        $state = $verdict['state_class'];
        $banner_cls = ($state === 'state-safe') ? 'vb-safe' : (($state === 'state-expired') ? 'vb-expired' : (($state === 'state-suspicious') ? 'vb-suspicious' : 'vb-counterfeit'));
        $strip_cls = ($state === 'state-expired') ? 'expired' : (($state === 'state-suspicious') ? 'suspicious' : 'counterfeit');
        $vkey = ($state === 'state-safe') ? 'safe' : (($state === 'state-expired') ? 'exp' : (($state === 'state-suspicious') ? 'sus' : 'cf'));
        $v_title = $t[$vkey . '_t'];
        $v_text = $t[$vkey . '_x'];
        if ($state === 'state-expired' && !empty($verdict['earliest_expiry'])) {
            $v_text .= ' (' . $verdict['earliest_expiry'] . ')';
        }
        $v_pill = $t[$vkey . '_p'];
        $expired = ($state === 'state-expired');
        $verdict_hex = ($state === 'state-safe') ? '#16a34a' : (($state === 'state-expired') ? '#dc2626' : (($state === 'state-suspicious') ? '#f59e0b' : '#7f1d1d'));
        $verdict_rgb = ($state === 'state-safe') ? '22,163,74' : (($state === 'state-expired') ? '220,38,38' : (($state === 'state-suspicious') ? '245,158,11' : '127,29,29'));
        $verdict_ink = ($state === 'state-safe') ? '#14532d' : (($state === 'state-expired') ? '#7f1d1d' : (($state === 'state-suspicious') ? '#78350f' : '#7f1d1d'));
        $v_icon = ($state === 'state-safe') ? 'shield-ok' : (($state === 'state-counterfeit') ? 'shield-x' : 'alert');
    ?>

    <?php if ($expired || $state === 'state-suspicious' || $state === 'state-counterfeit'): ?>
        <div class="alert-strip <?= $strip_cls ?>" role="alert">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <div>
                <span class="as-main"><?= $t['expired_strip'] ?><?= ($expired && $verdict['earliest_expiry']) ? ' (' . $t['expired_strip_date'] . ' ' . htmlspecialchars($verdict['earliest_expiry']) . ')' : '' ?></span>
            </div>
        </div>
    <?php endif; ?>

    <main class="main-container">
        <div class="leaflet-card" id="leafletContent" style="--verdict: <?= $verdict_hex ?>; --verdict-rgb: <?= $verdict_rgb ?>; --verdict-ink: <?= $verdict_ink ?>;">

            <div class="pr-band"></div>

            <div class="pr-head">
                <div class="pr-brand">
                    <img src="logo.png" alt="" class="pr-logo">
                    <div>
                        <div class="pr-name"><span class="pn-a">Medi</span><span class="pn-b">Trust</span></div>
                        <div class="pr-tag"><?= $t['pr_tag'] ?></div>
                    </div>
                </div>
                <div class="pr-meta">
                    <div><?= $t['pr_from'] ?></div>
                    <div id="printStamp"></div>
                </div>
            </div>

            <div class="verdict-banner <?= $banner_cls ?>">
                <div class="vb-icon"><?= mt_icon($v_icon, 20) ?></div>
                <div>
                    <h3><?= htmlspecialchars($v_title) ?></h3>
                    <p><?= htmlspecialchars($v_text) ?></p>
                    <span class="vb-pill"><i class="fa-solid fa-shield-halved"></i> <?= htmlspecialchars($v_pill) ?></span>
                </div>
            </div>

            <div class="lt-toolbar" role="toolbar" aria-label="<?= $t['size_group'] ?>">
                <div class="lt-seg" role="group" aria-label="<?= $t['size_group'] ?>">
                    <button type="button" class="lt-seg-btn" onclick="changeFontSize(-1)" aria-label="<?= $t['smaller'] ?>" title="<?= $t['smaller'] ?>"><?= mt_icon('minus', 18) ?></button>
                    <span class="lt-seg-val" id="sizeVal" aria-live="polite">A</span>
                    <button type="button" class="lt-seg-btn" onclick="changeFontSize(1)" aria-label="<?= $t['bigger'] ?>" title="<?= $t['bigger'] ?>"><?= mt_icon('plus', 18) ?></button>
                </div>
                <button type="button" class="lt-btn" id="readAloudBtn" aria-pressed="false" data-read-label="<?= htmlspecialchars($t['read']) ?>" data-stop-label="<?= htmlspecialchars($t['stop_read']) ?>" onclick="readAloud()">
                    <span class="lt-i"><?= mt_icon('speaker', 18) ?></span><span class="lt-label"><?= $t['read'] ?></span>
                </button>
                <button type="button" class="lt-btn lt-icon-only" onclick="window.print()" aria-label="<?= $t['print'] ?>" title="<?= $t['print'] ?>"><?= mt_icon('printer', 18) ?></button>
            </div>

            <div class="voice-notice" id="voiceNotice" hidden></div>

            <div class="pr-med">
                <div class="pr-med-text"><h2><?= htmlspecialchars($medicine['product_name']) ?></h2></div>
                <div class="pr-qr">
                    <div id="printQr"></div>
                    <div class="pr-qr-code"><?= htmlspecialchars($qr['qr_hash']) ?></div>
                </div>
            </div>

            <div class="medicine-header">
                <h2><?= htmlspecialchars($medicine['product_name']) ?></h2>
                <div class="mh-rule"></div>
            </div>

            <?php
                $media_type = isset($medicine['media_type']) ? $medicine['media_type'] : 'none';
                $media_url = isset($medicine['media_url']) ? $medicine['media_url'] : '';
                $embed_url = '';
                if ($media_type === 'video' && !empty($media_url)) { $embed_url = getYouTubeEmbedUrl($media_url); }
            ?>
            <?php if ($media_type === 'video' && !empty($media_url)): ?>
                <?php if ($embed_url): ?>
                    <div class="media-container">
                        <iframe src="<?= htmlspecialchars($embed_url) ?>" allowfullscreen></iframe>
                    </div>
                <?php endif; ?>
            <?php elseif ($media_type === 'image' && !empty($media_url)): ?>
                <div class="media-container" id="mediaBox" style="background: transparent; box-shadow: none; border: none; margin-bottom: 30px;">
                    <img src="<?= htmlspecialchars($media_url) ?>" alt="Medicine" style="width: 100%; border-radius: 12px; display: block;" onerror="document.getElementById('mediaBox').style.display='none';">
                </div>
            <?php elseif ($media_type === 'external_3d' && !empty($media_url)): ?>
                <div class="media-container" style="border: 2px solid var(--border-color); background: transparent; border-radius: 15px; overflow: hidden; margin-bottom: 30px; height: 320px; display: flex; justify-content: center; align-items: center;">
                    <iframe src="<?= htmlspecialchars($media_url) ?>" frameborder="0" width="100%" height="100%" style="border: none; background: transparent;" allowtransparency="true" scrolling="no"></iframe>
                </div>
            <?php endif; ?>

            <div class="info-group">
                <span class="info-label"><?= mt_icon('flask', 15) ?> <?= $t['generic'] ?></span>
                <span class="info-value"><?= htmlspecialchars($medicine['generic_name']) ?></span>
            </div>

            <div class="info-group">
                <span class="info-label"><?= mt_icon('pill', 15) ?> <?= $t['dosage'] ?></span>
                <span class="info-value">
                    <?= htmlspecialchars($medicine['dosage_form']) ?>
                    <?php if (!empty($medicine['strength'])): ?>
                        - <?= htmlspecialchars($medicine['strength']) ?>
                    <?php endif; ?>
                </span>
            </div>

            <div class="info-group">
                <span class="info-label"><?= mt_icon('thermo', 15) ?> <?= $t['storage'] ?></span>
                <span class="info-value"><?= htmlspecialchars($storage_data) ?></span>
            </div>

            <?php if (!empty($medicine['max_daily_dose'])): ?>
                <div class="info-group max-dose-box">
                    <span class="info-label"><?= mt_icon('alert', 15) ?> <?= $t['max_dose'] ?></span>
                    <span class="info-value"><?= htmlspecialchars($medicine['max_daily_dose']) ?></span>
                </div>
            <?php endif; ?>

            <div class="info-group info-leaflet">
                <span class="info-label"><?= mt_icon('file', 15) ?> <?= $t['leaflet'] ?></span>
                <div class="full-leaflet-content">
                    <?php if ($selected_text === ''): ?>
                        <div class="leaf-empty">
                            <span class="le-msg"><?= $other_has_text ? $t['missing_lang'] : $t['missing_both'] ?></span>
                            <?php if ($other_has_text): ?>
                                <a class="le-switch" href="?<?= $lang_qs ?><?= $lang_qs ? '&' : '' ?>lang=<?= $other_lang ?>">
                                    <?= mt_icon('lang', 15) ?> <?= $t['missing_other'] ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php if ($is_ar && !empty($medicine['leaflet_text_ar_engine']) && $medicine['leaflet_text_ar_engine'] !== 'failed'): ?>
                            <div class="mt-note"><?= mt_icon('robot', 14) ?> ترجمة آلية — النسخة الإنجليزية هي المرجع</div>
                        <?php endif; ?>
                        <div class="leaf-block"><?= mt_leaflet_html($selected_text, $is_ar) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <a href="index.php" class="btn-back-scanner">
                <?= mt_icon('qr', 18) ?> <?= $t['back'] ?>
            </a>

        </div>
    </main>
<?php endif; ?>

    <div class="pr-rule"></div>
    <div class="pr-foot"><span class="pf-l"><?= $t['pr_foot'] ?></span><span class="pf-r"><?= $t['pr_page'] ?> 1 / 1</span></div>

    <footer class="footer">
        <?= $t['footer'] ?>
    </footer>

    <script src="qrcode.min.js"></script>
    <script>
        const PAGE_LANG = <?= json_encode($lang) ?>;
        const MSG_NO_AR_VOICE = <?= json_encode($t['no_ar_voice'], JSON_UNESCAPED_UNICODE) ?>;
        const MSG_NO_VOICE = <?= json_encode($t['no_voice'], JSON_UNESCAPED_UNICODE) ?>;

        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            document.documentElement.classList.toggle('dark-mode', document.body.classList.contains('dark-mode'));
            const isDarkMode = document.body.classList.contains('dark-mode');
            document.getElementById('themeIcon').className = isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
        }
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            document.documentElement.classList.add('dark-mode');
            document.getElementById('themeIcon').className = 'fa-solid fa-sun';
        }

        let currentFontSize = 16;
        function changeFontSize(step) {
            currentFontSize += (step * 2);
            if (currentFontSize < 14) currentFontSize = 14;
            if (currentFontSize > 28) currentFontSize = 28;
            document.querySelectorAll('.info-value').forEach(function (val) {
                val.style.fontSize = currentFontSize + 'px';
            });
            const sv = document.getElementById('sizeVal');
            if (sv) {
                sv.style.fontSize = (12 + (currentFontSize - 14) * 0.5) + 'px';
                sv.setAttribute('aria-label', 'Text size ' + Math.round((currentFontSize - 14) / 2 + 1) + ' of 8');
            }
        }

        // ---- Read Aloud: reads the page in the selected language only ----
        let speaking = false;
        const readBtn = document.getElementById('readAloudBtn');
        const voiceNotice = document.getElementById('voiceNotice');
        const READ_LABEL = readBtn ? readBtn.getAttribute('data-read-label') : 'Read Aloud';
        const STOP_LABEL = readBtn ? readBtn.getAttribute('data-stop-label') : 'Stop reading';
        if (readBtn && !('speechSynthesis' in window)) { readBtn.style.display = 'none'; }

        function collectReadText(root) {
            const parts = [];
            const h2 = root.querySelector('.medicine-header h2');
            if (h2) { parts.push(h2.innerText.trim()); }
            const banner = root.querySelector('.verdict-banner h3');
            if (banner) { parts.push(banner.innerText.trim()); }
            root.querySelectorAll('.info-group').forEach(function (g) {
                const lab = g.querySelector('.info-label');
                const val = g.querySelector('.info-value');
                if (lab && val) { parts.push(lab.innerText.trim() + ': ' + val.innerText.trim()); }
                else if (val) { parts.push(val.innerText.trim()); }
            });
            const block = root.querySelector('.leaf-block');
            if (block) { parts.push(block.innerText.trim()); }
            const empty = root.querySelector('.leaf-empty .le-msg');
            if (empty) { parts.push(empty.innerText.trim()); }
            return parts.join('\n');
        }

        function pickVoice(voices, prefix) {
            for (let i = 0; i < voices.length; i++) {
                const v = voices[i];
                if (v && v.lang && v.lang.toLowerCase().indexOf(prefix) === 0) { return v; }
            }
            return null;
        }

        function withVoices(cb) {
            const now = window.speechSynthesis.getVoices();
            if (now && now.length) { cb(now); return; }
            let fired = false;
            window.speechSynthesis.onvoiceschanged = function () {
                if (fired) { return; }
                fired = true;
                cb(window.speechSynthesis.getVoices());
            };
            setTimeout(function () {
                if (fired) { return; }
                fired = true;
                cb(window.speechSynthesis.getVoices());
            }, 1500);
        }

        function setReadState(isSpeaking) {
            if (!readBtn) { return; }
            readBtn.classList.toggle('is-speaking', isSpeaking);
            readBtn.setAttribute('aria-pressed', isSpeaking ? 'true' : 'false');
            const lab = readBtn.querySelector('.lt-label');
            if (lab) { lab.textContent = isSpeaking ? STOP_LABEL : READ_LABEL; }
        }

        function resetReadBtn() {
            speaking = false;
            setReadState(false);
        }

        function showVoiceNotice(msg) {
            if (!voiceNotice) { return; }
            if (!msg) { voiceNotice.hidden = true; voiceNotice.textContent = ''; return; }
            voiceNotice.hidden = false;
            voiceNotice.textContent = msg;
        }

        function readAloud() {
            if (!('speechSynthesis' in window)) { return; }
            if (speaking) { window.speechSynthesis.cancel(); resetReadBtn(); return; }
            const root = document.getElementById('leafletContent');
            if (!root) { return; }
            const text = collectReadText(root);
            if (!text) { return; }

            withVoices(function (voices) {
                const prefix = PAGE_LANG === 'ar' ? 'ar' : 'en';
                const voice = pickVoice(voices, prefix);
                const fallback = voice ? null : pickVoice(voices, 'en');
                window.__raDebug = {
                    pageLang: PAGE_LANG,
                    voices: voices.map(function (v) { return v.lang + ' | ' + v.name; }),
                    picked: voice ? voice.lang + ' | ' + voice.name : null,
                    textHead: text.slice(0, 120),
                    textLength: text.length
                };

                if (!voice) {
                    // never read Arabic with an English voice
                    showVoiceNotice(PAGE_LANG === 'ar' ? MSG_NO_AR_VOICE : MSG_NO_VOICE);
                    resetReadBtn();
                    return;
                }
                showVoiceNotice('');

                window.speechSynthesis.cancel();
                speaking = true;
                setReadState(true);
                const u = new SpeechSynthesisUtterance(text);
                u.lang = voice.lang;
                u.voice = voice;
                u.rate = PAGE_LANG === 'ar' ? 0.9 : 0.95;
                u.onend = resetReadBtn;
                u.onerror = resetReadBtn;
                window.speechSynthesis.speak(u);
            });
        }

        window.addEventListener('pagehide', function () {
            if ('speechSynthesis' in window) { window.speechSynthesis.cancel(); }
            resetReadBtn();
        });
        window.addEventListener('beforeunload', function () {
            if ('speechSynthesis' in window) { window.speechSynthesis.cancel(); }
        });

        // ---- print sheet: QR of this code, plus the print date line ----
        (function () {
            var qrEl = document.getElementById('printQr');
            var qrTarget = <?= json_encode($found ? meditrust_leaflet_url($qr['qr_hash']) : '') ?>;
            if (qrEl && qrTarget && window.QRCode) {
                try {
                    new QRCode(qrEl, { text: qrTarget, width: 512, height: 512, colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
                } catch (e) {}
            }
            var stamp = document.getElementById('printStamp');
            function writeStamp() {
                if (!stamp) { return; }
                try {
                    stamp.textContent = <?= json_encode($t['printed'] . ' ', JSON_UNESCAPED_UNICODE) ?> + new Date().toLocaleString(<?= json_encode($is_ar ? 'ar-EG' : 'en-GB') ?>, { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' });
                } catch (e) {}
            }
            writeStamp();
            window.addEventListener('beforeprint', writeStamp);
        })();
    </script>
</body>
</html>
