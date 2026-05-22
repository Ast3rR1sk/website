<?php

/**
 * police_bikes.php
 *
 * Shared police/officer admin page for viewing bikes, reports and filters.
 * Protects access for `officer` and `admin` user types.
 */

session_start();

if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['officer','admin'])) {
    header('Location: ../frontend/login.html');
    exit;
}

require __DIR__ . '/db_config.php'; // provides $pdo

// Fetch all bikes with owner and latest report status (if any)
// Owners and statuses for filters
$ownersStmt = $pdo->query("SELECT OwnerID, Fname, Lname FROM tblowner ORDER BY Fname, Lname");
$owners = $ownersStmt->fetchAll(PDO::FETCH_ASSOC);
$statusesStmt = $pdo->query("SELECT DISTINCT Status FROM tblreport WHERE Status IS NOT NULL");
$statuses = $statusesStmt->fetchAll(PDO::FETCH_COLUMN);

// Read filter inputs
$ownerFilter = intval($_GET['owner_id'] ?? 0);
$bikeQ = trim($_GET['bike'] ?? '');
$missingFilter = ($_GET['missing'] ?? 'all'); // all, yes, no
$statusFilter = trim($_GET['status'] ?? '');
$orderBy = ($_GET['order'] ?? 'registered'); // 'registered' or 'recent'

// Build query with dynamic WHERE clauses
$where = [];
$params = [];

if ($ownerFilter > 0) {
  $where[] = 'b.OwnerID = ?';
  $params[] = $ownerFilter;
}

if ($bikeQ !== '') {
  $where[] = '(b.Brand LIKE ? OR b.Model LIKE ? OR b.MPN LIKE ?)';
  $like = "%{$bikeQ}%";
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
}

if ($missingFilter === 'yes') {
  $where[] = 'EXISTS (SELECT 1 FROM tblreport r WHERE r.BikeID = b.BikeID)';
} elseif ($missingFilter === 'no') {
  $where[] = 'NOT EXISTS (SELECT 1 FROM tblreport r WHERE r.BikeID = b.BikeID)';
}

if ($statusFilter !== '') {
  $where[] = "(SELECT r.Status FROM tblreport r WHERE r.BikeID = b.BikeID ORDER BY r.ReportDate DESC LIMIT 1) = ?";
  $params[] = $statusFilter;
}

// Order clause
if ($orderBy === 'recent') {
  $orderSql = "(SELECT r.ReportDate FROM tblreport r WHERE r.BikeID = b.BikeID ORDER BY r.ReportDate DESC LIMIT 1) DESC";
} else {
  $orderSql = 'b.DateRegistered DESC';
}

$sql = "SELECT b.BikeID, b.Brand, b.Model, b.MPN, b.Colour,
      o.OwnerID, o.Fname, o.Lname,
      (SELECT r.Status FROM tblreport r WHERE r.BikeID = b.BikeID ORDER BY r.ReportDate DESC LIMIT 1) AS ReportStatus,
      (SELECT r.ReportDate FROM tblreport r WHERE r.BikeID = b.BikeID ORDER BY r.ReportDate DESC LIMIT 1) AS ReportDate
   FROM tblbike b
   JOIN tblowner o ON b.OwnerID = o.OwnerID";

if (!empty($where)) {
  $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY ' . $orderSql;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bikes = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>All Bikes — Police View</title>
  <link rel="stylesheet" href="../assets/css/stylesheet.css">
  <style>
    .container{max-width:1200px;margin:2rem auto;padding:1rem}
    .panel{background:#0f172a;color:#e2e8f0;padding:1.25rem;border-radius:12px}
    table{width:100%;border-collapse:collapse;margin-top:1rem}
    th,td{padding:0.75rem;border-bottom:1px solid #1e293b;text-align:left}
    th{color:#a5b4fc}
    .badge{display:inline-block;padding:0.35rem 0.6rem;border-radius:999px;font-weight:700}
    .missing{background:#ef4444;color:#fff}
    .ok{background:#10b981;color:#fff}
    .none{background:#6b7280;color:#fff}
  </style>
</head>
<body>
  <div id="navbar-container"></div>

  <main class="container">
    <div class="panel">
      <h1>All Bikes</h1>
      <p class="muted">List of all registered bikes with owner and latest report status.</p>

      <form id="filters" method="get" style="margin:1rem 0;display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
        <label>Owner:
          <select name="owner_id">
            <option value="0">All</option>
            <?php foreach ($owners as $ow): ?>
              <option value="<?=htmlspecialchars($ow['OwnerID'])?>" <?=($ownerFilter == $ow['OwnerID'])? 'selected' : ''?>><?=htmlspecialchars($ow['Fname'] . ' ' . $ow['Lname'])?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Bike:
          <input type="text" name="bike" placeholder="brand, model or mpn" value="<?=htmlspecialchars($bikeQ)?>">
        </label>

        <label>Reported Missing:
          <select name="missing">
            <option value="all" <?=($missingFilter==='all')? 'selected' : ''?>>All</option>
            <option value="yes" <?=($missingFilter==='yes')? 'selected' : ''?>>Yes</option>
            <option value="no" <?=($missingFilter==='no')? 'selected' : ''?>>No</option>
          </select>
        </label>

        <label>Status:
          <select name="status">
            <option value="">Any</option>
            <?php foreach ($statuses as $st): ?>
              <option value="<?=htmlspecialchars($st)?>" <?=($statusFilter===$st)? 'selected' : ''?>><?=htmlspecialchars($st)?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Sort By:
          <select name="order">
            <option value="registered" <?=($orderBy==='registered')? 'selected' : ''?>>Date Registered</option>
            <option value="recent" <?=($orderBy==='recent')? 'selected' : ''?>>Most Recently Updated</option>
          </select>
        </label>

        <div style="margin-left:auto;display:flex;gap:0.5rem;">
          <button type="submit" class="nav-button">Apply</button>
          <a href="police_bikes.php" class="nav-button">Reset</a>
        </div>
      </form>

      <table>
        <thead>
          <tr>
            <th>Bike</th>
            <th>Owner</th>
            <th>Reported Missing</th>
            <th>Report Status</th>
            <th>Last Report Date</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
            <?php foreach ($bikes as $b):
              $status = $b['ReportStatus'];
              // If there is a report status at all, show Reported Missing = YES
              $isMissing = !empty($status);
            ?>
            <tr>
              <td><strong><?php echo htmlspecialchars($b['Brand'] . ' ' . $b['Model']); ?></strong><br><span class="muted">MPN: <?php echo htmlspecialchars($b['MPN'] ?? '—'); ?> · Colour: <?php echo htmlspecialchars($b['Colour'] ?? '—'); ?></span></td>
              <td><?php echo htmlspecialchars($b['Fname'] . ' ' . $b['Lname']); ?></td>
              <td><?php if ($isMissing): ?><span class="badge missing">YES</span><?php else: ?><span class="badge none">NO</span><?php endif; ?></td>
              <td><?php echo $status ? htmlspecialchars($status) : '<span class="badge none">No reports</span>'; ?></td>
              <td><?php echo $b['ReportDate'] ? htmlspecialchars(date('j M Y, H:i', strtotime($b['ReportDate']))) : '—'; ?></td>
              <td><a href="report_details.php?id=<?php echo $b['BikeID']; ?>" class="nav-button" style="text-decoration:none;">View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>

  <script src="../assets/js/nav.js"></script>
  <script src="../assets/js/menubar.js"></script>
</body>
</html>
