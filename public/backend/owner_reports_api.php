<?php

/**
 * owner_reports_api.php
 *
 * Returns JSON list of reports belonging to the authenticated owner.
 */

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
