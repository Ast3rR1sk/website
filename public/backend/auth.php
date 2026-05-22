<?php

/**
 * auth.php
 *
 * Centralized session and role checking helpers.
 * Use `require_role('owner')` or `require_role(['admin','officer'])`
 * at the top of backend pages to enforce access and redirect
 * unauthorized users back to the public homepage.
 */

if (!function_exists('ensure_session_started')) {
    function ensure_session_started(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}

if (!function_exists('require_role')) {
    /**
     * Require one or more roles for the current session.
     *
     * @param string|array $roles Allowed role or array of roles (e.g. 'owner' or ['admin','officer'])
     * @param string $redirect URL to redirect unauthorized users to (default: ../frontend/index.html)
     */
    function require_role($roles, string $redirect = '../frontend/index.html'): void
    {
        ensure_session_started();

        $allowed = is_array($roles) ? $roles : [$roles];

        if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], $allowed, true)) {
            header('Location: ' . $redirect);
            exit;
        }
    }
}

if (!function_exists('require_api_role')) {
    /**
     * Require one or more roles for API endpoints. Returns a 401 JSON
     * response instead of redirecting when the user is not authorized.
     *
     * @param string|array $roles
     */
    function require_api_role($roles): void
    {
        ensure_session_started();

        $allowed = is_array($roles) ? $roles : [$roles];

        if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], $allowed, true)) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
    }
}
