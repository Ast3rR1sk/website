<?php

/**
 * add_updates.php
 *
 * Endpoint to append an update/comment to a report. Expects POST with
 * `reportID`, `message` and author context. Returns JSON success/error.
 */

session_start();
require 'db.php';

if ($_SESSION['user_type'] !== 'officer') {
    echo json_encode(["success" => false, "message" => "Not authorised"]);
    exit;
}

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
