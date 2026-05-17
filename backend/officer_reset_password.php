<?php
session_start();

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'officer') {
    header('Location: ../frontend/login.html');
    exit;
}

include __DIR__ . '/db_config.php';
$officer_id = $_SESSION['user_id'];
$messages = [];
$errors = [];
$must_reset = false;

$stmt = $conn->prepare('SELECT MustResetPassword FROM tblOfficer WHERE OfficerID = ?');
if ($stmt) {
    $stmt->bind_param('i', $officer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    $must_reset = !empty($row['MustResetPassword']);
}

if (!$must_reset) {
    header('Location: officer.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($new_password) || empty($confirm_password)) {
        $errors[] = 'Please enter and confirm your new password.';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT);

        $queries = [
            [
                'sql' => 'UPDATE tblOfficer SET Password = ?, MustResetPassword = 0 WHERE OfficerID = ?',
                'types' => 'si',
                'params' => [$password_hash, $officer_id]
            ]
        ];

        $auditResult = db_transactional_queries($conn, $queries, [
            'actor_type' => 'officer',
            'actor_id' => $officer_id,
            'action_type' => 'reset_password',
            'action_description' => 'Officer reset their password.',
            'affected_table' => 'tblOfficer',
            'affected_record_id' => $officer_id
        ]);

        if ($auditResult['success']) {
            header('Location: officer.php');
            exit;
        }

        $errors[] = 'Failed to update password: ' . ($auditResult['error'] ?? 'Unknown error');
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Officer Password - Bike Registry</title>
    <link rel="stylesheet" href="../assets/css/stylesheet.css">
    <style>
        body {
            background: linear-gradient(180deg, #07101f 0%, #0b1730 100%);
            color: #edf2f7;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .reset-panel {
            width: min(520px, calc(100% - 2rem));
            background: rgba(15, 23, 42, 0.96);
            border: 1px solid #334155;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.28);
        }
        .reset-panel h1 {
            margin: 0 0 1rem;
            font-size: 2rem;
            color: #a5b4fc;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #cbd5e1;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 0.95rem 1rem;
            border-radius: 14px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #f8fafc;
            font-size: 1rem;
        }
        button {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 16px;
            background: #6366f1;
            color: white;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        button:hover {
            background: #4f46e5;
        }
        .message {
            margin-bottom: 1rem;
            padding: 0.95rem 1rem;
            border-radius: 14px;
        }
        .success {
            background: #1e293b;
            border: 1px solid #65a30d;
            color: #d9f99d;
        }
        .error {
            background: #1e293b;
            border: 1px solid #f97316;
            color: #fed7aa;
        }
        .footer {
            margin-top: 1.5rem;
            font-size: 0.95rem;
            color: #94a3b8;
        }
        .footer a {
            color: #a5b4fc;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <section class="reset-panel">
        <h1>Officer Password Reset</h1>
        <p>Please choose a new password to finish account setup.
           You will be redirected to your dashboard afterward.</p>

        <?php if (!empty($errors)): ?>
            <div class="message error">
                <?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="action" value="reset_password">
            <div class="form-group">
                <label for="new_password">New password</label>
                <input id="new_password" type="password" name="new_password" minlength="6" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" type="password" name="confirm_password" minlength="6" required>
            </div>
            <button type="submit">Save new password</button>
        </form>

        <div class="footer">
            <p>Need help? Contact your administrator if you cannot complete this reset.</p>
            <p><a href="officer.php">Back to dashboard</a></p>
        </div>
    </section>
</body>
</html>
