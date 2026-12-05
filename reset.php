<?php
// بيستدعي نفس الداتا بيز اللي الموقع شغال بيها
session_start();
// Only the admin account may wipe the scan history.
if (empty($_SESSION['is_admin'])) {
    header("Location: login.php");
    exit;
}
require 'backend/db.php'; 

try {
    // بيمسح الهيستوري من الداتا بيز الحقيقية للموقع
    $pdo->query("TRUNCATE TABLE scan_history");
    
    // بيجيب اسم الداتا بيز الحقيقية
    $db_name = $pdo->query('select database()')->fetchColumn();
    
    echo "<h1 style='color: green; text-align: center; margin-top: 50px;'>✅ تم تصفير العداد بنجاح من قاعدة البيانات الحقيقية!</h1>";
    echo "<h2 style='text-align: center; color: blue;'>اسم الداتا بيز الفعلي: " . htmlspecialchars($db_name) . "</h2>";
    
} catch (Exception $e) {
    echo "<h1 style='color: red; text-align: center;'>Error: " . $e->getMessage() . "</h1>";
}
?>