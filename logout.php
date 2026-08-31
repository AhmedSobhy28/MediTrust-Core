<?php
session_start();
session_unset();    // تفريغ المتغيرات
session_destroy();  // تدمير الجلسة بالكامل
header("Location: index.php"); // توجيه المستخدم للصفحة الرئيسية
exit;
?>
