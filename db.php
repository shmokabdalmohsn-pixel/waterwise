<?php
// WaterWise - Database Connection

$host = "localhost";
$dbname = "waterwise_db";
$username = "root";
$password = "";

try {
    // الاتصال بقاعدة البيانات
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // إعدادات الاتصال
    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    // عدم عرض تفاصيل قاعدة البيانات للزوار
    error_log($e->getMessage());
    die("تعذر الاتصال بقاعدة البيانات. تأكد من تشغيل MySQL.");
}