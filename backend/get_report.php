<?php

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
