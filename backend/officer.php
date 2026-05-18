<?php
session_start();

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'officer') {
    header('Location: ../frontend/login.html');
    exit;
}

include __DIR__ . '/db_config.php';
$officer_id = $_SESSION['user_id'];

$stmt = $conn->prepare('SELECT MustResetPassword FROM tblofficer WHERE OfficerID = ?');
if ($stmt) {
    $stmt->bind_param('i', $officer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    if ($row && $row['MustResetPassword']) {
        header('Location: officer_reset_password.php');
        exit;
    }
}

$officer_name = htmlspecialchars($_SESSION['user_name'] ?? 'Officer');
$messages = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_update') {
    $report_id = intval($_POST['report_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if ($report_id <= 0 || empty($title) || empty($desc)) {
        $errors[] = 'Please select a report and provide both title and description for the update.';
    } else {
            $stmt = $conn->prepare('SELECT ReportID FROM tblreport WHERE ReportID = ?');
        if ($stmt) {
            $stmt->bind_param('i', $report_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows === 0) {
                $errors[] = 'The selected report does not exist.';
            }
            $stmt->close();
        }

        if (empty($errors)) {
            $queries = [
                [
                    'sql' => 'INSERT INTO tblupdate (UpdateTitle, UpdateDesc, ReportID, OfficerID) VALUES (?, ?, ?, ?)',
                    'types' => 'ssii',
                    'params' => [$title, $desc, $report_id, $officer_id]
                ]
            ];

            $auditResult = db_transactional_queries($conn, $queries, [
                'actor_type' => 'officer',
                'actor_id' => $officer_id,
                'action_type' => 'create_update',
                'action_description' => "Created update for report ID $report_id",
                'affected_table' => 'tblupdate',
                'affected_record_id' => 0
            ]);

            if ($auditResult['success']) {
                $messages[] = 'Update submitted successfully.';
            } else {
                $errors[] = 'Failed to submit update: ' . ($auditResult['error'] ?? 'Unknown error');
            }
        }
    }
}

$reports = [];
$stmt = $conn->prepare('SELECT r.ReportID, r.ReportDate, r.ReportLocation, b.Brand, b.Model, o.Fname, o.Lname FROM tblReport r JOIN tblBike b ON r.BikeID = b.BikeID JOIN tblOwner o ON b.OwnerID = o.OwnerID ORDER BY r.ReportDate DESC');
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
    $stmt->close();
}

$myUpdates = [];
$stmt = $conn->prepare('SELECT u.UpdateID, u.UpdateTitle, u.UpdateDesc, r.ReportDate, b.Brand, b.Model FROM tblUpdate u JOIN tblReport r ON u.ReportID = r.ReportID JOIN tblBike b ON r.BikeID = b.BikeID WHERE u.OfficerID = ? ORDER BY u.UpdateID DESC');
if ($stmt) {
    $stmt->bind_param('i', $officer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $myUpdates[] = $row;
    }
    $stmt->close();
}

$report_count = count($reports);
$update_count = count($myUpdates);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Officer Dashboard - Bike Registry</title>
    <link rel="stylesheet" href="../assets/css/stylesheet.css">
    <style>
        body {
            background-color: #0a1626;
            color: #f8fafc;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            min-height: 100vh;
        }
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            background-color: #14213d;
        }
        .logo {
            font-size: 1.5rem;
            color: #7c3aed;
            font-weight: 700;
        }
        .links a {
            color: #f8fafc;
            margin-left: 1rem;
            text-decoration: none;
            font-weight: 500;
        }
        .links a:hover {
            color: #c4b5fd;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .header h1 {
            margin: 0;
            color: #c4b5fd;
        }
        .panel {
            background: #0f172a;
            border-radius: 18px;
            padding: 1.75rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 18px 36px rgba(15, 23, 42, 0.18);
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        .stat {
            background: #111827;
            border: 1px solid #1e293b;
            border-radius: 16px;
            padding: 1rem;
            text-align: center;
        }
        .stat h3 {
            margin: 0 0 0.5rem;
            color: #a5b4fc;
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
        input, textarea, select {
            width: 100%;
            padding: 0.85rem 1rem;
            background: #111827;
            color: #f8fafc;
            border: 1px solid #1e293b;
            border-radius: 14px;
            font: inherit;
        }
        textarea {
            min-height: 120px;
            resize: vertical;
        }
        button {
            background: #8b5cf6;
            color: #fafafa;
            border: none;
            border-radius: 999px;
            padding: 0.95rem 1.5rem;
            cursor: pointer;
            font-weight: 700;
        }
        button:hover {
            background: #7c3aed;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 0.9rem 0.75rem;
            border-bottom: 1px solid #1e293b;
            text-align: left;
        }
        th {
            color: #a5b4fc;
            font-weight: 700;
        }
        td {
            color: #e2e8f0;
        }
        .message-box {
            padding: 1rem 1.25rem;
            border-radius: 14px;
            margin-bottom: 1.25rem;
        }
        .message-box.error {
            background: #6b1d1d;
            color: #fecaca;
        }
        .message-box.success {
            background: #122c13;
            color: #bbf7d0;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">Bike Registry Officer</div>
        <div class="links">
            <a href="../frontend/index.html">Home</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <div class="header">
            <div>
                <h1>Officer Dashboard</h1>
                <p>Welcome, <?php echo $officer_name; ?>. Submit report updates and track your recent activity.</p>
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

        <div class="panel">
            <h2>Current activity</h2>
            <div class="stats">
                <div class="stat">
                    <h3>Available reports</h3>
                    <p><?php echo $report_count; ?></p>
                </div>
                <div class="stat">
                    <h3>My updates</h3>
                    <p><?php echo $update_count; ?></p>
                </div>
            </div>
        </div>

        <div class="panel">
            <h2>Submit a report update</h2>
            <form method="POST" class="form-grid">
                <input type="hidden" name="action" value="add_update">
                <label for="report_id">Report</label>
                <select id="report_id" name="report_id" required>
                    <option value="">Choose a report</option>
                    <?php foreach ($reports as $report): ?>
                        <option value="<?php echo $report['ReportID']; ?>"><?php echo htmlspecialchars($report['ReportDate'] . ' - ' . $report['Brand'] . ' ' . $report['Model'] . ' (' . $report['Fname'] . ' ' . $report['Lname'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
                <div>
                    <label for="title">Update Title</label>
                    <input id="title" name="title" required>
                </div>
                <div>
                    <label for="description">Description</label>
                    <textarea id="description" name="description" required></textarea>
                </div>
                <button type="submit">Submit Update</button>
            </form>
        </div>

        <div class="panel">
            <h2>My recent updates</h2>
            <?php if (empty($myUpdates)): ?>
                <p>No updates submitted yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Report Date</th>
                            <th>Bike</th>
                            <th>Title</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myUpdates as $update): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($update['ReportDate']); ?></td>
                                <td><?php echo htmlspecialchars($update['Brand'] . ' ' . $update['Model']); ?></td>
                                <td><?php echo htmlspecialchars($update['UpdateTitle']); ?></td>
                                <td><?php echo htmlspecialchars($update['UpdateDesc']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
