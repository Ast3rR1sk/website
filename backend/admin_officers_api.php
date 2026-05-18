<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please log in as an administrator.'
    ]);
    exit;
}

include __DIR__ . '/db_config.php';
$admin_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $conn->prepare('SELECT OfficerID, Email, Fname, Lname, MustResetPassword FROM tblofficer WHERE AdminID = ? ORDER BY Fname, Lname');
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param('i', $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $officers = [];
    while ($row = $result->fetch_assoc()) {
        $row['MustResetPassword'] = (bool)$row['MustResetPassword'];
        $officers[] = $row;
    }

    echo json_encode(['success' => true, 'officers' => $officers]);
    $stmt->close();
    $conn->close();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_officer') {
        $email = trim($_POST['email'] ?? '');
        $fname = trim($_POST['fname'] ?? '');
        $lname = trim($_POST['lname'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($fname) || empty($lname) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
            exit;
        }

        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long.']);
            exit;
        }

        $stmt = $conn->prepare('SELECT OfficerID FROM tblofficer WHERE Email = ?');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'An officer with that email already exists.']);
                $stmt->close();
                $conn->close();
                exit;
            }
            $stmt->close();
        }

        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        $must_reset = 1;

        $queries = [
            [
                'sql' => 'INSERT INTO tblofficer (AdminID, Email, Fname, Lname, Password, MustResetPassword) VALUES (?, ?, ?, ?, ?, ?)',
                'types' => 'issssi',
                'params' => [$admin_id, $email, $fname, $lname, $password_hash, $must_reset]
            ]
        ];

        $auditResult = db_transactional_queries($conn, $queries, [
            'actor_type' => 'admin',
            'actor_id' => $admin_id,
            'action_type' => 'create_officer',
            'action_description' => "Created officer account for $email",
            'affected_table' => 'tblofficer',
            'affected_record_id' => 0
        ]);

        if ($auditResult['success']) {
            echo json_encode(['success' => true, 'message' => 'Officer account created successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create officer account: ' . ($auditResult['error'] ?? 'Unknown error')]);
        }

        $conn->close();
        exit;
    }

    if ($action === 'delete_officer') {
        $officer_id = intval($_POST['officer_id'] ?? 0);
        if ($officer_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid officer ID.']);
            exit;
        }

        $queries = [
            [
                'sql' => 'DELETE FROM tblofficer WHERE OfficerID = ? AND AdminID = ?',
                'types' => 'ii',
                'params' => [$officer_id, $admin_id]
            ]
        ];

        $auditResult = db_transactional_queries($conn, $queries, [
            'actor_type' => 'admin',
            'actor_id' => $admin_id,
            'action_type' => 'delete_officer',
            'action_description' => "Deleted officer account ID $officer_id",
            'affected_table' => 'tblofficer',
            'affected_record_id' => $officer_id
        ]);

        if ($auditResult['success']) {
            if (isset($auditResult['affected_rows']) && $auditResult['affected_rows'] > 0) {
                echo json_encode(['success' => true, 'message' => 'Officer account deleted successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Officer account not found or not managed by this admin.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete officer account: ' . ($auditResult['error'] ?? 'Unknown error')]);
        }

        $conn->close();
        exit;
    }
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
$conn->close();
exit;
