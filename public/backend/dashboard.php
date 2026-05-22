<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../frontend/login.html');
    exit;
}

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
    <link rel="stylesheet" href="../assets/css/all.css">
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
