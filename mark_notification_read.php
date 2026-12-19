<?php
session_start();

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "يجب تسجيل الدخول."
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false]);
    exit;
}

require_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);
// التحقق من رمز الحماية CSRF
$csrfToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

if (
    empty($_SESSION["notification_csrf"]) ||
    !is_string($csrfToken) ||
    !hash_equals($_SESSION["notification_csrf"], $csrfToken)
) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "طلب غير مصرح به."
    ]);

    exit;
}
$id = filter_var(
    $data["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($id === false) {
    http_response_code(400);
    echo json_encode(["success" => false]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE id = ?
        AND user_id = ?
    ");

    $stmt->execute([
        $id,
        $_SESSION["user_id"]
    ]);

    echo json_encode([
        "success" => true
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);
    echo json_encode([
        "success" => false
    ]);
}
?>