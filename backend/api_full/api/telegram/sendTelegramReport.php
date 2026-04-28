<?php
require_once 'db.php'; // Подключение к базе данных

function sendTelegramMessage($chatId, $message) {
    $botToken = "***";
    $apiUrl = "https://api.telegram.org/bot$botToken/sendMessage";

    $postFields = [
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    return $response;
}

try {

    if (!isset($_GET['chat_id'])) {
        throw new Exception('chat_id обязателен');
    }
    $chatId = $_GET['chat_id'];


    $pdo = getDbConnection();


    $stmt = $pdo->query('SELECT COUNT(*) AS user_count FROM users');
    $userCount = $stmt->fetch(PDO::FETCH_ASSOC)['user_count'];


    $stmt = $pdo->query("SELECT COUNT(*) AS review_count FROM steps WHERE step = 'Завершено'");
    $reviewCount = $stmt->fetch(PDO::FETCH_ASSOC)['review_count'];


    $stmt = $pdo->query("SELECT COUNT(*) AS paid_count FROM steps WHERE paid = true");
    $paidCount = $stmt->fetch(PDO::FETCH_ASSOC)['paid_count'];


    $stmt = $pdo->query("SELECT COUNT(*) AS unpaid_count FROM steps WHERE verified = true AND paid = false"); 
    $unpaidCount = $stmt->fetch(PDO::FETCH_ASSOC)['unpaid_count'];


    $message = "Пользователи: $userCount\n";
    $message .= "Отзывов: $reviewCount\n";
    $message .= "Выплаченные заказы: $paidCount\n";
    $message .= "Невыплаченные заказы: $unpaidCount\n";


    sendTelegramMessage($chatId, $message);

    echo json_encode(['success' => true, 'message' => 'Сообщение отправлено']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

?>
