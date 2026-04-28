<?php
header('Content-Type: application/json');
require 'db.php';

try {
    $conn = getDbConnection();


    $sql = "SELECT username FROM users GROUP BY username HAVING COUNT(*) > 1";
    $stmt = $conn->query($sql);
    $duplicateUsernames = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $deletedUsers = [];
    foreach ($duplicateUsernames as $username) {

        $stmtUsers = $conn->prepare("SELECT id_usertg FROM users WHERE username = :username");
        $stmtUsers->bindParam(':username', $username, PDO::PARAM_STR);
        $stmtUsers->execute();
        $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as $user) {
            $id_usertg = $user['id_usertg'];

            if (empty($id_usertg)) {
                continue;
            }

            $stmtSteps = $conn->prepare("SELECT 1 FROM steps WHERE id_usertg = :id_usertg LIMIT 1");
            $stmtSteps->bindParam(':id_usertg', $id_usertg, PDO::PARAM_INT);
            $stmtSteps->execute();
            $hasSteps = $stmtSteps->fetchColumn();

            if (!$hasSteps) {

                $stmtDelete = $conn->prepare("DELETE FROM users WHERE id_usertg = :id_usertg");
                $stmtDelete->bindParam(':id_usertg', $id_usertg, PDO::PARAM_INT);
                $stmtDelete->execute();
                $deletedUsers[] = $id_usertg;
            }

        }
    }

    echo json_encode([
        "success" => true,
        "deletedUsers" => $deletedUsers,
        "message" => "Операция завершена"
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Ошибка: " . $e->getMessage()
    ]);
}
?>
