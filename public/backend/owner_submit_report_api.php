<?php

/**
 * owner_submit_report_api.php
 *
 * API endpoint for owners to submit a new report for a bike.
 * Validates ownership and required fields, inserts a `tblreport` record
 * and returns JSON success/failure messages.
 */

session_start();
require __DIR__ . '/db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

$bike_id     = $_POST['bike_id'] ?? null;
$description = trim($_POST['description'] ?? '');
$lat         = $_POST['latitude'] ?? null;
$lng         = $_POST['longitude'] ?? null;

if (!$bike_id || !$description) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
    exit;
}

// Validate bike belongs to owner
$stmt = $pdo->prepare("SELECT BikeID FROM tblbike WHERE BikeID = ? AND OwnerID = ?");
$stmt->execute([$bike_id, $user_id]);

if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'This bike does not belong to your account']);
    exit;
}

// Insert report
$stmt = $pdo->prepare("
    INSERT INTO tblreport (ReportDate, BikeID, ReportLatitude, ReportLongitude, Status, Description)
    VALUES (NOW(), ?, ?, ?, ?, ?)
");

$stmt->execute([$bike_id, $lat, $lng, 'Submitted', $description]);

echo json_encode(['success' => true, 'message' => 'Report submitted successfully']);
