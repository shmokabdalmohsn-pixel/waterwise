<?php
// منطق مشترك للتحديات: أسبوع تقويمي ونتيجة مؤهلة واحدة في اليوم.
// يتم التحقق من القيم المسجلة في الحاسبة لا من قراءة عداد مياه حقيقي.
function ww_challenge_definitions(): array {
    return [
        1 => ['field' => 'shower',  'max' => 5],
        2 => ['field' => 'tap',     'max' => 3],
        3 => ['field' => 'laundry', 'max' => 3],
    ];
}

function ww_expire_challenges(PDO $pdo, int $userId): void {
    // اليوم الثامن: انتهت مدة الأيام السبعة ولم يُستكمل التحدي.
    $stmt = $pdo->prepare("UPDATE ww_challenge_runs SET status = 'expired'
        WHERE user_id = ? AND status = 'active'
        AND CURDATE() > DATE_ADD(started_on, INTERVAL 6 DAY)");
    $stmt->execute([$userId]);
}

function ww_sync_challenges(PDO $pdo, int $userId, array $values, int $resultId): void {
    $defs = ww_challenge_definitions();
    $pdo->beginTransaction();
    try {
        ww_expire_challenges($pdo, $userId);
        $select = $pdo->prepare("SELECT * FROM ww_challenge_runs
            WHERE user_id = ? AND status = 'active' FOR UPDATE");
        $select->execute([$userId]);
        $runs = $select->fetchAll(PDO::FETCH_ASSOC);
        foreach ($runs as $run) {
            $id = (int)$run['challenge_id'];
            if (!isset($defs[$id])) continue;
            $def = $defs[$id];
            $value = (int)($values[$def['field']] ?? 999999);
            if ($value > $def['max']) continue;
            // فقط من يوم بدء التحدي إلى اليوم السابع؛ يحتسب يوم واحد مهما تكرر الحساب.
            $add = $pdo->prepare("INSERT IGNORE INTO ww_challenge_days (run_id, day_date, result_id)
                SELECT ?, CURDATE(), ? FROM DUAL
                WHERE CURDATE() BETWEEN ? AND DATE_ADD(?, INTERVAL 6 DAY)");
            $add->execute([(int)$run['id'], $resultId, $run['started_on'], $run['started_on']]);
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM ww_challenge_days WHERE run_id = ?');
            $cnt->execute([(int)$run['id']]);
            if ((int)$cnt->fetchColumn() >= 7) {
                $finish = $pdo->prepare("UPDATE ww_challenge_runs SET status='completed',
                    completed_on=CURDATE(), points_awarded=0 WHERE id=? AND status='active'");
                $finish->execute([(int)$run['id']]);
                if ($finish->rowCount() > 0) {
                    $notice = $pdo->prepare("INSERT INTO notifications
                      (user_id,title,message,is_read) VALUES (?,?,?,0)");
                    $notice->execute([$userId, 'أكملت تحديًا في WaterWise!',
                        'أحسنت! أكملت التحدي بنجاح خلال الأيام السبعة. تم تسجيله ضمن إنجازاتك.',]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
