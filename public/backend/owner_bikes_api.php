<?php

/**
 * owner_bikes_api.php
 *
 * API for managing an owner's bikes: list, add, update, delete.
<?php

/**
 * owner_bikes_api.php
 *
 * API for managing an owner's bikes: list, add, update, delete.
 * Accepts JSON or form input and returns JSON responses.
 */

require __DIR__ . '/auth.php';
require_api_role('owner');

header('Content-Type: application/json');

require __DIR__ . '/db_config.php'; // now provides $pdo (PDO)

$user_id = $_SESSION['user_id'];

/* -----------------------------------------------------------
   GET: Fetch all bikes for this owner or a single bike
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // If a single bike id is requested, return that bike
    if (isset($_GET['bike_id'])) {
        $bike_id = intval($_GET['bike_id']);
        $stmt = $pdo->prepare("SELECT * FROM tblbike WHERE BikeID = ? AND OwnerID = ? LIMIT 1");
        $stmt->execute([$bike_id, $user_id]);
        $bike = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$bike) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Bike not found']);
            exit;
        }

        // Fetch associated images (return ImageID list)
        $imgStmt = $pdo->prepare("SELECT ImageID FROM tblbikeimages WHERE BikeID = ? ORDER BY ImageID ASC");
        $imgStmt->execute([$bike_id]);
        $images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

        echo json_encode(['success' => true, 'bike' => $bike, 'images' => $images]);
        exit;
    }

    $stmt = $pdo->prepare("\n        SELECT *\n        FROM tblbike\n        WHERE OwnerID = ?\n        ORDER BY DateRegistered DESC\n    ");

    $stmt->execute([$user_id]);
    $bikes = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'bikes' => $bikes
    ]);
    exit;
}

/* -----------------------------------------------------------
   POST: Register a new bike or update an existing bike
   Use `action=update` and `bike_id` to update
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action     = trim($_POST['action'] ?? '');
    $bike_id    = isset($_POST['bike_id']) ? intval($_POST['bike_id']) : null;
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

    if ($action === 'update') {
        if (!$bike_id) {
            echo json_encode(['success' => false, 'message' => 'Missing bike id']);
            exit;
        }

        // Ensure owner owns the bike
        $ownerChk = $pdo->prepare("SELECT OwnerID FROM tblbike WHERE BikeID = ? LIMIT 1");
        $ownerChk->execute([$bike_id]);
        $row = $ownerChk->fetch();
        if (!$row || intval($row['OwnerID']) !== intval($user_id)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Not authorized to update this bike']);
            exit;
        }

        // Validate required fields
        if (!$brand || !$model || !$type) {
            echo json_encode(['success' => false, 'message' => 'Brand, model and type are required.']);
            exit;
        }

        // Check MPN uniqueness excluding this bike
        if ($mpn !== '') {
            $chk = $pdo->prepare("SELECT BikeID FROM tblbike WHERE LOWER(MPN) = LOWER(?) AND BikeID <> ? LIMIT 1");
            $chk->execute([$mpn, $bike_id]);
            if ($chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'A bike with that MPN already exists.']);
                exit;
            }
        }

        try {
            $pdo->beginTransaction();

            $update = $pdo->prepare("UPDATE tblbike SET MPN = ?, Brand = ?, Model = ?, Type = ?, WheelSize = ?, Colour = ?, NoGears = ?, BrakeType = ?, Suspension = ?, Gender = ?, AgeGroup = ? WHERE BikeID = ? AND OwnerID = ?");
            $update->execute([
                $mpn,
                $brand,
                $model,
                $type,
                $wheel_size !== '' ? $wheel_size : null,
                $colour,
                $no_gears !== '' ? intval($no_gears) : null,
                $brake_type,
                $suspension,
                $gender,
                $age_group,
                $bike_id,
                $user_id
            ]);

                // Append any uploaded images
                if (!empty($_FILES['images']) && is_array($_FILES['images']['tmp_name'])) {
                    $imgStmt = $pdo->prepare("INSERT INTO tblbikeimages (BikeID, Image) VALUES (?, ?)");
                    foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
                        if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                        if (!is_uploaded_file($tmp)) continue;
                        $data = file_get_contents($tmp);
                        if ($data === false) continue;
                        $imgStmt->execute([$bike_id, $data]);
                    }
                }

                // Remove images if requested (remove_image_ids[])
                if (!empty($_POST['remove_image_ids']) && is_array($_POST['remove_image_ids'])) {
                    $delStmt = $pdo->prepare("DELETE FROM tblbikeimages WHERE ImageID = ? AND BikeID = ?");
                    foreach ($_POST['remove_image_ids'] as $iid) {
                        $iid = intval($iid);
                        if ($iid <= 0) continue;
                        $delStmt->execute([$iid, $bike_id]);
                    }
                }

            // Audit log
            $auditStmt = $pdo->prepare("INSERT INTO tblauditlog (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID) VALUES (?, NULL, NULL, ?, ?, ?, ?)");
            $auditStmt->execute([
                $user_id,
                'update_bike',
                "Updated bike: $brand $model",
                'tblbike',
                $bike_id
            ]);

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Bike updated successfully.']);
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Owner bikes API update error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // --- fall through to create new bike (existing behavior) ---
    if (!$brand || !$model || !$type) {
        echo json_encode([
            'success' => false,
            'message' => 'Brand, model, and type are required.'
        ]);
        exit;
    }

    // If an MPN is provided, ensure it is not already used by another bike
    if ($mpn !== '') {
        $chk = $pdo->prepare("SELECT BikeID FROM tblbike WHERE LOWER(MPN) = LOWER(?) LIMIT 1");
        $chk->execute([$mpn]);
        if ($chk->fetch()) {
            echo json_encode([
                'success' => false,
                'message' => 'A bike with that MPN already exists.'
            ]);
            exit;
        }
    }

    $wheel_size_value = $wheel_size === '' ? null : $wheel_size;
    $no_gears_value   = $no_gears === '' ? null : $no_gears;

    try {
        $pdo->beginTransaction();

        /* -------------------------
           Insert bike
        ------------------------- */
        $stmt = $pdo->prepare("\n            INSERT INTO tblbike \n            (DateRegistered, MPN, Brand, Model, Type, WheelSize, Colour, NoGears, BrakeType, Suspension, Gender, AgeGroup, OwnerID)\n            VALUES (CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)\n        ");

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

            $imgStmt = $pdo->prepare("\n                INSERT INTO tblbikeimages (BikeID, Image)\n                VALUES (?, ?)\n            ");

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
        $auditStmt = $pdo->prepare("\n            INSERT INTO tblauditlog \n            (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID)\n            VALUES (?, NULL, NULL, ?, ?, ?, ?)\n        ");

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

/* -----------------------------------------------------------
   INVALID METHOD
----------------------------------------------------------- */
http_response_code(405);
echo json_encode([
    'success' => false,
    'message' => 'Method not allowed'
]);
exit;
