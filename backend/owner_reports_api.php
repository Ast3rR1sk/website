<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
header("Content-Type: application/json");

require 'db_config.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    echo json_encode(["success" => false, "message" => "Not authorised"]);
    exit;
}

$ownerID = $_SESSION['user_id']; // FIXED

$stmt = $pdo->prepare("
    SELECT 
        r.ReportID,
        r.ReportDate,
        r.ReportLatitude,
        r.ReportLongitude,
        r.BikeID,
        b.Brand,
        b.Model
    FROM tblreport r
    JOIN tblbike b ON r.BikeID = b.BikeID
    WHERE b.ownerID = ?
    ORDER BY r.ReportDate DESC
");

$stmt->execute([$ownerID]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "success" => true,
    "reports" => $reports
]);
