<?php
include 'db.php';
include 'cors.php';
header('Content-Type: application/json');

function isAdmin($id_usertg, $pdo) {
    $stmt = $pdo->prepare("SELECT status FROM users WHERE id_usertg = ?");
    $stmt->execute([$id_usertg]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row && $row['status'] === 'admin';
}
try {
    $pdo = getDbConnection();
    $data = json_decode(file_get_contents('php://input'), true);
    $id_usertg = $data['id_usertg'] ?? null;
    $username = $data['username'] ?? null;

    if (!$id_usertg || !isAdmin($id_usertg, $pdo)) {
        echo json_encode(['status' => false, 'message' => 'Нет доступа']);
        exit;
    }

    if (!$username) {
        echo json_encode(['status' => false, 'message' => 'Не указан username']);
        exit;
    }


    $username = ltrim($username, '@');


    $stmt = $pdo->prepare("SELECT id_usertg FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['status' => false, 'message' => 'Пользователь не найден']);
        exit;
    }

    $id_usertg_target = $row['id_usertg'];


    $logDir = '/var/www/test_bot/logs/';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    $logFile = $logDir . 'referral_reset_user_' . $username . '_' . date('Ymd_His') . '.log';
    $stmtLog = $pdo->prepare("SELECT * FROM referrals WHERE id_usertg = ?");
    $stmtLog->execute([$id_usertg_target]);
    $referralBefore = $stmtLog->fetch(PDO::FETCH_ASSOC);
    file_put_contents($logFile, json_encode($referralBefore, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));


    $stmt = $pdo->prepare("UPDATE referrals SET score = 0, invited = 0 WHERE id_usertg = ?");
    $stmt->execute([$id_usertg_target]);


    $topUpdaterPath = dirname(__DIR__) . '/updater/top_updater.php';
    if (file_exists($topUpdaterPath)) {
        include_once $topUpdaterPath;
    }





    echo json_encode(['status' => true]);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => $e->getMessage()]);
}
?>
