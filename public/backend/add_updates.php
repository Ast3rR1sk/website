<?php

/**
 * add_updates.php
 *
 * Endpoint to append an update/comment to a report. Expects POST with
 * `reportID`, `message` and author context. Returns JSON success/error.
 */

require __DIR__ . '/auth.php';
require_api_role('officer');

header('Content-Type: application/json');

require __DIR__ . '/db_config.php';

$reportID = $_POST['reportID'];
$title = $_POST['title'];
$desc = $_POST['desc'];
$officerID = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    INSERT INTO tblUpdate (UpdateTitle, UpdateDesc, ReportID, OfficerID)
    VALUES (?, ?, ?, ?)
");
$stmt->execute([$title, $desc, $reportID, $officerID]);

echo json_encode(["success" => true]);
