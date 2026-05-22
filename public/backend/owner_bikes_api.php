<?php

/**
 * owner_bikes_api.php
 *
 * API for managing an owner's bikes: list, add, update, delete.
 * Accepts JSON or form input and returns JSON responses.
 */

session_start();
header('Content-Type: application/json');

require __DIR__ . '/db_config.php'; // now provides $pdo (PDO)

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please log in as an owner.'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

/* -----------------------------------------------------------
   GET: Fetch all bikes for this owner
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $stmt = $pdo->prepare("
        SELECT *
        FROM tblbike
        WHERE OwnerID = ?
        ORDER BY DateRegistered DESC
    ");

    $stmt->execute([$user_id]);
    $bikes = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'bikes' => $bikes
    ]);
    exit;
}

/* -----------------------------------------------------------
   POST: Register a new bike
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mpn        = trim($_POST['mpn'] ?? '');
    $brand      = trim($_POST['brand'] ?? '');
    $model      = trim($_POST['model'] ?? '');
    $type       = trim($_POST['type'] ?? '');
    $wheel_size = trim($_POST['wheel_size'] ?? '');
    $colour     = trim($_POST['colour'] ?? '');
    $no_gears   = trim($_POST['no_gears'] ?? '');
    $brake_type = trim($_POST['brake_type'] ?? '');
    $suspension = trim($_POST['suspension'] ?? '');
    $gender     = trim($_POST['gender'] ?? '');
    $age_group  = trim($_POST['age_group'] ?? '');

    if (!$brand || !$model || !$type) {
        echo json_encode([
            'success' => false,
            'message' => 'Brand, model, and type are required.'
        ]);
        exit;
    }

    $wheel_size_value = $wheel_size === '' ? null : $wheel_size;
    $no_gears_value   = $no_gears === '' ? null : $no_gears;

    try {
        $pdo->beginTransaction();

        /* -------------------------
           Insert bike
        ------------------------- */
        $stmt = $pdo->prepare("
            INSERT INTO tblbike 
            (DateRegistered, MPN, Brand, Model, Type, WheelSize, Colour, NoGears, BrakeType, Suspension, Gender, AgeGroup, OwnerID)
            VALUES (CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $mpn,
            $brand,
            $model,
            $type,
            $wheel_size_value,
            $colour,
            $no_gears_value,
            $brake_type,
            $suspension,
            $gender,
            $age_group,
            $user_id
        ]);

        $bike_id = $pdo->lastInsertId();

        /* -------------------------
           Insert uploaded images
        ------------------------- */
        if (!empty($_FILES['images']) && is_array($_FILES['images']['tmp_name'])) {

            $imgStmt = $pdo->prepare("
                INSERT INTO tblbikeimages (BikeID, Image)
                VALUES (?, ?)
            ");

            foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                    continue;
                }
                if (!is_uploaded_file($tmp)) {
                    continue;
                }

                $data = file_get_contents($tmp);
                if ($data === false) {
                    continue;
                }

                $imgStmt->execute([$bike_id, $data]);
            }
        }

        /* -------------------------
           Insert audit log
        ------------------------- */
        $auditStmt = $pdo->prepare("
            INSERT INTO tblauditlog 
            (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID)
            VALUES (?, NULL, NULL, ?, ?, ?, ?)
        ");

        $auditStmt->execute([
            $user_id,
            'register_bike',
            "Registered new bike: $brand $model",
            'tblbike',
            $bike_id
        ]);

        $pdo->commit();

        echo json_encode(['success' => true, 'message' => 'Bike registered successfully.']);
        exit;

    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('Owner bikes API error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

/* -----------------------------------------------------------
   INVALID METHOD
----------------------------------------------------------- */
http_response_code(405);
echo json_encode([
    'success' => false,
    'message' => 'Method not allowed'
]);
exit;
