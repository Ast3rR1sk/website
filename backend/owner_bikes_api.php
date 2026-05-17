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
    $stmt = $conn->prepare('SELECT BikeID, DateRegistered, MPN, Brand, Model, Type, WheelSize, Colour, NoGears, BrakeType, Suspension, Gender, AgeGroup FROM tblBike WHERE OwnerID = ? ORDER BY DateRegistered DESC');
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

    $queries = [
        [
            'sql' => 'INSERT INTO tblBike (DateRegistered, MPN, Brand, Model, Type, WheelSize, Colour, NoGears, BrakeType, Suspension, Gender, AgeGroup, OwnerID) VALUES (CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'types' => 'ssssssssssis',
            'params' => [$mpn, $brand, $model, $type, $wheel_size_value, $colour, $no_gears_value, $brake_type, $suspension, $gender, $age_group, $owner_id]
        ]
    ];

    $auditResult = db_transactional_queries($conn, $queries, [
        'actor_type' => 'owner',
        'actor_id' => $owner_id,
        'action_type' => 'register_bike',
        'action_description' => "Registered new bike: $brand $model",
        'affected_table' => 'tblBike',
        'affected_record_id' => 0
    ]);

    if ($auditResult['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'Bike registered successfully.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . ($auditResult['error'] ?? 'Unable to register bike.')
        ]);
    }

    exit;
}

http_response_code(405);
echo json_encode([
    'success' => false,
    'message' => 'Method not allowed'
]);
exit;
?>