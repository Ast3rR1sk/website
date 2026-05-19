<?php
session_start();
header("Content-Type: application/json");

require __DIR__ . "/db_config.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    echo json_encode(["success" => false, "message" => "Not authorised"]);
    exit;
}

$ownerID = $_SESSION['user_id'];

/* -----------------------------------------------------------
   GET — Load current user details
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $stmt = $pdo->prepare("SELECT Fname, Lname, Email FROM tblowner WHERE OwnerID = ?");
    $stmt->execute([$ownerID]);
    $user = $stmt->fetch();

    echo json_encode([
        "success" => true,
        "user" => $user
    ]);
    exit;
}

/* -----------------------------------------------------------
   POST — Update user details
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fname = trim($_POST['fname'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$fname || !$lname || !$email) {
        echo json_encode(["success" => false, "message" => "All fields except password are required"]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["success" => false, "message" => "Invalid email format"]);
        exit;
    }

    // Check if email already exists for another user
    $stmt = $pdo->prepare("SELECT OwnerID FROM tblowner WHERE Email = ? AND OwnerID != ?");
    $stmt->execute([$email, $ownerID]);

    if ($stmt->fetch()) {
        echo json_encode(["success" => false, "message" => "Email already in use"]);
        exit;
    }

    // Build update query
    if ($password !== "") {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("
            UPDATE tblowner 
            SET Fname = ?, Lname = ?, Email = ?, Password = ?
            WHERE OwnerID = ?
        ");

        $stmt->execute([$fname, $lname, $email, $passwordHash, $ownerID]);

    } else {
        $stmt = $pdo->prepare("
            UPDATE tblowner 
            SET Fname = ?, Lname = ?, Email = ?
            WHERE OwnerID = ?
        ");

        $stmt->execute([$fname, $lname, $email, $ownerID]);
    }

    echo json_encode(["success" => true, "message" => "Profile updated successfully"]);
    exit;
}

/* -----------------------------------------------------------
   INVALID METHOD
----------------------------------------------------------- */
echo json_encode(["success" => false, "message" => "Method not allowed"]);
exit;
