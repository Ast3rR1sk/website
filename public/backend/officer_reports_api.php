<?php

/**
 * officer_reports_api.php
 *
 * API endpoint returning a JSON list of reports for officers.
 * Requires an authenticated `officer` session.
 */

session_start();
header("Content-Type: application/json");

require __DIR__ . "/db_config.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'officer') {
    echo json_encode(["success" => false, "message" => "Not authorised"]);
    exit;
}

$sql = "
    SELECT 
        r.ReportID,
        r.ReportDate,
        r.ReportLatitude,
        r.ReportLongitude,
        r.Description,
        b.Brand,
        b.Model,
        CONCAT(o.Fname, ' ', o.Lname) AS OwnerName
    FROM tblreport r
    JOIN tblbike b ON r.BikeID = b.BikeID
    JOIN tblowner o ON b.OwnerID = o.OwnerID
    ORDER BY r.ReportDate DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "success" => true,
    "reports" => $reports
]);
