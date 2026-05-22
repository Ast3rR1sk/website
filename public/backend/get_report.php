<?php

/**
 * get_report.php
 *
 * Returns a single report record as JSON for a given `reportID` query parameter.
 * Expected: `GET /get_report.php?reportID=...`
 */

require 'db.php';

$reportID = $_GET['reportID'];

$stmt = $pdo->prepare("
    SELECT * FROM tblReport WHERE ReportID = ?
");
$stmt->execute([$reportID]);

echo json_encode([
    "success" => true,
    "report" => $stmt->fetch(PDO::FETCH_ASSOC)
]);
