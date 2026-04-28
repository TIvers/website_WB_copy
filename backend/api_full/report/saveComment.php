<?php
header('Content-Type: application/json');
include 'cors.php'; 
require_once 'db.php'; 

try {
    $pdo = getDbConnection();


    $data = json_decode(file_get_contents('php://input'), true);


    if (!isset($data['id']) || !isset($data['comment']) || !isset($data['modified_payment'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    $id = $data['id'];
    $comment = $data['comment'];
    $modifiedPayment = $data['modified_payment'] !== "" ? $data['modified_payment'] : null;

  
    $updateStmt = $pdo->prepare('UPDATE steps SET comment = :comment, modified_payment = :modified_payment WHERE id = :id');
    $updateStmt->bindParam(':comment', $comment, PDO::PARAM_STR);
    $updateStmt->bindParam(':modified_payment', $modifiedPayment, PDO::PARAM_NULL | PDO::PARAM_STR);
    $updateStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $updateStmt->execute();

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
