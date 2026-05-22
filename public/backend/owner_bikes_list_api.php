<?php

/**
 * owner_bikes_list_api.php
 *
 * Returns a JSON list of the current authenticated owner's bikes.
 * Used by frontend forms and dropdowns.
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
header("Content-Type: application/json");

require 'db_config.php';

if ($_SESSION['user_type'] !== 'owner') {
    echo json_encode(["success" => false, "message" => "Not authorised"]);
    exit;
}

$ownerID = $_SESSION['user_id'];


$stmt = $pdo->prepare("
    SELECT BikeID, Brand, Model
    FROM tblbike
    WHERE OwnerID = ?
    ORDER BY Brand ASC, Model ASC
");

$stmt->execute([$ownerID]);
$bikes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "success" => true,
    "bikes" => $bikes
]);
