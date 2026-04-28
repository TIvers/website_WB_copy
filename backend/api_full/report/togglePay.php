<?php

header('Content-Type: application/json');
include 'cors.php';
require_once 'db.php';


function sendTelegramMessageWithReceipt($chatId, $imagePath) {
    $botToken = '';
    $apiUrl = '';
    $fullImagePath = '';
    $caption = '';

    $postFields = [
        'chat_id' => $chatId,
        'caption' => $caption,
        'parse_mode' => 'HTML',
        'photo' => new CURLFile($fullImagePath)
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

    $botToken = '';
    $apiUrl = '';
    $referralApiUrl = '';
    $postData = '';
    $referral_id = '';
    $message1 = '';
    $postFields1 = [];
    $inviteLink = '';
    $message2 = '';
    $postFields2 = [];
}

function sendTelegramRequest($url, $fields) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

function sendAdminNotification($message) {
    $botToken = '';
    $apiUrl = '';
    $adminChatId = '';
    $postFields = [];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($ch);
    curl_close($ch);
}


try {

    $pdo = getDbConnection();
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['id'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    $id = $data['id'];


    $imagePath = null;
    if (isset($data['receipt'])) {
        $imageDirectory = '../api/uploads/';
        if (!is_dir($imageDirectory)) {
            mkdir($imageDirectory, 0755, true);
        }
        $imageData = $data['receipt'];
        $imageName = uniqid() . '.png';
        $imagePath = $imageDirectory . $imageName;
        $imageData = str_replace('data:image/png;base64,', '', $imageData);
        $imageData = base64_decode($imageData);
        if (!file_put_contents($imagePath, $imageData)) {
            echo json_encode(['success' => false, 'error' => 'Failed to save image']);
            exit;
        }
        $imagePath = 'uploads/' . $imageName;
    }


    $stmt = $pdo->prepare('SELECT paid, status, receipt_image FROM steps WHERE id = :id');
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentPaid = $row['paid'];
    $currentStatus = $row['status'];
    $currentReceiptImage = $row['receipt_image'];


    if ($currentStatus != 1 && $currentStatus != 2 && $currentStatus != 3) {
        echo json_encode(['success' => false, 'error' => 'Invalid status']);
        exit;
    }


    $newPaid = !$currentPaid;


    $receiptTimestamp = $newPaid ? date('Y-m-d H:i:s') : null;

    $newStatus = $newPaid ? 3 : 2;
    if ($newPaid) {
        $updateStmt = $pdo->prepare('UPDATE steps SET paid = :paid, receipt_image = :receipt_image, status = :status, receipt_timestamp = :receipt_timestamp WHERE id = :id');
        $updateStmt->bindParam(':receipt_image', $imagePath, PDO::PARAM_STR);
        $updateStmt->bindParam(':receipt_timestamp', $receiptTimestamp, PDO::PARAM_STR);
    } else {
        $updateStmt = $pdo->prepare('UPDATE steps SET paid = :paid, receipt_image = NULL, status = :status, receipt_timestamp = NULL WHERE id = :id');
        if ($currentReceiptImage && file_exists('../api/' . $currentReceiptImage)) {
            unlink('../api/' . $currentReceiptImage);
        }
        if ($imagePath) {
            $fullImagePath = '';
            if ($fullImagePath && file_exists($fullImagePath)) {
                unlink($fullImagePath);
            }
        }
    }
    $updateStmt->bindParam(':paid', $newPaid, PDO::PARAM_BOOL);
    $updateStmt->bindParam(':status', $newStatus, PDO::PARAM_INT);
    $updateStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $updateStmt->execute();


    $stmt = $pdo->prepare('SELECT id_usertg, id_product FROM steps WHERE id = :id');
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $userStep = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($userStep) {
        $chatId = $userStep['id_usertg'];
        $id_product = $userStep['id_product'];

        $stmt = $pdo->prepare('SELECT tg_nick_manager, market_price, your_price FROM products WHERE id = :id_product');
        $stmt->bindParam(':id_product', $id_product, PDO::PARAM_INT);
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare('SELECT modified_payment FROM steps WHERE id = :id');
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $stepData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product && !empty($product['tg_nick_manager'])) {
            $manager_username = $product['tg_nick_manager'];
            $stmt = $pdo->prepare('SELECT manager_id, balance FROM managers WHERE manager_username = :manager_username');
            $stmt->bindParam(':manager_username', $manager_username, PDO::PARAM_STR);
            $stmt->execute();
            $manager = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($manager) {
                $manager_id = $manager['manager_id'];
                $balance = $manager['balance'];
                $sum = $stepData['modified_payment'];
                if ($sum === null) {
                    $sum = $product['market_price'] - $product['your_price'];
                }
                if ($newPaid) {
                    $new_balance = $balance - $sum;
                } else {
                    $new_balance = $balance + $sum;
                }
                $stmt = $pdo->prepare('UPDATE managers SET balance = ? WHERE manager_id = ?');
                $stmt->execute([$new_balance, $manager_id]);
            }
        }

        if ($newPaid) {
            sendTelegramMessageWithReceipt($chatId, $imagePath);
            sendTelegramInvitationMessage($chatId, $chatId);
        }
    }


    if ($currentPaid && !$newPaid) {
        sendAdminNotification("");
    }

    echo json_encode(['success' => true, 'paid' => $newPaid]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>