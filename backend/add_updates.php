<?php
session_start();
require 'db.php';

if ($_SESSION['user_type'] !== 'officer') {
    echo json_encode(["success" => false, "message" => "Not authorised"]);
    exit;
}

$reportID = $_POST['reportID'];
$title = $_POST['title'];
$desc = $_POST['desc'];
$officerID = $_SESSION['officer_id'];

$stmt = $pdo->prepare("
    INSERT INTO tblUpdate (UpdateTitle, UpdateDesc, ReportID, OfficerID)
    VALUES (?, ?, ?, ?)
");
$stmt->execute([$title, $desc, $reportID, $officerID]);

echo json_encode(["success" => true]);
