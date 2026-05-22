<?php

/**
 * login_jwt.php
 *
 * Handles login and issues JWT access + refresh tokens. Stores refresh
 * tokens in the database and returns JSON containing both tokens.
 */

header('Content-Type: application/json');
session_start();

require __DIR__ . '/db_config.php';   // provides $pdo (PDO)
require __DIR__ . '/jwt_handler.php'; // unchanged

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

/* -----------------------------------------------------------
   VALIDATION
----------------------------------------------------------- */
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
   LOOK UP USER (PDO)
----------------------------------------------------------- */
$stmt = $pdo->prepare("
    SELECT id, username, email, password_hash
    FROM users
    WHERE email = ?
");

$stmt->execute([$email]);
$user = $stmt->fetch();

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
if (!password_verify($password, $user['password_hash'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid password'
    ]);
    exit;
}

/* -----------------------------------------------------------
   CREATE TOKENS
----------------------------------------------------------- */
$jwt_handler = new JWTHandler();

$token_data = [
    'id' => $user['id'],
    'username' => $user['username'],
    'email' => $user['email'],
    'last_activity' => time()
];

$access_token  = $jwt_handler->createToken($token_data);
$refresh_token = $jwt_handler->createRefreshToken($token_data);

/* -----------------------------------------------------------
   STORE REFRESH TOKEN (PDO)
----------------------------------------------------------- */
$expiry = date('Y-m-d H:i:s', time() + 604800); // 7 days

$stmt = $pdo->prepare("
    INSERT INTO refresh_tokens (user_id, token, expires_at)
    VALUES (?, ?, ?)
");

$stmt->execute([$user['id'], $refresh_token, $expiry]);

/* -----------------------------------------------------------
   SET COOKIES
----------------------------------------------------------- */
setcookie(
    'jwt_token',
    $access_token,
    time() + $jwt_handler->getTokenExpiry(),
    '/',
    '',
    false,
    true
);

if ($remember) {
    setcookie(
        'jwt_refresh',
        $refresh_token,
        time() + 604800,
        '/',
        '',
        false,
        true
    );
}

/* -----------------------------------------------------------
   SUCCESS RESPONSE
----------------------------------------------------------- */
echo json_encode([
    'success' => true,
    'message' => 'Login successful!',
    'access_token' => $access_token,
    'refresh_token' => $refresh_token,
    'expires_in' => $jwt_handler->getTokenExpiry(),
    'inactivity_timeout' => $jwt_handler->getInactivityTimeout(),
    'redirect' => 'dashboard.php'
]);
exit;
