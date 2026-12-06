<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json');

require __DIR__ . '/db.php';
require __DIR__ . '/links.php';

$input = json_decode(file_get_contents('php://input'), true);
// A label can carry the leaflet URL (new) or the bare hash (old). Both resolve
// to the same code, so the scanner keeps working on existing packaging.
$scanned_payload = isset($input['qr_hash']) ? trim((string) $input['qr_hash']) : '';
$qr_hash = meditrust_hash_from_payload($scanned_payload);
// الـ IP جزء من تحديد مكان المسح
$ip_address = $_SERVER['REMOTE_ADDR'];

if($qr_hash === '') {
    echo json_encode(['status' => 'Error', 'message' => 'No QR code provided.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM qr_codes WHERE qr_hash = :hash");
    $stmt->execute(['hash' => $qr_hash]);
    $qr_data = $stmt->fetch();

    // الكود مش متسجل خالص
    if(!$qr_data) {
        // بنسجل المسحة المجهولة عشان الدكتور يشوفها في لوحة التحكم
        $unkCount = 1;
        try {
            $insUnknown = $pdo->prepare("INSERT INTO unknown_scans (qr_hash, ip_address, status_result) VALUES (?, ?, 'Counterfeit')");
            $insUnknown->execute([$qr_hash, $ip_address]);
            $unkStmt = $pdo->prepare("SELECT COUNT(*) FROM unknown_scans WHERE qr_hash = ?");
            $unkStmt->execute([$qr_hash]);
            $unkCount = (int) $unkStmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('MediTrust unknown scan log failed: ' . $e->getMessage());
        }

        echo json_encode([
            'unknown' => true,
            'scan_count' => $unkCount,
            'status' => 'Counterfeit',
            'message' => 'This product is NOT registered in our database. Possible counterfeit - do not use.'
        ]);
        exit;
    }

    $qr_id = $qr_data['id'];

    // منتهي الصلاحية: بنسجله في السجل وبنرفضه
    $current_date = date('Y-m-d');
    if($current_date > $qr_data['expiry_date']) { 
        // بنسجل المسحة المنتهية كمان عشان تظهر في سجل المريض وفي العدادات
        try {
            $exp_user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $insExp = $pdo->prepare("INSERT INTO scan_history (qr_code_id, ip_address, status_result, user_id) VALUES (?,?,?,?)");
            $insExp->execute([$qr_id, $ip_address, 'Expired', $exp_user_id]);
        } catch (Throwable $e) {
            error_log('MediTrust expired scan log failed: ' . $e->getMessage());
        }
        echo json_encode([
            'status' => 'Expired',
            'message' => 'Product Expired. Do Not Use This Product.'
        ]);
        exit;
    }

    $stmtHistory = $pdo->prepare("SELECT * FROM scan_history WHERE qr_code_id = :id");
    $stmtHistory->execute(['id' => $qr_id]);
    $total_scans_before_this = $stmtHistory->rowCount();
    
    // رقم المسحة الحالية (لو متسجل 4 مرات قبل كده، دي هتبقى رقم 5)
    $current_scan_number = $total_scans_before_this + 1;

    $status = 'Safe';
    $message = 'Product Verified. Authentic Product.';

    // عدد المسحات معلومة بس - مش بيغير الحكم
    // إشارة الشك: نفس الكود اتمسح من IP مختلف خلال آخر 24 ساعة (مؤشر على كود مستنسخ)
    try {
        $anom = $pdo->prepare("SELECT COUNT(*) FROM scan_history WHERE qr_code_id = ? AND ip_address <> ? AND scan_timestamp >= (NOW() - INTERVAL 24 HOUR)");
        $anom->execute([$qr_id, $ip_address]);
        if ((int) $anom->fetchColumn() > 0) {
            $status = 'Suspicious';
            $message = 'This code was scanned from a different location in the last 24 hours. Check the box before use.';
        }
    } catch (Throwable $e) {
        error_log('MediTrust anomaly check failed: ' . $e->getMessage());
    }

    $scan_user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    $stmtInsert = $pdo->prepare("INSERT INTO scan_history (qr_code_id, ip_address, status_result, user_id) VALUES (:id, :ip, :status, :uid)");
    $stmtInsert->execute([
        'id' => $qr_data['id'],
        'ip' => $ip_address,
        'status' => $status,
        'uid' => $scan_user_id
    ]);

    echo json_encode([
        'status' => $status, 
        'message' => $message,
        'medicine_id' => $qr_data['medicine_id'],
        'scan_count' => $current_scan_number
    ]);

} catch (PDOException $e) {
    error_log('MediTrust verify_qr failed: ' . $e->getMessage());
    echo json_encode(['status' => 'Error', 'message' => 'The verification service is busy. Please scan again.']);
}
?>