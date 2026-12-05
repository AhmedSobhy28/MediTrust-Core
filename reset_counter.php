<?php
// تأكد إن مسار ملف الاتصال بقاعدة البيانات صحيح بناءً على هيكل مشروعك
session_start();
// Only the admin account may wipe the scan history.
if (empty($_SESSION['is_admin'])) {
    header("Location: login.php");
    exit;
}
require 'backend/db.php'; 

try {
    // تصفير جدول الهيستوري الإجباري
    $pdo->query("TRUNCATE TABLE scan_history");
    
    // استعلام لمعرفة اسم قاعدة البيانات اللي الموقع شغال عليها بجد
    $db_name = $pdo->query('select database()')->fetchColumn();
    
    echo "<h1 style='color: green; text-align: center; margin-top: 50px; font-family: sans-serif;'>✅ تم تصفير العداد بنجاح!</h1>";
    echo "<h3 style='text-align: center; font-family: sans-serif;'>قاعدة البيانات المستخدمة حالياً هي: <span style='color: blue;'>" . htmlspecialchars($db_name) . "</span></h3>";
    
} catch (Exception $e) {
    echo "<h1 style='color: red; text-align: center;'>Error: " . $e->getMessage() . "</h1>";
}
?>