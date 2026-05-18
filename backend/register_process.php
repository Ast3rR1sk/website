<?php
include __DIR__ . '/db_config.php';

// Keep errors logged but do not display them in responses (prevents corrupting JSON)
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json');

set_exception_handler(function($e) {
    error_log('Uncaught exception: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server exception: ' . $e->getMessage()]);
    exit;
});

register_shutdown_function(function() {
    $err = error_get_last();
    if ($err !== null) {
        // Only handle fatal errors — ignore warnings/notices to avoid corrupting valid responses
        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
        if (in_array($err['type'], $fatalTypes, true)) {
            error_log('Shutdown fatal error: ' . print_r($err, true));
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Fatal error: ' . ($err['message'] ?? 'unknown')]);
            exit;
        } else {
            // Non-fatal (warnings/notices) — just log them
            error_log('Shutdown non-fatal error ignored: ' . print_r($err, true));
        }
    }
});

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If DB connection failed, return JSON error so frontend can handle it
    if (isset($db_connect_error) || !$conn || ($conn instanceof mysqli && $conn->connect_error)) {
        $err = $db_connect_error ?? ($conn->connect_error ?? 'Unknown DB connection error');
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $err
        ]);
        exit;
    }
    $fname = trim($_POST['fname'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate input
    if (empty($fname) || empty($lname) || empty($email) || empty($password) || empty($confirm_password)) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill in all fields'
        ]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email format'
        ]);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode([
            'success' => false,
            'message' => 'Password must be at least 6 characters long'
        ]);
        exit;
    }

    if ($password !== $confirm_password) {
        echo json_encode([
            'success' => false,
            'message' => 'Passwords do not match'
        ]);
        exit;
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT OwnerID FROM tblowner WHERE Email = ?");
    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $conn->error
        ]);
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Email already registered'
        ]);
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Hash password
    $password_hash = password_hash($password, PASSWORD_BCRYPT);

    // Insert new owner
    $stmt = $conn->prepare("INSERT INTO tblowner (Email, Fname, Lname, Password) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $conn->error
        ]);
        exit;
    }

    $stmt->bind_param("ssss", $email, $fname, $lname, $password_hash);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful! Please log in.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Registration failed: ' . $stmt->error
        ]);
    }

    $stmt->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$conn->close();
?>
