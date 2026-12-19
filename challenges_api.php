<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function ww_json(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}
if (empty($_SESSION['user_id'])) ww_json(401, ['success'=>false, 'message'=>'سجّلي دخولك أولًا لتبدئي التحديات.']);
require_once 'db.php';
require_once 'challenges_core.php';
$userId = (int)$_SESSION['user_id'];
if (empty($_SESSION['ww_challenges_csrf'])) {
    $_SESSION['ww_challenges_csrf'] = bin2hex(random_bytes(32));
}
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['ww_challenges_csrf'], $token)) {
            ww_json(403, ['success'=>false,'message'=>'تعذر التحقق من الطلب، حدّثي الصفحة.']);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        $id = filter_var($input['challenge_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !isset(ww_challenge_definitions()[$id])) {
            ww_json(400, ['success'=>false,'message'=>'التحدي غير معروف.']);
        }
        $stmt = $pdo->prepare('SELECT id, status FROM ww_challenge_runs WHERE user_id=? AND challenge_id=?');
        $stmt->execute([$userId, $id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existing && $existing['status'] === 'completed') {
            ww_json(409, ['success'=>false,'message'=>'سبق أن أكملتِ هذا التحدي بنجاح.']);
        }
        if ($existing && $existing['status'] === 'active') {
            ww_json(409, ['success'=>false,'message'=>'هذا التحدي قيد التنفيذ بالفعل.']);
        }
        if ($existing) {
            // انتهاء سابق: إعادة البدء ومسح سجل الأيام السابقة فقط.
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM ww_challenge_days WHERE run_id=?')->execute([(int)$existing['id']]);
            $pdo->prepare("UPDATE ww_challenge_runs SET started_on=CURDATE(), status='active',
                completed_on=NULL, points_awarded=0 WHERE id=? AND user_id=?")
                ->execute([(int)$existing['id'], $userId]);
            $pdo->commit();
        } else {
            $pdo->prepare("INSERT INTO ww_challenge_runs(user_id,challenge_id,started_on,status)
                VALUES(?,?,CURDATE(),'active')")->execute([$userId,$id]);
        }
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        ww_json(405, ['success'=>false,'message'=>'الطريقة غير مدعومة.']);
    }
    ww_expire_challenges($pdo, $userId);
    $stmt = $pdo->prepare("SELECT r.challenge_id, r.status, r.started_on,
      COUNT(d.id) AS days_done FROM ww_challenge_runs r
      LEFT JOIN ww_challenge_days d ON d.run_id=r.id
      WHERE r.user_id=? AND r.challenge_id IN (1,2,3) GROUP BY r.id,r.challenge_id,r.status,r.started_on");
    $stmt->execute([$userId]);
    $challenges = [];
    $completed = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $id = (int)$row['challenge_id'];
        $challenges[(string)$id] = [
            'status'=>$row['status'], 'days'=>(int)$row['days_done'],
            'started_on'=>$row['started_on']
        ];
        if ($row['status'] === 'completed') $completed++;
    }
    ww_json(200, ['success'=>true,'csrf'=>$_SESSION['ww_challenges_csrf'],
        'challenges'=>$challenges, 'completed'=>$completed]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    ww_json(500, ['success'=>false,'message'=>'تعذر تحميل التحديات. تأكدي من استيراد ملف setup_challenges.sql داخل قاعدة waterwise_db.']);
}
