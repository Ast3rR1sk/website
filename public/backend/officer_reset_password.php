<?php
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
    <link rel="stylesheet" href="../assets/css/all.css">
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
