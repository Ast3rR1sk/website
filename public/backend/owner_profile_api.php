<?php

/**
 * owner_profile_api.php
 *
 * API endpoint for retrieving and updating owner profile information.
 * Responds with JSON and expects authenticated requests from the owner frontend.
 */

require __DIR__ . '/auth.php';
require_api_role('owner');

header("Content-Type: application/json");

require __DIR__ . "/db_config.php";

$ownerID = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT Fname, Lname, Email, ProfileImage FROM tblowner WHERE OwnerID = ?");
    $stmt->execute([$ownerID]);
    $user = $stmt->fetch();

    if ($user['ProfileImage']) {
        $user['ProfileImage'] = "data:image/jpeg;base64," . base64_encode($user['ProfileImage']);
    }

    echo json_encode(["success" => true, "user" => $user]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);

    $stmt = $pdo->prepare("UPDATE tblowner SET Fname=?, Lname=?, Email=? WHERE OwnerID=?");
    $stmt->execute([$fname, $lname, $email, $ownerID]);

    echo json_encode(["success" => true, "message" => "Profile updated"]);
    exit;
}
