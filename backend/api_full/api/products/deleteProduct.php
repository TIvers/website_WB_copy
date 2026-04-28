<?php
header('Content-Type: application/json');
include 'cors.php';
include 'db.php'; 

$data = json_decode(file_get_contents('php://input'), true);
$productId = $data['productId'];
$id_usertg = $data['userId'];


$pdo = getDbConnection();
$userQuery = $pdo->prepare("SELECT * FROM users WHERE id_usertg = :id_usertg");
$userQuery->execute(['id_usertg' => $id_usertg]);
$user = $userQuery->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'error' => 'Пользователь не найден']);
    exit;
}

if ($user['status'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'У вас нет прав для изменения этого товара']);
    exit;
}


$pdo->beginTransaction();

try {

    $updateProductQuery = $pdo->prepare("UPDATE products SET expire = true, available_day = '{}' WHERE id = :productId");
    $updateProductQuery->execute(['productId' => $productId]);


    if ($updateProductQuery->rowCount() > 0) {

        $pdo->commit();
        echo json_encode(['success' => true]);
    } else {

        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Ошибка при обновлении товара']);
    }
} catch (Exception $e) {

    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => 'Ошибка при выполнении операции: ' . $e->getMessage()]);
}
?>