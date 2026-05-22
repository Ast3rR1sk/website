<?php

/**
 * officer_reset_password.php
 *
 * Allows an officer to reset their password when `MustResetPassword` is set.
 * Validates input, updates password and records an audit log.
 */

session_start();

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'officer') {
    header('Location: ../frontend/login.html');
    exit;
}

require __DIR__ . '/db_config.php'; // provides $pdo (PDO)
require __DIR__ . '/db_handler.php'; // you already use db_transactional_queries

$officer_id = $_SESSION['user_id'];
$errors = [];
$must_reset = false;

/* -----------------------------------------------------------
   CHECK IF OFFICER MUST RESET PASSWORD
----------------------------------------------------------- */
$stmt = $pdo->prepare("SELECT MustResetPassword FROM tblofficer WHERE OfficerID = ?");
$stmt->execute([$officer_id]);
$row = $stmt->fetch();

$must_reset = !empty($row['MustResetPassword']);

if (!$must_reset) {
    header('Location: officer.php');
    exit;
}

/* -----------------------------------------------------------
   HANDLE PASSWORD RESET
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {

    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!$new_password || !$confirm_password) {
        $errors[] = 'Please enter and confirm your new password.';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT);

        try {
            $pdo->beginTransaction();

            // Update officer password
            $stmt = $pdo->prepare("
                UPDATE tblofficer 
                SET Password = ?, MustResetPassword = 0 
                WHERE OfficerID = ?
            ");
            $stmt->execute([$password_hash, $officer_id]);

            // Insert audit log
            $stmt = $pdo->prepare("
                INSERT INTO tblauditlog 
                (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID)
                VALUES (NULL, NULL, ?, 'reset_password', 'Officer reset their password.', 'tblofficer', ?)
            ");
            $stmt->execute([$officer_id, $officer_id]);

            $pdo->commit();

            header('Location: officer.php');
            exit;

        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = "Failed to update password: " . $e->getMessage();
        }
    }
}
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
        <p>Please choose a new password to finish account setup.</p>

        <?php if (!empty($errors)): ?>
            <div class="message error">
                <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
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
