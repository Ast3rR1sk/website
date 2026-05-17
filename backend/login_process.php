<?php
session_start();
include __DIR__ . '/db_config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;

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

    $roles = [
        [
            'table' => 'tblAdmin',
            'id' => 'AdminID',
            'redirect' => '../frontend/admin.html',
            'role' => 'admin'
        ],
        [
            'table' => 'tblOfficer',
            'id' => 'OfficerID',
            'redirect' => '../backend/officer.php',
            'role' => 'officer'
        ],
        [
            'table' => 'tblOwner',
            'id' => 'OwnerID',
            'redirect' => '../backend/owner_dashboard.php',
            'role' => 'owner'
        ]
    ];

    $user = null;
    $role = null;
    $redirect = null;

    foreach ($roles as $roleConfig) {
        if ($roleConfig['role'] === 'officer') {
            $stmt = $conn->prepare("SELECT {$roleConfig['id']} AS id, Fname, Lname, Password, MustResetPassword AS must_reset FROM {$roleConfig['table']} WHERE Email = ?");
        } else {
            $stmt = $conn->prepare("SELECT {$roleConfig['id']} AS id, Fname, Lname, Password FROM {$roleConfig['table']} WHERE Email = ?");
        }
        if (!$stmt) {
            continue;
        }
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $user['must_reset'] = $user['must_reset'] ?? false;
            $role = $roleConfig['role'];
            $redirect = $roleConfig['redirect'];
            $stmt->close();
            break;
        }
        $stmt->close();
    }

    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'Email not found. Please register first.'
        ]);
        exit;
    }

    if (!password_verify($password, $user['Password'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid password'
        ]);
        exit;
    }

    if ($role === 'officer' && $user['must_reset']) {
        $redirect = '../backend/officer_reset_password.php';
    }

    $_SESSION['user_type'] = $role;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['Fname'] . ' ' . $user['Lname'];
    $_SESSION['email'] = $email;

    if ($remember) {
        setcookie('remember_email', $email, time() + (30 * 24 * 60 * 60), '/');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Login successful!',
        'redirect' => $redirect
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$conn->close();
?>
