<?php
require_once __DIR__ . '/backend/session.php';
session_unset();    // تفريغ المتغيرات
session_destroy();  // تدمير الجلسة بالكامل
header("Location: index.php"); // توجيه المستخدم للصفحة الرئيسية
exit;
?>
