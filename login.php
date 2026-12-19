<?php
// WaterWise - تسجيل الدخول

session_start();
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // استقبال بيانات تسجيل الدخول
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // التأكد من تعبئة الحقول
    if ($email === "" || $password === "") {
        exit("الرجاء إدخال البريد الإلكتروني وكلمة المرور.");
    }

    // البحث عن المستخدم في قاعدة البيانات
    $stmt = $pdo->prepare(
        "SELECT id, full_name, email, password, city_id
         FROM users
         WHERE email = ?"
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // التحقق من كلمة المرور
    if ($user && password_verify($password, $user["password"])) {

        // حماية جلسة المستخدم
        session_regenerate_id(true);

        // حفظ معلومات المستخدم في الجلسة
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["full_name"] = $user["full_name"];
        $_SESSION["city_id"] = $user["city_id"];

        // رسالة نجاح مؤقتة
        header("Location: dashboard.php");
exit;
    } else {
        echo "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
    }

}
?>