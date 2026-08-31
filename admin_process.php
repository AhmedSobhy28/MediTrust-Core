<?php
// لو مش داخل كأدمن، اطرده لصفحة الدخول
if (!isset($_SESSION['is_admin'])) {
    header("Location: login.php");
    exit;
}
require 'backend/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $leaflet = $_POST['leaflet'];
    $qr_hash = $_POST['qr_hash'];
    $expiry = $_POST['expiry'];

    // 1. إضافة الدواء
    $stmt1 = $pdo->prepare("INSERT INTO medicines (product_name, leaflet_text) VALUES (?, ?)");
    $stmt1->execute([$name, $leaflet]);
    $med_id = $pdo->lastInsertId();

    // 2. إضافة الـ QR Code
    $stmt2 = $pdo->prepare("INSERT INTO qr_codes (medicine_id, qr_hash, expiry_date) VALUES (?, ?, ?)");
    $stmt2->execute([$med_id, $qr_hash, $expiry]);

    echo "Medicine added successfully! <a href='admin_dashboard.php'>Back</a>";
}
?>