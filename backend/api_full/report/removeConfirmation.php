<?php
header('Content-Type: application/json');
include 'cors.php';
require_once 'db.php';

try {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['id_usertg'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    $id_usertg = $data['id_usertg'];
    $pdo = getDbConnection();


    $stmt = $pdo->prepare('SELECT confirmation_image FROM users WHERE id_usertg = :id_usertg LIMIT 1');
    $stmt->bindParam(':id_usertg', $id_usertg, PDO::PARAM_STR);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }

    $imagePath = $user['confirmation_image'];


    if (!empty($imagePath)) {
        $parsed = $imagePath;
        $parsed = preg_replace('#^https?://[^/]+/#i', '', $parsed);
        $localPath = __DIR__ . '/../../' . ltrim($parsed, '/'); 
        if (file_exists($localPath) && is_file($localPath)) {
            @unlink($localPath);
        }
    }


    $stmt = $pdo->prepare('UPDATE users SET confirmation_image = NULL, confirmation = false WHERE id_usertg = :id_usertg');
    $stmt->bindParam(':id_usertg', $id_usertg, PDO::PARAM_STR);
    $stmt->execute();

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
