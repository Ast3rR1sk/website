<?php

/**
 * logout_jwt.php
 *
 * Logs out a JWT-based session by invalidating or deleting refresh tokens
 * and returning a JSON success response.
 */

header('Content-Type: application/json');

require __DIR__ . '/token_middleware.php';
require __DIR__ . '/db_config.php'; // provides $pdo

// Verify JWT token
$decoded = requireJWTAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $refresh_token = $_POST['refresh_token'] ?? $_COOKIE['jwt_refresh'] ?? null;

    if ($refresh_token) {
        // Revoke refresh token using PDO
        $stmt = $pdo->prepare("DELETE FROM refresh_tokens WHERE token = ? AND user_id = ?");
        $stmt->execute([$refresh_token, $decoded['data']['id']]);
    }

    // Clear cookies
    setcookie('jwt_token', '', time() - 3600, '/');
    setcookie('jwt_refresh', '', time() - 3600, '/');

    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
    exit;
}

http_response_code(405);
echo json_encode([
    'success' => false,
    'message' => 'Method not allowed'
]);
