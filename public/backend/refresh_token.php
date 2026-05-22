<?php

/**
 * refresh_token.php
 *
 * Endpoint to refresh JWT access tokens using a long-lived refresh token.
 * Returns a new access token in JSON on success.
 */

header('Content-Type: application/json');

require __DIR__ . '/db_config.php';   // provides $pdo
require __DIR__ . '/jwt_handler.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $refresh_token = $_POST['refresh_token'] ?? $_COOKIE['jwt_refresh'] ?? null;

    if (!$refresh_token) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'No refresh token provided'
        ]);
        exit;
    }

    $jwt_handler = new JWTHandler();
    $decoded = $jwt_handler->verifyToken($refresh_token);

    if (!$decoded || ($decoded['type'] ?? null) !== 'refresh') {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid refresh token'
        ]);
        exit;
    }

    // Check if refresh token exists in database (PDO version)
    $stmt = $pdo->prepare("
        SELECT id 
        FROM refresh_tokens 
        WHERE token = ? 
        AND user_id = ? 
        AND expires_at > NOW()
    ");
    $stmt->execute([$refresh_token, $decoded['data']['id']]);

    if (!$stmt->fetch()) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Refresh token expired or revoked'
        ]);
        exit;
    }

    // Create new access token
    $new_access_token = $jwt_handler->createToken($decoded['data']);

    // Set new token cookie
    setcookie(
        'jwt_token',
        $new_access_token,
        time() + $jwt_handler->getTokenExpiry(),
        '/',
        '',
        false,
        true
    );

    echo json_encode([
        'success' => true,
        'message' => 'Token refreshed successfully',
        'access_token' => $new_access_token,
        'expires_in' => $jwt_handler->getTokenExpiry()
    ]);
    exit;
}

http_response_code(405);
echo json_encode([
    'success' => false,
    'message' => 'Method not allowed'
]);
