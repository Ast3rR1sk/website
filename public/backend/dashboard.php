<?php
require __DIR__ . '/auth.php';
require_role(['owner','admin','officer']);

require __DIR__ . '/db_config.php'; // provides $pdo

$user_id = $_SESSION['user_id'];
$owner_name = htmlspecialchars($_SESSION['owner_name'] ?? 'Owner');
$messages = [];
$errors = [];

/* -----------------------------------------------------------
   ADD BIKE
----------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_bike') {

    $mpn = trim($_POST['mpn'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $wheel_size = trim($_POST['wheel_size'] ?? '');
    $colour = trim($_POST['colour'] ?? '');
    $no_gears = trim($_POST['no_gears'] ?? '');
    $brake_type = trim($_POST['brake_type'] ?? '');
    $suspension = trim($_POST['suspension'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $age_group = trim($_POST['age_group'] ?? '');

    if (!$brand || !$model || !$type) {
        $errors[] = 'Brand, model, and type are required.';
    } else {
        // Prevent creating a bike with an MPN that already exists
        if ($mpn !== '') {
            $chk = $pdo->prepare("SELECT BikeID FROM tblbike WHERE LOWER(MPN) = LOWER(?) LIMIT 1");
            $chk->execute([$mpn]);
            if ($chk->fetch()) {
                $errors[] = 'A bike with that MPN already exists.';
            }
        }

        if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO tblbike 
                (DateRegistered, MPN, Brand, Model, Type, WheelSize, Colour, NoGears, BrakeType, Suspension, Gender, AgeGroup, OwnerID)
                VALUES (CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $mpn,
                $brand,
                $model,
                $type,
                $wheel_size !== '' ? $wheel_size : null,
                $colour,
                $no_gears !== '' ? intval($no_gears) : null,
                $brake_type,
                $suspension,
                $gender,
                $age_group,
                $user_id
            ]);

            // Audit log
            $stmt = $pdo->prepare("
                INSERT INTO tblauditlog 
                (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID)
                VALUES (?, NULL, NULL, 'add_bike', ?, 'tblbike', LAST_INSERT_ID())
            ");
            $stmt->execute([$user_id, "Added bike {$brand} {$model}"]);

            $pdo->commit();
            $messages[] = 'Bike registered successfully.';

        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to add bike: ' . $e->getMessage();
        }
        }
    }
}

// Load owner's bikes
$stmt = $pdo->prepare("SELECT BikeID, Brand, Model, Type, WheelSize, Colour, MPN FROM tblbike WHERE OwnerID = ? ORDER BY DateRegistered DESC");
$stmt->execute([$user_id]);
$bikes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tblbike WHERE OwnerID = ?");
$stmt->execute([$user_id]);
$bike_count = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM tblreport r JOIN tblbike b ON r.BikeID = b.BikeID WHERE b.OwnerID = ?");
$stmt->execute([$user_id]);
$report_count = (int) $stmt->fetchColumn();

// Recent reports
$stmt = $pdo->prepare("SELECT r.ReportDate, b.Brand, b.Model, r.ReportLatitude, r.ReportLongitude, r.Description FROM tblreport r JOIN tblbike b ON r.BikeID = b.BikeID WHERE b.OwnerID = ? ORDER BY r.ReportDate DESC LIMIT 10");
$stmt->execute([$user_id]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bike Registry Dashboard</title>
    <link rel="stylesheet" href="../assets/css/stylesheet.css">
    <style>
        body {
            background-color: #101826;
            color: #e7e9ec;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            min-height: 100vh;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            background-color: #15203a;
        }

        .logo {
            font-size: 1.5rem;
            color: #a0d2db;
            font-weight: 700;
        }

        .links a {
            color: #e7e9ec;
            margin-left: 1rem;
            text-decoration: none;
            font-weight: 500;
        }

        .links a:hover {
            color: #a0d2db;
        }

        .dashboard-container {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.75rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #324a6b;
        }

        .dashboard-header h1 {
            margin: 0;
            color: #a0d2db;
            font-size: 2.5rem;
        }

        .logout-btn {
            padding: 0.85rem 1.5rem;
            color: #fff;
            background-color: #3f5b85;
            border: none;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.25s ease;
        }

        .logout-btn:hover {
            background-color: #5b7da6;
        }

        .welcome-message,
        .message-box {
            background-color: #17233d;
            border-radius: 16px;
            padding: 1.75rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #a0d2db;
        }

        .message-box.error {
            border-left-color: #e06c75;
            color: #f0c6c6;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .dashboard-card,
        .panel {
            background-color: #17233d;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.18);
        }

        .dashboard-card h2,
        .panel h2 {
            margin-top: 0;
            color: #a0d2db;
        }

        .stats {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .stat {
            flex: 1;
            min-width: 180px;
            background-color: #1f3351;
            border-radius: 14px;
            padding: 1rem;
        }

        .stat h3 {
            margin: 0 0 0.5rem;
            font-size: 1rem;
            color: #dbe9f2;
        }

        .stat p {
            margin: 0;
            font-size: 2rem;
            color: #fff;
            font-weight: 700;
        }

        form {
            display: grid;
            gap: 1rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #c8d9ed;
            font-weight: 600;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 0.85rem 1rem;
            background-color: #0f1b31;
            color: #e7e9ec;
            border: 1px solid #324a6b;
            border-radius: 12px;
            font-family: inherit;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        button {
            background-color: #a0d2db;
            color: #0f1f2f;
            font-weight: 700;
            border: none;
            border-radius: 999px;
            padding: 0.95rem 1.5rem;
            cursor: pointer;
            transition: background-color 0.25s ease;
        }

        button:hover {
            background-color: #9cc4d9;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: #e7e9ec;
        }

        th,
        td {
            padding: 0.95rem 0.75rem;
            text-align: left;
            border-bottom: 1px solid #23304a;
        }

        th {
            font-weight: 700;
            color: #a0d2db;
        }

        .small-text {
            color: #9fb8d6;
            font-size: 0.95rem;
        }

        @media (max-width: 960px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">Bike Registry</div>
        <div class="links">
            <a href="../frontend/index.html">Home</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="dashboard-header">
            <div>
                <h1>Owner Dashboard</h1>
                <p class="small-text">Manage your bikes, submit reports, and review your registry activity.</p>
            </div>
            <a href="logout.php" class="logout-btn">Logout</a>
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
            <div class="message-box">
                <ul>
                    <?php foreach ($messages as $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="welcome-message">
            <p>Welcome back, <strong><?php echo $owner_name; ?></strong>. You have registered <strong><?php echo $bike_count; ?></strong> bike<?php echo $bike_count === 1 ? '' : 's'; ?> and filed <strong><?php echo $report_count; ?></strong> report<?php echo $report_count === 1 ? '' : 's'; ?>.</p>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h2>Register a new bike</h2>
                <form method="POST" action="dashboard.php">
                    <input type="hidden" name="action" value="add_bike">
                    <div>
                        <label for="mpn">Manufacturer Part Number</label>
                        <input id="mpn" name="mpn" placeholder="MPN (optional)">
                    </div>
                    <div>
                        <label for="brand">Brand</label>
                        <input id="brand" name="brand" required placeholder="Brand">
                    </div>
                    <div>
                        <label for="model">Model</label>
                        <input id="model" name="model" required placeholder="Model">
                    </div>
                    <div>
                        <label for="type">Type</label>
                        <input id="type" name="type" required placeholder="Road, Mountain, Hybrid...">
                    </div>
                    <div>
                        <label for="wheel_size">Wheel Size</label>
                        <input id="wheel_size" name="wheel_size" type="number" step="0.5" placeholder="e.g. 26.0">
                    </div>
                    <div>
                        <label for="colour">Colour</label>
                        <input id="colour" name="colour" placeholder="Colour">
                    </div>
                    <div>
                        <label for="no_gears">Number of Gears</label>
                        <input id="no_gears" name="no_gears" type="number" min="0" placeholder="e.g. 18">
                    </div>
                    <div>
                        <label for="brake_type">Brake Type</label>
                        <input id="brake_type" name="brake_type" placeholder="e.g. Disc, Rim">
                    </div>
                    <div>
                        <label for="suspension">Suspension</label>
                        <input id="suspension" name="suspension" placeholder="e.g. Full, Front, None">
                    </div>
                    <div>
                        <label for="gender">Gender</label>
                        <input id="gender" name="gender" placeholder="e.g. Unisex">
                    </div>
                    <div>
                        <label for="age_group">Age Group</label>
                        <input id="age_group" name="age_group" placeholder="e.g. Adult">
                    </div>
                    <button type="submit">Register Bike</button>
                </form>
            </div>

            <div class="dashboard-card">
                <h2>Report an incident</h2>
                <?php if (empty($bikes)): ?>
                    <p class="small-text">You must register a bike before submitting a report.</p>
                <?php else: ?>
                    <form method="POST" action="dashboard.php">
                        <input type="hidden" name="action" value="add_report">
                        <div>
                            <label for="bike_id">Select Bike</label>
                            <select id="bike_id" name="bike_id" required>
                                <option value="">Choose a bike</option>
                                <?php foreach ($bikes as $bike): ?>
                                    <option value="<?php echo $bike['BikeID']; ?>"><?php echo htmlspecialchars($bike['Brand'] . ' ' . $bike['Model'] . ' (' . $bike['BikeID'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="report_date">Report Date</label>
                            <input id="report_date" name="report_date" type="date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div>
                            <label for="report_location">Location</label>
                            <input id="report_location" name="report_location" required placeholder="Report location">
                        </div>
                        <button type="submit">Create Report</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="panel">
                <h2>My Registered Bikes</h2>
                <?php if (empty($bikes)): ?>
                    <p class="small-text">No bikes registered yet. Use the form above to add your first bike.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Brand</th>
                                <th>Model</th>
                                <th>Type</th>
                                <th>Wheel</th>
                                <th>Colour</th>
                                <th>MPN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bikes as $bike): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($bike['Brand']); ?></td>
                                    <td><?php echo htmlspecialchars($bike['Model']); ?></td>
                                    <td><?php echo htmlspecialchars($bike['Type']); ?></td>
                                    <td><?php echo htmlspecialchars($bike['WheelSize']); ?></td>
                                    <td><?php echo htmlspecialchars($bike['Colour']); ?></td>
                                    <td><?php echo htmlspecialchars($bike['MPN']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Recent Reports</h2>
                <?php if (empty($reports)): ?>
                    <p class="small-text">No reports submitted yet.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Bike</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($report['ReportDate']); ?></td>
                                    <td><?php echo htmlspecialchars($report['Brand'] . ' ' . $report['Model']); ?></td>
                                    <td><?php echo htmlspecialchars($report['ReportLatitude'] . ', ' . $report['ReportLongitude']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
