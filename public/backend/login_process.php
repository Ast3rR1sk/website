<?php

/**
 * login_process.php
 *
 * Handles form POST requests for traditional session-based login.
 *
 * Flow summary:
 * 1. Accepts `email` and `password` via POST.
 * 2. Searches multiple role tables (admin/officer/owner).
 * 3. Verifies password using `password_verify` and sets PHP session.
 * 4. Optionally sets a "remember me" cookie.
 *
 * Returns JSON with `success`, `message` and optional `redirect`.
 */

session_start();
header('Content-Type: application/json');

require __DIR__ . '/db_config.php'; // provides $pdo (PDO)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

if (!$email || !$password) {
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

/* -----------------------------------------------------------
   ROLE DEFINITIONS
----------------------------------------------------------- */
$roles = [
    [
        'table' => 'tbladmin',
        'id' => 'AdminID',
        'redirect' => '../frontend/admin.html',
        'role' => 'admin',
        'extra' => false
    ],
    [
        'table' => 'tblofficer',
        'id' => 'OfficerID',
        'redirect' => '../backend/officer.php',
        'role' => 'officer',
        'extra' => true // has MustResetPassword
    ],
    [
        'table' => 'tblowner',
        'id' => 'OwnerID',
        'redirect' => '../backend/owner_bikes.php',
        'role' => 'owner',
        'extra' => false
    ]
];

$user = null;
$role = null;
$redirect = null;

/* -----------------------------------------------------------
   TRY EACH ROLE TABLE
----------------------------------------------------------- */
foreach ($roles as $r) {

    if ($r['extra']) {
        $sql = "SELECT {$r['id']} AS id, Fname, Lname, Password, MustResetPassword AS must_reset 
                FROM {$r['table']} WHERE Email = ?";
    } else {
        $sql = "SELECT {$r['id']} AS id, Fname, Lname, Password 
                FROM {$r['table']} WHERE Email = ?";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $result = $stmt->fetch();

    if ($result) {
        $user = $result;
        $user['must_reset'] = $result['must_reset'] ?? false;
        $role = $r['role'];
        $redirect = $r['redirect'];
        break;
    }
}

/* -----------------------------------------------------------
   USER NOT FOUND
----------------------------------------------------------- */
if (!$user) {
    echo json_encode([
        'success' => false,
        'message' => 'Email not found. Please register first.'
    ]);
    exit;
}

/* -----------------------------------------------------------
   PASSWORD CHECK
----------------------------------------------------------- */
if (!password_verify($password, $user['Password'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid password'
    ]);
    exit;
}

/* -----------------------------------------------------------
   OFFICER MUST RESET PASSWORD
----------------------------------------------------------- */
if ($role === 'officer' && $user['must_reset']) {
    $redirect = '../backend/officer_reset_password.php';
}

/* -----------------------------------------------------------
   SET SESSION
----------------------------------------------------------- */
$_SESSION['user_type'] = $role;
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['Fname'] . ' ' . $user['Lname'];
$_SESSION['email'] = $email;

/* -----------------------------------------------------------
   REMEMBER ME COOKIE
----------------------------------------------------------- */
if ($remember) {
    setcookie('remember_email', $email, time() + (30 * 24 * 60 * 60), '/');
}

/* -----------------------------------------------------------
   SUCCESS
----------------------------------------------------------- */
echo json_encode([
    'success' => true,
    'message' => 'Login successful!',
    'redirect' => $redirect
]);
exit;
