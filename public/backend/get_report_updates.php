<?php

/**
 * get_report_updates.php
 *
 * Returns updates/comments for a report as JSON. Expects `reportID`.
 */

require 'db.php';

$reportID = $_GET['reportID'];

$stmt = $pdo->prepare("
    SELECT u.UpdateID, u.UpdateTitle, u.UpdateDesc, u.Timestamp,
           o.Fname, o.Lname
    FROM tblUpdate u
    JOIN tblOfficer o ON u.OfficerID = o.OfficerID
    WHERE u.ReportID = ?
    ORDER BY u.Timestamp ASC
");
$stmt->execute([$reportID]);

echo json_encode([
    "success" => true,
    "updates" => $stmt->fetchAll(PDO::FETCH_ASSOC)
]);
