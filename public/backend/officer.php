<?php
<?php

/**
 * officer.php
 *
 * Officer dashboard entry point. Verifies officer session and loads
 * officer-specific views and data required by the officer frontend.
 */

session_start();

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'officer') {
    header('Location: ../frontend/login.html');
    exit;
}

require __DIR__ . '/db_config.php'; // provides $pdo
$officer_id = $_SESSION['user_id'];

/* -----------------------------------------------------------
   CHECK MUST RESET PASSWORD
----------------------------------------------------------- */
$stmt = $pdo->prepare("SELECT MustResetPassword FROM tblofficer WHERE OfficerID = ?");
$stmt->execute([$officer_id]);
$row = $stmt->fetch();

if ($row && $row['MustResetPassword']) {
    header('Location: officer_reset_password.php');
    exit;
}

$officer_name = htmlspecialchars($_SESSION['user_name'] ?? 'Officer');
$messages = [];
$errors = [];

/* -----------------------------------------------------------
   HANDLE UPDATE SUBMISSION
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_update') {

    $report_id = intval($_POST['report_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if ($report_id <= 0 || empty($title) || empty($desc)) {
        $errors[] = 'Please select a report and provide both title and description.';
    } else {
        // Check report exists
        $stmt = $pdo->prepare("SELECT ReportID FROM tblreport WHERE ReportID = ?");
        $stmt->execute([$report_id]);

        if (!$stmt->fetch()) {
            $errors[] = 'The selected report does not exist.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Insert update
            $stmt = $pdo->prepare("
                INSERT INTO tblupdate (UpdateTitle, UpdateDesc, ReportID, OfficerID)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$title, $desc, $report_id, $officer_id]);

            // Audit log
            $stmt = $pdo->prepare("
                INSERT INTO tblauditlog 
                (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID)
                VALUES (NULL, NULL, ?, 'create_update', ?, 'tblupdate', LAST_INSERT_ID())
            ");
            $stmt->execute([$officer_id, "Created update for report ID $report_id"]);

            $pdo->commit();
            $messages[] = 'Update submitted successfully.';

        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to submit update: ' . $e->getMessage();
        }
    }
}

/* -----------------------------------------------------------
   LOAD ALL REPORTS
----------------------------------------------------------- */
$stmt = $pdo->prepare("
    SELECT r.ReportID, r.ReportDate, r.ReportLatitude, r.ReportLongitude, Description,
           b.Brand, b.Model,
           o.Fname, o.Lname
    FROM tblreport r
    JOIN tblbike b ON r.BikeID = b.BikeID
    JOIN tblowner o ON b.OwnerID = o.OwnerID
    ORDER BY r.ReportDate DESC
");
$stmt->execute();
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* -----------------------------------------------------------
    LOAD MISSING/URGENT REPORTS (for officer quick view)
    Matches statuses likely to indicate missing/stolen bikes
----------------------------------------------------------- */
$missStmt = $pdo->prepare(
     "SELECT r.ReportID, r.ReportDate, r.Status, r.ReportLatitude, r.ReportLongitude, r.Description, b.Brand, b.Model
      FROM tblreport r
      JOIN tblbike b ON r.BikeID = b.BikeID
      WHERE LOWER(r.Status) REGEXP ?
      ORDER BY r.ReportDate DESC"
);
$missStmt->execute(['Submitted']);
$missingReports = $missStmt->fetchAll(PDO::FETCH_ASSOC);

/* -----------------------------------------------------------
   LOAD OFFICER'S UPDATES
----------------------------------------------------------- */
$stmt = $pdo->prepare("
    SELECT u.UpdateID, u.UpdateTitle, u.UpdateDesc,
           r.ReportDate, b.Brand, b.Model
    FROM tblupdate u
    JOIN tblreport r ON u.ReportID = r.ReportID
    JOIN tblbike b ON r.BikeID = b.BikeID
    WHERE u.OfficerID = ?
    ORDER BY u.UpdateID DESC
");
$stmt->execute([$officer_id]);
$myUpdates = $stmt->fetchAll(PDO::FETCH_ASSOC);

$report_count = count($reports);
$update_count = count($myUpdates);

// Fetch ENUM values from tblreport.Status
$enumStmt = $pdo->query("SHOW COLUMNS FROM tblreport LIKE 'Status'");
$enumRow = $enumStmt->fetch();
preg_match("/^enum\((.*)\)$/", $enumRow['Type'], $matches);

$statuses = array_map(function($v) {
    return trim($v, "'");
}, explode(",", $matches[1]));

if (isset($_POST['stateChange']) && $_POST['stateChange'] === 'yes') {
    $newStatus = $_POST['newStatus'];

    $stmt = $pdo->prepare("UPDATE tblreport SET Status = ? WHERE ReportID = ?");
    $stmt->execute([$newStatus, $report_id]);
}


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
            <a href="police_bikes.php">All Bikes</a>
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
                    <p><button id="showReportsBtn" class="nav-button">View reports (<?php echo $report_count; ?>)</button></p>
                </div>
                <div class="stat">
                    <h3>My updates</h3>
                    <p><?php echo $update_count; ?></p>
                </div>
            </div>
        </div>

        <!-- Missing reports modal -->
        <div id="reportsModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:1200; align-items:center; justify-content:center;">
            <div style="background:#0f172a; color:#e2e8f0; max-width:1000px; width:95%; max-height:80vh; overflow:auto; border-radius:12px; padding:1rem; box-shadow:0 30px 60px rgba(0,0,0,0.6);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
                    <h3 style="margin:0;">Missing / Urgent reports</h3>
                    <div>
                        <button id="closeReportsBtn" class="nav-button" style="background:#ef4444;color:#fff;">Close</button>
                    </div>
                </div>
                <?php if (empty($missingReports)): ?>
                    <p class="muted">No missing or urgent reports found.</p>
                <?php else: ?>
                    <div style="display:grid;gap:0.75rem;">
                        <?php foreach ($missingReports as $mr): ?>
                            <div style="background:#111827;border:1px solid #1e293b;border-radius:12px;padding:0.85rem;display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;">
                                <div style="flex:1;">
                                    <strong><?php echo htmlspecialchars($mr['Brand'] . ' ' . $mr['Model']); ?></strong>
                                    <div class="meta" style="margin-top:0.25rem;">Reported: <?php echo htmlspecialchars(date('j M Y, H:i', strtotime($mr['ReportDate']))); ?> · <?php echo htmlspecialchars($mr['ReportLatitude'] . ', ' . $mr['ReportLongitude']); ?></div>
                                    <p style="margin-top:0.5rem; color:#cbd5e1;"><?php echo nl2br(htmlspecialchars(substr($mr['Description'],0,200))); ?><?php if (strlen($mr['Description'])>200) echo '...'; ?></p>
                                </div>
                                <div style="min-width:160px;text-align:right;">
                                    <div style="margin-bottom:0.5rem;">Status: <strong><?php echo htmlspecialchars($mr['Status']); ?></strong></div>
                                    <div><a href="report_details.php?id=<?php echo $mr['ReportID']; ?>" class="nav-button" style="text-decoration:none; display:inline-block;">View details</a></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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
                <div>
                    <label for="stateChange">Does this change the state of the report?</label>
                    <select id="stateChange" name="stateChange">
                        <option value="no">No</option>
                        <option value="yes">Yes</option>
                    </select>
                </div>
                <div id="statusWrapper" style="display:none;">
                    <label for="newStatus">
                        New Status 
                        <span id="currentStatusLabel" style="color:#94a3b8; font-size:0.9rem;"></span>
                    </label>

                    <select id="newStatus" name="newStatus">
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?= htmlspecialchars($status) ?>">
                                <?= htmlspecialchars($status) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
    <script>
        const stateChange = document.getElementById("stateChange");
        console.log(stateChange);
        const statusWrapper = document.getElementById("statusWrapper");
        const newStatus = document.getElementById("newStatus");
        const reportSelect = document.getElementById("report_id");
        const currentStatusLabel = document.getElementById("currentStatusLabel");

        // Store report statuses in JS
        const reportStatuses = {
            <?php foreach ($reports as $r): ?>
                "<?= $r['ReportID'] ?>": "<?= $r['Status'] ?>",
            <?php endforeach; ?>
        };

        stateChange.addEventListener("change", () => {
            if (stateChange.value === "yes") {
                statusWrapper.style.display = "block";
                updateStatusDropdown();
                console.log("yes");
            } else {
                statusWrapper.style.display = "none";
                console.log("no");
            }
        });

        reportSelect.addEventListener("change", updateStatusDropdown);

        function updateStatusDropdown() {
            const reportID = reportSelect.value;
            if (!reportID) return;

            const currentStatus = reportStatuses[reportID];
            currentStatusLabel.textContent = `(Current: ${currentStatus})`;

            // Remove current status from dropdown
            [...newStatus.options].forEach(opt => {
                opt.hidden = (opt.value === currentStatus);
            });

            // Auto-select first non-hidden option
            const firstValid = [...newStatus.options].find(opt => !opt.hidden);
            if (firstValid) newStatus.value = firstValid.value;
        }
        // Modal logic for reports
        const showReportsBtn = document.getElementById('showReportsBtn');
        const reportsModal = document.getElementById('reportsModal');
        const closeReportsBtn = document.getElementById('closeReportsBtn');

        if (showReportsBtn) {
            showReportsBtn.addEventListener('click', () => {
                reportsModal.style.display = 'flex';
            });
        }
        if (closeReportsBtn) {
            closeReportsBtn.addEventListener('click', () => {
                reportsModal.style.display = 'none';
            });
        }
    </script>        

</body>
</html>

