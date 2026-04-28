<?php
require_once 'db.php';
require_once 'cors.php';
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents("php://input"), true);
    $id_usertg = $input['id_usertg'] ?? null;

    if (!$id_usertg) {
        echo json_encode(['success' => false, 'message' => 'id_usertg required']);
        exit;
    }

    $pdo = getDbConnection();


    $stmt = $pdo->prepare("SELECT status FROM users WHERE id_userTG = ?");
    $stmt->execute([$id_usertg]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['status'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Нет доступа']);
        exit;
    }


    $managers = $pdo->query("SELECT id, manager_id, manager_username, balance FROM managers")->fetchAll(PDO::FETCH_ASSOC);

    $result = [];

    foreach ($managers as $manager) {
        $manager_id = $manager['manager_id'];
        $id = $manager['id'];
        $manager_username = $manager['manager_username'];
        $balance = floatval($manager['balance']);


        $products = $pdo->prepare("SELECT id, market_price, your_price FROM products WHERE tg_nick_manager = ?");
        $products->execute([$manager_username]);
        $products = $products->fetchAll(PDO::FETCH_ASSOC);

        $sum = 0;
        $request = 0;

        foreach ($products as $product) {
            $product_id = $product['id'];

            $steps = $pdo->prepare("SELECT modified_payment FROM steps WHERE id_product = ? AND (status = 1 OR status = 2)");
            $steps->execute([$product_id]);
            $steps = $steps->fetchAll(PDO::FETCH_ASSOC);

            foreach ($steps as $step) {
                $request++;
                $modified_payment = $step['modified_payment'];
                if ($modified_payment !== null && $modified_payment !== '') {
                    $sum -= floatval($modified_payment);
                } else {

                    $sum -= floatval($product['market_price']) - floatval($product['your_price']);
                }
            }
        }

        $amount = $sum;

        $result[] = [
            'id' => $id,
            'manager_id' => $manager_id,
            'manager_username' => $manager_username,
            'amount' => $amount,
            'request' => $request,
            'balance' => $balance 
        ];
    }

    echo json_encode(['success' => true, 'data' => $result]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
