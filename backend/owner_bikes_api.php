<?php
session_start();
include __DIR__ . '/db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please log in as an owner.'
    ]);
    exit;
}

$owner_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bikes = [];
    $stmt = $conn->prepare('SELECT BikeID, DateRegistered, MPN, Brand, Model, Type, WheelSize, Colour, NoGears, BrakeType, Suspension, Gender, AgeGroup FROM tblbike WHERE OwnerID = ? ORDER BY DateRegistered DESC');
    if ($stmt) {
        $stmt->bind_param('i', $owner_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $bikes[] = $row;
        }
        $stmt->close();
    }

    echo json_encode([
        'success' => true,
        'bikes' => $bikes
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mpn = trim($_POST['mpn'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $wheel_size = trim($_POST['wheel_size'] ?? '');
    $colour = trim($_POST['colour'] ?? '');
    $no_gears = trim($_POST['no_gears'] ?? '');
    $brake_type = trim($_POST['brake_type'] ?? '');
    $suspension = trim($_POST['suspension'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $age_group = trim($_POST['age_group'] ?? '');

    if (empty($brand) || empty($model) || empty($type)) {
        echo json_encode([
            'success' => false,
            'message' => 'Brand, model, and type are required.'
        ]);
        exit;
    }

    $wheel_size_value = $wheel_size === '' ? null : $wheel_size;
    $no_gears_value = $no_gears === '' ? null : $no_gears;

    // Start transaction so bike + images + audit are atomic
    if (!$conn->begin_transaction()) {
        echo json_encode(['success' => false, 'message' => 'Failed to start DB transaction: ' . $conn->error]);
        exit;
    }

    try {
        $insertSql = 'INSERT INTO tblbike (DateRegistered, MPN, Brand, Model, Type, WheelSize, Colour, NoGears, BrakeType, Suspension, Gender, AgeGroup, OwnerID) VALUES (CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $conn->prepare($insertSql);
        if (!$stmt) {
            throw new RuntimeException('Prepare failed: ' . $conn->error);
        }

        // Bind as strings for simplicity; owner_id as integer at end
        if (!$stmt->bind_param('sssssssssssi', $mpn, $brand, $model, $type, $wheel_size_value, $colour, $no_gears_value, $brake_type, $suspension, $gender, $age_group, $owner_id)) {
            throw new RuntimeException('Bind failed: ' . $stmt->error);
        }

        if (!$stmt->execute()) {
            throw new RuntimeException('Execute failed: ' . $stmt->error);
        }

        $bike_id = $conn->insert_id;
        $stmt->close();

        // Handle uploaded images (optional)
        if (!empty($_FILES['images']) && is_array($_FILES['images']['tmp_name'])) {
            $files = $_FILES['images'];
            $count = count($files['tmp_name']);
            $imgStmt = $conn->prepare('INSERT INTO tblbikeimages (BikeID, Image) VALUES (?, ?)');
            if (!$imgStmt) {
                throw new RuntimeException('Prepare image insert failed: ' . $conn->error);
            }

            for ($i = 0; $i < $count; $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                $tmp = $files['tmp_name'][$i];
                if (!is_uploaded_file($tmp)) continue;
                $data = file_get_contents($tmp);
                if ($data === false) continue;
                // bind as string (blob)
                if (!$imgStmt->bind_param('is', $bike_id, $data)) {
                    throw new RuntimeException('Image bind failed: ' . $imgStmt->error);
                }
                if (!$imgStmt->execute()) {
                    throw new RuntimeException('Image execute failed: ' . $imgStmt->error);
                }
            }
            $imgStmt->close();
        }

        // Insert audit log
        $auditSql = 'INSERT INTO tblauditlog (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID) VALUES (?, ?, ?, ?, ?, ?, ?)';
        $auditStmt = $conn->prepare($auditSql);
        if (!$auditStmt) {
            throw new RuntimeException('Prepare audit failed: ' . $conn->error);
        }
        $adminNull = null;
        $officerNull = null;
        $actionType = 'register_bike';
        $actionDescription = "Registered new bike: $brand $model";
        $affectedTable = 'tblbike';
        if (!$auditStmt->bind_param('iiisssi', $owner_id, $adminNull, $officerNull, $actionType, $actionDescription, $affectedTable, $bike_id)) {
            throw new RuntimeException('Audit bind failed: ' . $auditStmt->error);
        }
        if (!$auditStmt->execute()) {
            throw new RuntimeException('Audit execute failed: ' . $auditStmt->error);
        }
        $auditStmt->close();

        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Bike registered successfully.']);
        exit;
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('Owner bikes API error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

http_response_code(405);
echo json_encode([
    'success' => false,
    'message' => 'Method not allowed'
]);
exit;
?>