<?php
// WaterWise - تسجيل الخروج

// بدء الجلسة الحالية
session_start();

// حذف بيانات الجلسة
$_SESSION = [];

// حذف ملف تعريف ارتباط الجلسة من المتصفح
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        [
            "expires" => time() - 3600,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => $params["samesite"] ?? "Lax"
        ]
    );
}

// إنهاء الجلسة
session_destroy();

// الرجوع لصفحة تسجيل الدخول
header("Location: login.html");
exit;
?>