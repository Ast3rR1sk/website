<?php
<?php

/**
 * admin.php
 *
 * Admin dashboard entry point managing administrators' sessions and views.
 * Protects access to admin-only pages and initializes admin context.
 */

session_start();

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../frontend/login.html');
    exit;
}

require __DIR__ . '/db_config.php'; // provides $pdo

$admin_id = $_SESSION['user_id'];
$admin_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrator');
$messages = [];
$errors = [];

/* -----------------------------------------------------------
   ADD OFFICER
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_officer') {

    $email = trim($_POST['email'] ?? '');
    $fname = trim($_POST['fname'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$fname || !$lname || !$password) {
        $errors[] = 'All fields are required to add an officer.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid officer email address.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Officer password must be at least 6 characters long.';
    } else {
        // Check if officer exists
        $stmt = $pdo->prepare("SELECT OfficerID FROM tblofficer WHERE Email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors[] = 'An officer with that email already exists.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $password_hash = password_hash($password, PASSWORD_BCRYPT);

            // Insert officer
            $stmt = $pdo->prepare("
                INSERT INTO tblofficer (AdminID, Email, Fname, Lname, Password, MustResetPassword)
                VALUES (?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$admin_id, $email, $fname, $lname, $password_hash]);

            // Audit log
            $stmt = $pdo->prepare("
                INSERT INTO tblauditlog 
                (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID)
                VALUES (NULL, ?, NULL, 'create_officer', ?, 'tblofficer', LAST_INSERT_ID())
            ");
            $stmt->execute([$admin_id, "Created officer account for $email"]);

            $pdo->commit();
            $messages[] = 'Officer account created successfully.';

        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to create officer account: ' . $e->getMessage();
        }
    }
}

/* -----------------------------------------------------------
   LOAD OFFICERS
----------------------------------------------------------- */
$stmt = $pdo->prepare("
    SELECT OfficerID, Email, Fname, Lname
    FROM tblofficer
    WHERE AdminID = ?
    ORDER BY Fname, Lname
");
$stmt->execute([$admin_id]);
$officers = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* -----------------------------------------------------------
   COUNT REPORTS
----------------------------------------------------------- */
$stmt = $pdo->query("SELECT COUNT(*) FROM tblreport");
$report_count = $stmt->fetchColumn();

/* -----------------------------------------------------------
   COUNT BIKES
----------------------------------------------------------- */
$stmt = $pdo->query("SELECT COUNT(*) FROM tblbike");
$bike_count = $stmt->fetchColumn();

/* -----------------------------------------------------------
   COUNT OWNERS
----------------------------------------------------------- */
$stmt = $pdo->query("SELECT COUNT(*) FROM tblowner");
$owner_count = $stmt->fetchColumn();

/* -----------------------------------------------------------
   RECENT REPORTS
----------------------------------------------------------- */
$stmt = $pdo->prepare("
    SELECT r.ReportID, r.ReportDate, r.ReportLatitude, r.ReportLongitude, r.Description,
           b.Brand, b.Model,
           o.Fname, o.Lname
    FROM tblreport r
    JOIN tblbike b ON r.BikeID = b.BikeID
    JOIN tblowner o ON b.OwnerID = o.OwnerID
    ORDER BY r.ReportDate DESC
    LIMIT 10
");
$stmt->execute();
$recentReports = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Bike Registry</title>
    <link rel="stylesheet" href="../assets/css/stylesheet.css">
    <style>
        body {
            background-color: #0f1a2a;
            color: #edf2f7;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            min-height: 100vh;
        }
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            background-color: #12213e;
        }
        .logo {
            font-size: 1.5rem;
            color: #7dd3fc;
            font-weight: 700;
        }
        .links a {
            color: #edf2f7;
            margin-left: 1rem;
            text-decoration: none;
            font-weight: 500;
        }
        .links a:hover {
            color: #7dd3fc;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .page-header h1 {
            margin: 0;
            color: #7dd3fc;
        }
        .card {
            background: #13223e;
            border-radius: 18px;
            padding: 1.75rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            margin-bottom: 1.5rem;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .stat {
            background: #0f1627;
            border: 1px solid #1d2b4a;
            border-radius: 16px;
            padding: 1rem;
            text-align: center;
        }
        .stat h3 {
            margin: 0 0 0.5rem;
            color: #93c5fd;
            font-size: 0.95rem;
            font-weight: 600;
        }
        .stat p {
            margin: 0;
            font-size: 2rem;
            font-weight: 700;
            color: #f8fafc;
        }
        .form-grid {
            display: grid;
            gap: 1rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #cbd5e1;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 0.85rem 1rem;
            background: #0f1627;
            color: #edf2f7;
            border: 1px solid #1d2b4a;
            border-radius: 14px;
            font: inherit;
        }
        button {
            background: #7dd3fc;
            color: #0f172a;
            border: none;
            border-radius: 999px;
            padding: 0.95rem 1.5rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        button:hover {
            background: #38bdf8;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 0.95rem 0.75rem;
            border-bottom: 1px solid #1d2b4a;
            text-align: left;
        }
        th {
            color: #7dd3fc;
            font-weight: 700;
        }
        td {
            color: #e2e8f0;
        }
        .message-box {
            margin-bottom: 1.25rem;
            padding: 1rem 1.25rem;
            border-radius: 14px;
        }
        .message-box.error {
            background: #4c1d24;
            color: #fecaca;
        }
        .message-box.success {
            background: #082f17;
            color: #bbf7d0;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">Bike Registry Admin</div>
        <div class="links">
            <a href="../frontend/index.html">Home</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Admin Panel</h1>
                <p>Welcome, <?php echo $admin_name; ?>. Manage officers and review registry activity.</p>
            </div>
            <a href="logout.php" class="button">Logout</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="message-box error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($messages)): ?>
            <div class="message-box success">
                <ul>
                    <?php foreach ($messages as $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Quick summary</h2>
            <div class="stats">
                <div class="stat">
                    <h3>Total Owners</h3>
                    <p><?php echo $owner_count; ?></p>
                </div>
                <div class="stat">
                    <h3>Total Bikes</h3>
                    <p><?php echo $bike_count; ?></p>
                </div>
                <div class="stat">
                    <h3>Total Reports</h3>
                    <p><?php echo $report_count; ?></p>
                </div>
                <div class="stat">
                    <h3>My Officers</h3>
                    <p><?php echo count($officers); ?></p>
                </div>
            </div>
        </div>

        <div class="card">
            <h2>Add an officer</h2>
            <form method="POST" class="form-grid">
                <input type="hidden" name="action" value="add_officer">
                <div>
                    <label for="fname">First Name</label>
                    <input id="fname" name="fname" required>
                </div>
                <div>
                    <label for="lname">Last Name</label>
                    <input id="lname" name="lname" required>
                </div>
                <div>
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" required>
                </div>
                <div>
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" minlength="6" required>
                </div>
                <button type="submit">Create Officer</button>
            </form>
        </div>

        <div class="card">
            <h2>My officers</h2>
            <?php if (empty($officers)): ?>
                <p>No officers have been added yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($officers as $officer): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($officer['Fname'] . ' ' . $officer['Lname']); ?></td>
                                <td><?php echo htmlspecialchars($officer['Email']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Recent reports</h2>
            <?php if (empty($recentReports)): ?>
                <p>No reports have been submitted yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Bike</th>
                            <th>Owner</th>
                            <th>Location</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentReports as $report): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($report['ReportDate']); ?></td>
                                <td><?php echo htmlspecialchars($report['Brand'] . ' ' . $report['Model']); ?></td>
                                <td><?php echo htmlspecialchars($report['Fname'] . ' ' . $report['Lname']); ?></td>
                                <td><?php echo htmlspecialchars($report['ReportLatitude'] . ', ' . $report['ReportLongitude']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>