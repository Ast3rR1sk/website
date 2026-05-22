<?php

/**
 * register_process.php
 *
 * Handles owner registration via POST requests. Validates input,
 * hashes passwords and inserts a new owner record into `tblowner`.
 * Returns JSON success/error responses for the frontend.
 */

require __DIR__ . '/db_config.php'; // provides $pdo
require_once __DIR__ . '/db_handler.php'; // helper functions (e.g. db_email_exists)

// Keep errors logged but not displayed
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json');

// Global exception handler
set_exception_handler(function ($e) {
    error_log('Uncaught exception: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server exception: ' . $e->getMessage()]);
    exit;
});

// Fatal error handler
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err !== null) {
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
        if (in_array($err['type'], $fatal, true)) {
            error_log('Shutdown fatal error: ' . print_r($err, true));
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Fatal error: ' . ($err['message'] ?? 'unknown')]);
            exit;
        }
        error_log('Shutdown non-fatal error ignored: ' . print_r($err, true));
    }
});

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate DB connection
    if (!isset($pdo) || !$pdo) {
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed'
        ]);
        exit;
    }

    // Collect input
    $fname = trim($_POST['fname'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate input
    if (!$fname || !$lname || !$email || !$password || !$confirm_password) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
        exit;
    }

    if ($password !== $confirm_password) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
        exit;
    }

    // Check if email already exists (centralized helper)
    if (db_email_exists($pdo, $email, 'tblowner')) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        exit;
    }

    // Hash password
    $password_hash = password_hash($password, PASSWORD_BCRYPT);

    // Insert new owner
    $stmt = $pdo->prepare("
        INSERT INTO tblowner (Email, Fname, Lname, Password)
        VALUES (?, ?, ?, ?)
    ");

    $success = $stmt->execute([$email, $fname, $lname, $password_hash]);

    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful! Please log in.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Registration failed: ' . implode(' | ', $stmt->errorInfo())
        ]);
    }

    exit;
}

// Invalid method
echo json_encode([
    'success' => false,
    'message' => 'Invalid request method'
]);
