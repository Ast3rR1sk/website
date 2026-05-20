<?php

session_start();
header("Content-Type: application/json");

require __DIR__ . "/db_config.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    echo json_encode(["success" => false, "message" => "Not authorised"]);
    exit;
}

$ownerID = $_SESSION['user_id'];

$current = $_POST['current_password'] ?? '';
$new = $_POST['new_password'] ?? '';

$stmt = $pdo->prepare("SELECT Password FROM tblowner WHERE OwnerID=?");
$stmt->execute([$ownerID]);
$user = $stmt->fetch();

if (!password_verify($current, $user['Password'])) {
    echo json_encode(["success" => false, "message" => "Current password incorrect"]);
    exit;
}

$newHash = password_hash($new, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("UPDATE tblowner SET Password=? WHERE OwnerID=?");
$stmt->execute([$newHash, $ownerID]);

echo json_encode(["success" => true, "message" => "Password updated"]);
