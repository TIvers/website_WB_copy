<?php
require_once 'db.php';
require_once 'cors.php';
header('Content-Type: application/json');


function generateReferralId($pdo) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $length = 6;
    do {
        $referral_id = '';
        for ($i = 0; $i < $length; $i++) {
            $referral_id .= $characters[random_int(0, strlen($characters) - 1)];
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referral_id = ?");
        $stmt->execute([$referral_id]);
        $exists = $stmt->fetchColumn() > 0;
    } while ($exists);
    return $referral_id;
}

try {
    $pdo = getDbConnection();
    $data = json_decode(file_get_contents('php://input'), true);
    $id_usertg = $data['id_usertg'] ?? null;
    if (!$id_usertg) {
        echo json_encode(['success' => false, 'message' => 'Не указан id_usertg']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT referral_id FROM users WHERE id_usertg = ?");
    $stmt->execute([$id_usertg]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $referral_id = $row['referral_id'] ?? null;

    if ($referral_id) {
        echo json_encode(['success' => true, 'referral_id' => $referral_id]);
        exit;
    }


    $referral_id = generateReferralId($pdo);
    $update = $pdo->prepare("UPDATE users SET referral_id = ? WHERE id_usertg = ?");
    $update->execute([$referral_id, $id_usertg]);

    echo json_encode(['success' => true, 'referral_id' => $referral_id]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
