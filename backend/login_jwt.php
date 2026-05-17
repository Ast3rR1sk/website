<?php
header('Content-Type: application/json');
include __DIR__ . '/db_config.php';
include __DIR__ . '/jwt_handler.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;

    // Validate input
    if (empty($email) || empty($password)) {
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

    // Check if user exists
    $stmt = $conn->prepare("SELECT id, username, email, password_hash FROM users WHERE email = ?");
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

    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Email not found. Please register first.'
        ]);
        $stmt->close();
        exit;
    }

    $user = $result->fetch_assoc();
    $stmt->close();

    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid password'
        ]);
        exit;
    }

    // Create JWT token
    $jwt_handler = new JWTHandler();
    $token_data = [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'last_activity' => time()
    ];

    $access_token = $jwt_handler->createToken($token_data);
    $refresh_token = $jwt_handler->createRefreshToken($token_data);

    // Store refresh token in database
    $token_expiry = date('Y-m-d H:i:s', time() + 604800); // 7 days
    $stmt = $conn->prepare("INSERT INTO refresh_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("iss", $user['id'], $refresh_token, $token_expiry);
        $stmt->execute();
        $stmt->close();
    }

    // Set secure HTTP-only cookie for access token
    setcookie(
        'jwt_token',
        $access_token,
        time() + $jwt_handler->getTokenExpiry(),
        '/',
        '',
        false, // secure (change to true in production with HTTPS)
        true   // httponly
    );

    // Set refresh token cookie (can be accessible to JS for refresh logic)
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

    echo json_encode([
        'success' => true,
        'message' => 'Login successful!',
        'access_token' => $access_token,
        'refresh_token' => $refresh_token,
        'expires_in' => $jwt_handler->getTokenExpiry(),
        'inactivity_timeout' => $jwt_handler->getInactivityTimeout(),
        'redirect' => 'dashboard.php'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$conn->close();
?>
