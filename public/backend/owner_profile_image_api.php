<?php

/**
 * owner_profile_image_api.php
 *
 * Endpoint to upload and store an owner's profile image in the database.
 * Accepts multipart/form-data `image` and responds with JSON.
 */

session_start();
header("Content-Type: application/json");

require __DIR__ . "/db_config.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    echo json_encode(["success" => false, "message" => "Not authorised"]);
    exit;
}

$ownerID = $_SESSION['user_id'];

if (!isset($_FILES['image'])) {
    echo json_encode(["success" => false, "message" => "No image uploaded"]);
    exit;
}

$file = $_FILES['image'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "Upload error"]);
    exit;
}

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($file['type'], $allowed)) {
    echo json_encode(["success" => false, "message" => "Invalid file type"]);
    exit;
}

$data = file_get_contents($file['tmp_name']);

$stmt = $pdo->prepare("UPDATE tblowner SET ProfileImage = ? WHERE OwnerID = ?");
$stmt->execute([$data, $ownerID]);

echo json_encode(["success" => true, "message" => "Profile picture updated"]);
