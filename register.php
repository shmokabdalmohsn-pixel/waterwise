<?php
// WaterWise - إنشاء حساب جديد

require_once "db.php";

// استقبال البيانات عند إرسال النموذج
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $city_id = $_POST["city_id"] ?? "";

    // التأكد من تعبئة الحقول
    if (
        $full_name === "" ||
        $email === "" ||
        $password === "" ||
        $confirm_password === "" ||
        $city_id === ""
    ) {
        exit("الرجاء تعبئة جميع الحقول.");
    }

    // التحقق من البريد الإلكتروني
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        exit("البريد الإلكتروني غير صحيح.");
    }

    // التحقق من طول كلمة المرور
    if (strlen($password) < 8) {
        exit("كلمة المرور يجب أن تكون 8 أحرف على الأقل.");
    }

    // التأكد من تطابق كلمتي المرور
    if ($password !== $confirm_password) {
        exit("كلمتا المرور غير متطابقتين.");
    }

    // التأكد من صحة المدينة
    if (!ctype_digit((string)$city_id) || (int)$city_id < 1) {
        exit("الرجاء اختيار مدينة صحيحة.");
    }

    // التأكد أن المدينة موجودة في قاعدة البيانات
    $cityCheck = $pdo->prepare(
        "SELECT id FROM cities WHERE id = ?"
    );

    $cityCheck->execute([(int)$city_id]);

    if (!$cityCheck->fetch()) {
        exit("المدينة المختارة غير موجودة.");
    }

    // التأكد من عدم تكرار البريد الإلكتروني
    $check = $pdo->prepare(
        "SELECT id FROM users WHERE email = ?"
    );

    $check->execute([$email]);

    if ($check->fetch()) {
        exit("البريد الإلكتروني مسجل مسبقًا.");
    }

    // تشفير كلمة المرور بشكل آمن
    $hashed_password = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // حفظ المستخدم في قاعدة البيانات
    try {

        $sql = "INSERT INTO users
                (full_name, email, password, city_id)
                VALUES (?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $full_name,
            $email,
            $hashed_password,
            (int)$city_id
        ]);

        echo "تم إنشاء حسابك في WaterWise بنجاح!";

    } catch (PDOException $e) {

        error_log($e->getMessage());

        if ($e->getCode() === "23000") {
            exit("البريد الإلكتروني مسجل مسبقًا أو البيانات غير صحيحة.");
        }

        exit("حدث خطأ أثناء إنشاء الحساب. حاولي مرة أخرى.");
    }
}
?>