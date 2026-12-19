<?php
// =====================================
// WaterWise - حفظ نتائج الحاسبة
// =====================================

session_start();

header("Content-Type: application/json; charset=utf-8");

// التأكد من تسجيل الدخول
if (!isset($_SESSION["user_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "يجب تسجيل الدخول أولًا."
    ]);

    exit;
}

// السماح بطلبات POST فقط
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "طريقة الطلب غير صحيحة."
    ]);

    exit;
}

// الاتصال بقاعدة البيانات
require_once "db.php";

// استقبال بيانات الحاسبة
$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "بيانات الحاسبة غير صحيحة."
    ]);

    exit;
}

// التحقق من القيم المدخلة
$limits = [
    "shower" => 300,
    "tap" => 300,
    "toilet" => 100,
    "laundry" => 50,
    "dishes" => 50
];

foreach ($limits as $field => $maximum) {

    if (
        !isset($data[$field]) ||
        filter_var(
            $data[$field],
            FILTER_VALIDATE_INT
        ) === false ||
        (int)$data[$field] < 0 ||
        (int)$data[$field] > $maximum
    ) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "الرجاء إدخال قيم استهلاك صحيحة."
        ]);

        exit;
    }
}

// قراءة القيم بعد التحقق
$shower = (int)$data["shower"];
$tap = (int)$data["tap"];
$toilet = (int)$data["toilet"];
$laundry = (int)$data["laundry"];
$dishes = (int)$data["dishes"];

// حساب استهلاك المياه
$showerLiters = $shower * 9;
$tapLiters = $tap * 6;
$toiletLiters = $toilet * 6;
$laundryLiters = ($laundry * 60) / 7;
$dishesLiters = ($dishes * 15) / 7;

// إجمالي الاستهلاك اليومي
$totalLiters =
    $showerLiters +
    $tapLiters +
    $toiletLiters +
    $laundryLiters +
    $dishesLiters;

// حساب درجة الترشيد من 100
$score = max(
    0,
    min(
        100,
        round(100 - max(0, $totalLiters - 150) / 3)
    )
);

// رقم المستخدم من الجلسة
$user_id = (int)$_SESSION["user_id"];

// حفظ النتيجة في قاعدة البيانات
try {
// جلب آخر استهلاك سابق للمستخدم
$previousStmt = $pdo->prepare("
    SELECT total_liters
    FROM water_results
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$previousStmt->execute([$user_id]);

$previousLiters = $previousStmt->fetchColumn();
    $sql = "INSERT INTO water_results
            (user_id, total_liters, score, period_date)
            VALUES (?, ?, ?, CURDATE())";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $user_id,
        round($totalLiters, 2),
        (int)$score
    ]);
    $savedResultId = (int)$pdo->lastInsertId();
    // إنشاء إشعار بعد حفظ البصمة المائية
$notificationTitle = "تم حساب بصمتك المائية";

$notificationMessage =
    "تم حساب بصمتك المائية بنجاح! " .
    "استهلاكك اليومي " . round($totalLiters, 2) .
    " لتر، ودرجة ترشيدك " . (int)$score .
    " من 100.";

$notificationSql = "
    INSERT INTO notifications
    (user_id, title, message, is_read)
    VALUES (?, ?, ?, 0)
";

$notificationStmt = $pdo->prepare($notificationSql);

$notificationStmt->execute([
    $user_id,
    $notificationTitle,
    $notificationMessage
]);
// تنبيه المستخدم عند ارتفاع استهلاك المياه

if ($totalLiters > 200) {

    $alertTitle = "تنبيه: ارتفاع استهلاك المياه";

    $alertMessage =
        "استهلاكك اليومي وصل إلى " .
        round($totalLiters, 2) .
        " لتر، وتجاوز الحد المحدد في التطبيق " .
        "(200 لتر). ننصحك بتقليل استهلاك المياه.";

    $alertSql = "
        INSERT INTO notifications
        (user_id, title, message, is_read)
        VALUES (?, ?, ?, 0)
    ";

    $alertStmt = $pdo->prepare($alertSql);

    $alertStmt->execute([
        $user_id,
        $alertTitle,
        $alertMessage
    ]);
}
// إشعار عند انخفاض استهلاك المياه
if (
    $previousLiters !== false &&
    $totalLiters < (float)$previousLiters
) {

    $savedLiters = round(
        (float)$previousLiters - $totalLiters,
        2
    );

    $improvementTitle = "أحسنت! تحسّن استهلاكك للمياه";

    $improvementMessage =
        "عمل رائع! انخفض استهلاكك بمقدار " .
        $savedLiters .
        " لتر مقارنة بحسابك السابق. استمر في ترشيد المياه!";

    $improvementStmt = $pdo->prepare("
        INSERT INTO notifications
        (user_id, title, message, is_read)
        VALUES (?, ?, ?, 0)
    ");

    $improvementStmt->execute([
        $user_id,
        $improvementTitle,
        $improvementMessage
    ]);
}
    // تحديث التحديات تلقائيًا من بيانات الحاسبة، دون تعطيل حفظ البصمة لو لم تُثبّت الجداول بعد.
    try {
        require_once 'challenges_core.php';
        ww_sync_challenges($pdo, $user_id, [
            'shower'=>$shower, 'tap'=>$tap, 'laundry'=>$laundry
        ], $savedResultId);
    } catch (Throwable $challengeError) {
        error_log('WaterWise challenges sync: ' . $challengeError->getMessage());
    }
    echo json_encode([
        "success" => true,
        "message" => "تم حفظ نتيجة البصمة المائية بنجاح!",
        "result_id" => $savedResultId,
        "total_liters" => round($totalLiters, 2),
        "score" => (int)$score
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "حدث خطأ أثناء حفظ النتيجة."
    ]);
}
?>