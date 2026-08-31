<?php
// إعداد نوع المحتوى ليكون JSON لسهولة قراءته في الـ JavaScript
header('Content-Type: application/json');

// استدعاء ملف الاتصال بقاعدة البيانات
require 'db.php';

// 1. استقبال البيانات القادمة من الـ JavaScript (الكاميرا)
$input = json_decode(file_get_contents('php://input'), true);
$qr_hash = isset($input['qr_hash']) ? trim($input['qr_hash']) : '';
$ip_address = $_SERVER['REMOTE_ADDR']; // التقاط الـ IP كجزء من تحديد الموقع

// التأكد من وجود كود تم مسحه
if(empty($qr_hash)) {
    echo json_encode(['status' => 'Error', 'message' => 'No QR code provided.']);
    exit;
}

try {
    // 2. البحث عن الـ QR Code في قاعدة البيانات 
    $stmt = $pdo->prepare("SELECT * FROM qr_codes WHERE qr_hash = :hash");
    $stmt->execute(['hash' => $qr_hash]);
    $qr_data = $stmt->fetch();

    // إذا لم يتم العثور على الكود إطلاقاً (مضروب 100%)
    if(!$qr_data) {
        echo json_encode([
            'status' => 'Dangerous', 
            'message' => 'Unknown Product. Possible Counterfeit Product.'
        ]);
        exit;
    }

    $qr_id = $qr_data['id'];

    // 3. فحص الصلاحية (Expired Product)
    $current_date = date('Y-m-d');
    if($current_date > $qr_data['expiry_date']) { 
        echo json_encode([
            'status' => 'Suspicious', // نخليه أصفر لأن الدواء أصلي بس منتهي الصلاحية
            'message' => 'Product Expired. Do Not Use This Product.' 
        ]);
        exit;
    }

    // 4. فحص سجل المسحات السابقة (Scan History) لحساب العداد الحقيقي من الداتا بيز
    $stmtHistory = $pdo->prepare("SELECT * FROM scan_history WHERE qr_code_id = :id");
    $stmtHistory->execute(['id' => $qr_id]);
    $total_scans_before_this = $stmtHistory->rowCount();
    
    // رقم المسحة الحالية (لو متسجل 4 مرات قبل كده، دي هتبقى رقم 5)
    $current_scan_number = $total_scans_before_this + 1;

    // 5. تطبيق خوارزمية الحالة (Status Logic الذكية)
    // 5. تطبيق خوارزمية الحالة (Status Logic الذكية)
    $status = 'Safe';
    $message = 'Product Verified. Authentic Product.'; 

    // إذا تم المسح 10 مرات أو أكثر (كود مسرب ومضروب)
    if($current_scan_number >= 10) {
        $status = 'Dangerous'; 
        $message = 'Excessive Scan Activity. Counterfeit or Cloned QR Detected.'; 
    } 
    // إذا تم المسح من 5 إلى 9 مرات (نشاط مريب)
    elseif ($current_scan_number >= 5) {
        $status = 'Suspicious'; 
        $message = 'Unusual Scan Activity Detected. This QR code has been scanned multiple times.'; 
    }

    // 6. تسجيل عملية المسح الحالية في قاعدة البيانات
    $stmtInsert = $pdo->prepare("INSERT INTO scan_history (qr_code_id, ip_address, status_result) VALUES (:id, :ip, :status)");
    $stmtInsert->execute([
        'id' => $qr_id,
        'ip' => $ip_address,
        'status' => $status
    ]);

    // 7. إرسال النتيجة النهائية للواجهة الأمامية
    echo json_encode([
        'status' => $status, 
        'message' => $message,
        'medicine_id' => $qr_data['medicine_id'],
        'scan_count' => $current_scan_number // بنبعت العداد للفرونت إند عشان يعرضه
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'Error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>