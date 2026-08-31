<?php
session_start();
// لو مش داخل كأدمن، اطرده لصفحة الدخول
if (!isset($_SESSION['is_admin'])) {
    header("Location: login.php");
    exit;
}
require 'backend/db.php';
// تأكد من إضافة حماية بسيطة هنا للتأكد أنك أنت الأدمن
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MediTrust</title>
    <!-- نحافظ على ملف الـ CSS الأساسي للموقع -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- استخدام Tailwind لتطبيق تصميم الـ Cyber-brutalist -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* ألوان وتأثيرات الـ Cyber-brutalism */
        body { background-color: #fef08a; } /* أصفر فاتح للخلفية */
        .brutal-box {
            border: 4px solid #000;
            box-shadow: 8px 8px 0px 0px #000;
            background-color: #fff;
        }
        .brutal-input {
            border: 3px solid #000;
            padding: 10px;
            width: 100%;
            font-family: monospace;
            transition: transform 0.1s, box-shadow 0.1s;
        }
        .brutal-input:focus {
            outline: none;
            box-shadow: 4px 4px 0px 0px #000;
            transform: translate(-2px, -2px);
        }
        .brutal-btn {
            border: 3px solid #000;
            box-shadow: 6px 6px 0px 0px #000;
            transition: transform 0.1s, box-shadow 0.1s;
        }
        .brutal-btn:active {
            box-shadow: 0px 0px 0px 0px #000;
            transform: translate(6px, 6px);
        }
    </style>
</head>
<body class="font-mono text-gray-900 p-4 md:p-8">

    <div class="max-w-5xl mx-auto brutal-box p-6 md:p-10 mt-10">
        <div class="flex justify-between items-center border-b-4 border-black pb-4 mb-8">
            <h2 class="text-3xl md:text-4xl font-black uppercase tracking-tighter">Add New Medicine</h2>
            <a href="logout.php" class="bg-red-500 text-white font-bold px-4 py-2 brutal-btn uppercase text-sm">Logout</a>
        </div>

        <!-- الفورم دلوقتي بتشمل كل بيانات الجدول الحقيقية -->
        <form action="admin_process.php" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- البيانات الأساسية -->
            <div class="col-span-1 md:col-span-2 bg-blue-100 p-5 border-4 border-black brutal-box shadow-none">
                <h3 class="font-black uppercase mb-4 text-xl border-b-4 border-black inline-block pb-1">Basic Info</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                    <div>
                        <label class="block font-bold mb-2 uppercase">Product Name</label>
                        <input type="text" name="product_name" class="brutal-input" required>
                    </div>
                    <div>
                        <label class="block font-bold mb-2 uppercase">Generic Name</label>
                        <input type="text" name="generic_name" class="brutal-input" required>
                    </div>
                    <div>
                        <label class="block font-bold mb-2 uppercase">Dosage Form</label>
                        <input type="text" name="dosage_form" class="brutal-input" placeholder="e.g., Film-Coated Tablet" required>
                    </div>
                    <div>
                        <label class="block font-bold mb-2 uppercase">Strength</label>
                        <input type="text" name="strength" class="brutal-input" placeholder="e.g., 500 mg" required>
                    </div>
                </div>
            </div>

            <!-- التعليمات الطبية -->
            <div class="col-span-1 md:col-span-2 bg-green-100 p-5 border-4 border-black brutal-box shadow-none">
                <h3 class="font-black uppercase mb-4 text-xl border-b-4 border-black inline-block pb-1">Medical Instructions</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                    <div>
                        <label class="block font-bold mb-2 uppercase">Max Daily Dose</label>
                        <input type="text" name="max_daily_dose" class="brutal-input" required>
                    </div>
                    <div>
                        <label class="block font-bold mb-2 uppercase">Storage Temp</label>
                        <input type="text" name="storage_temp" class="brutal-input" required>
                    </div>
                    <div class="col-span-1 md:col-span-2">
                        <label class="block font-bold mb-2 uppercase">Leaflet Text</label>
                        <textarea name="leaflet_text" rows="3" class="brutal-input" required></textarea>
                    </div>
                </div>
            </div>

            <!-- الوسائط والـ 3D -->
            <div class="col-span-1 md:col-span-2 bg-pink-100 p-5 border-4 border-black brutal-box shadow-none">
                <h3 class="font-black uppercase mb-4 text-xl border-b-4 border-black inline-block pb-1">Media & 3D Elements</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                    <div>
                        <label class="block font-bold mb-2 uppercase">Media Type</label>
                        <select name="media_type" class="brutal-input">
                            <option value="external_3d">External 3D (GitHub Link)</option>
                            <option value="video">Video (YouTube Link)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-2 uppercase">Media URL</label>
                        <input type="text" name="media_url" class="brutal-input" placeholder="https://...">
                    </div>
                    <div class="flex items-center space-x-3 mt-2">
                        <input type="checkbox" name="has_video_instructions" value="1" class="w-6 h-6 border-4 border-black cursor-pointer appearance-none checked:bg-black">
                        <label class="font-bold uppercase">Has Video Instructions</label>
                    </div>
                    <div class="flex items-center space-x-3 mt-2">
                        <input type="checkbox" name="has_audio_leaflet" value="1" class="w-6 h-6 border-4 border-black cursor-pointer appearance-none checked:bg-black">
                        <label class="font-bold uppercase">Has Audio Leaflet</label>
                    </div>
                </div>
            </div>

            <!-- زر الحفظ -->
            <div class="col-span-1 md:col-span-2 mt-2">
                <button type="submit" class="w-full bg-blue-500 hover:bg-blue-400 text-white text-2xl font-black py-4 brutal-btn uppercase tracking-widest">
                    Save to System
                </button>
            </div>
        </form>
    </div>

</body>
</html>