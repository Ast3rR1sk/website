<?php
header('Content-Type: application/json');
include __DIR__ . '/token_middleware.php';
include __DIR__ . '/db_config.php';

// Verify JWT token
$decoded = requireJWTAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $refresh_token = $_POST['refresh_token'] ?? $_COOKIE['jwt_refresh'] ?? null;

    if ($refresh_token) {
        // Revoke refresh token
        $stmt = $conn->prepare("DELETE FROM refresh_tokens WHERE token = ? AND user_id = ?");
        if ($stmt) {
            $stmt->bind_param("si", $refresh_token, $decoded['data']['id']);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Clear cookies
    setcookie('jwt_token', '', time() - 3600, '/');
    setcookie('jwt_refresh', '', time() - 3600, '/');

    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}

$conn->close();
?>
