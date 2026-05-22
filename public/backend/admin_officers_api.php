<?php

/**
 * admin_officers_api.php
 *
 * API for administrators to manage officer accounts and view officers.
 * Provides GET (list) and POST (add/delete) actions and returns JSON.
 */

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

require __DIR__ . '/db_config.php'; // now provides $pdo (PDO)
$admin_id = $_SESSION['user_id'];

/* -----------------------------------------------------------
   GET: Fetch all officers for this admin
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $stmt = $pdo->prepare("
        SELECT OfficerID, Email, Fname, Lname, MustResetPassword
        FROM tblofficer
        WHERE AdminID = ?
        ORDER BY Fname, Lname
    ");

    $stmt->execute([$admin_id]);
    $officers = $stmt->fetchAll();

    // Convert MustResetPassword to boolean
    foreach ($officers as &$o) {
        $o['MustResetPassword'] = (bool)$o['MustResetPassword'];
    }

    echo json_encode(['success' => true, 'officers' => $officers]);
    exit;
}

/* -----------------------------------------------------------
   POST: Add or delete officer
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    /* -------------------------
       ADD OFFICER
    ------------------------- */
    if ($action === 'add_officer') {

        $email = trim($_POST['email'] ?? '');
        $fname = trim($_POST['fname'] ?? '');
        $lname = trim($_POST['lname'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$fname || !$lname || !$password) {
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

        // Check if officer already exists
        $stmt = $pdo->prepare("SELECT OfficerID FROM tblofficer WHERE Email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'An officer with that email already exists.']);
            exit;
        }

        // Insert officer
        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("
            INSERT INTO tblofficer (AdminID, Email, Fname, Lname, Password, MustResetPassword)
            VALUES (?, ?, ?, ?, ?, 1)
        ");

        $stmt->execute([$admin_id, $email, $fname, $lname, $password_hash]);

        echo json_encode(['success' => true, 'message' => 'Officer account created successfully.']);
        exit;
    }

    /* -------------------------
       DELETE OFFICER
    ------------------------- */
    if ($action === 'delete_officer') {

        $officer_id = intval($_POST['officer_id'] ?? 0);

        if ($officer_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid officer ID.']);
            exit;
        }

        $stmt = $pdo->prepare("
            DELETE FROM tblofficer
            WHERE OfficerID = ? AND AdminID = ?
        ");

        $stmt->execute([$officer_id, $admin_id]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Officer account deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Officer not found or not managed by this admin.']);
        }

        exit;
    }
}

/* -----------------------------------------------------------
   INVALID METHOD
----------------------------------------------------------- */
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
exit;
