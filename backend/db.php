<?php
// إعدادات الاتصال بالسيرفر المحلي (XAMPP)
$host = 'sql102.infinityfree.com';
$db   = 'if0_42082048_pharma';
$user = 'if0_42082048'; // المستخدم الافتراضي
$pass = 'XJ5mhBCiDGvvpZ1';     // الباسورد الافتراضي فارغ
$charset = 'utf8mb4';

// إعداد الـ DSN
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// إعداد خيارات PDO للصرامة في اكتشاف الأخطاء
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // إيقاف التنفيذ وإظهار الخطأ فوراً
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // جلب البيانات في مصفوفة ترابطية
    PDO::ATTR_EMULATE_PREPARES   => false,                  // زيادة الحماية ضد SQL Injection
];

try {
    // محاولة إنشاء الاتصال
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // في حال وجود خطأ، سيتم إيقاف النظام وطباعة المشكلة بدقة
    throw new \PDOException("Database Connection Failed: " . $e->getMessage(), (int)$e->getCode());
}
?>