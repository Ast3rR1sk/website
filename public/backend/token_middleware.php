<?php

/**
 * token_middleware.php
 *
 * Middleware for validating JWT tokens on protected API endpoints.
 * Use `require 'token_middleware.php'` to enforce authentication.
 */

/**
 * Token Verification Middleware
 * Check and validate JWT tokens for protected endpoints
 */

include __DIR__ . '/jwt_handler.php';

function verifyJWTToken()
{
    $jwt_handler = new JWTHandler();

    // Get token from header or cookie
    $token = null;

    // Check Authorization header
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        $parts = explode(' ', $headers['Authorization']);
        if (count($parts) === 2 && $parts[0] === 'Bearer') {
            $token = $parts[1];
        }
    }

    // Fallback to cookie
    if (!$token && isset($_COOKIE['jwt_token'])) {
        $token = $_COOKIE['jwt_token'];
    }

    // Fallback to POST/GET parameter
    if (!$token && isset($_REQUEST['token'])) {
        $token = $_REQUEST['token'];
    }

    if (!$token) {
        return null;
    }

    $decoded = $jwt_handler->verifyToken($token);

    if ($decoded === false) {
        return null;
    }

    return $decoded;
}

function requireJWTAuth()
{
    $decoded = verifyJWTToken();

    if ($decoded === null) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized. Invalid or expired token.'
        ]);
        exit;
    }

    return $decoded;
}

function setTokenCookie($token)
{
    $jwt_handler = new JWTHandler();
    setcookie(
        'jwt_token',
        $token,
        time() + $jwt_handler->getTokenExpiry(),
        '/',
        '',
        false, // secure (set to true in production with HTTPS)
        true   // httponly
    );
}
