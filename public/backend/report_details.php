<?php

/**
 * report_details.php
 *
 * Displays detailed information for a single report, including
 * associated bike data and updates. Ensures the logged-in owner
 * has access to the requested report.
 */

session_start();

require __DIR__ . '/db_config.php';

$reportID = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($reportID <= 0) {
    http_response_code(400);
    echo "Invalid report id.";
    exit;
}

// Fetch report with bike info
$stmt = $pdo->prepare(
    "SELECT r.ReportID, r.ReportDate, r.ReportLatitude, r.ReportLongitude, r.Status, r.Description,
            b.BikeID, b.Brand, b.Model, b.MPN, b.Colour, b.OwnerID
     FROM tblreport r
     JOIN tblbike b ON r.BikeID = b.BikeID
     WHERE r.ReportID = ?"
);
$stmt->execute([$reportID]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$report) {
    http_response_code(404);
    echo "Report not found.";
    exit;
}

// Ensure the logged-in user is the owner of the bike
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner' || !isset($_SESSION['user_id']) || intval($_SESSION['user_id']) !== intval($report['OwnerID'])) {
    http_response_code(403);
    echo "Forbidden. You don't have access to this report.";
    exit;
}

// Fetch updates
$uStmt = $pdo->prepare(
    "SELECT u.UpdateID, u.UpdateTitle, u.UpdateDesc, u.Timestamp, o.Fname, o.Lname
     FROM tblupdate u
     LEFT JOIN tblofficer o ON u.OfficerID = o.OfficerID
     WHERE u.ReportID = ?
     ORDER BY u.Timestamp ASC"
);
$uStmt->execute([$reportID]);
$updates = $uStmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Report #<?php echo htmlspecialchars($report['ReportID']); ?> — Bike Registry</title>
    <link rel="stylesheet" href="../assets/css/stylesheet.css">
    <style>
      .container { max-width:1100px; margin:2rem auto; padding:1rem; }
      .panel { background: #fff; padding:1.25rem; border-radius:14px; box-shadow:0 18px 40px rgba(0,0,0,0.06); color:#0f172a; }
      .muted { color:#64748b; }
      .updates { margin-top:1rem; display:grid; gap:0.75rem; }
      .update { padding:0.9rem; border-radius:12px; background:#f8fafc; border:1px solid #e2e8f0; }
      .update h4 { margin:0 0 0.5rem 0; }
      .meta { font-size:0.9rem; color:#475569; }
    </style>
  </head>
  <body>
    <div id="navbar-container"></div>

    <main class="container">
      <div class="panel">
        <h1>Report Details</h1>
        <p class="muted">Report #: <?php echo htmlspecialchars($report['ReportID']); ?> — <?php echo htmlspecialchars(date('j M Y, H:i', strtotime($report['ReportDate']))); ?></p>

        <h2 style="margin-top:1rem;">Status: <?php echo htmlspecialchars($report['Status']); ?></h2>

        <section style="display:grid;grid-template-columns:1fr 320px;gap:1rem;align-items:start;margin-top:1rem;">
          <div>
            <h3>Report information</h3>
            <p class="meta">Last seen: <?php echo htmlspecialchars($report['ReportLatitude'] . ', ' . $report['ReportLongitude']); ?></p>
            <p style="margin-top:0.75rem;"><strong>Description</strong><br><?php echo nl2br(htmlspecialchars($report['Description'])); ?></p>
          </div>

          <aside>
            <h3>Bike</h3>
            <p><strong><?php echo htmlspecialchars($report['Brand'] . ' ' . $report['Model']); ?></strong></p>
            <p class="meta">MPN: <?php echo htmlspecialchars($report['MPN'] ?? '—'); ?></p>
            <p class="meta">Colour: <?php echo htmlspecialchars($report['Colour'] ?? '—'); ?></p>
          </aside>
        </section>

        <section class="updates">
          <h3 style="margin-top:1rem;">Police / Officer updates</h3>
          <?php if (empty($updates)): ?>
            <div class="muted">No updates have been posted yet.</div>
          <?php else: ?>
            <?php foreach ($updates as $u): ?>
              <div class="update">
                <h4><?php echo htmlspecialchars($u['UpdateTitle']); ?></h4>
                <div class="meta"><?php echo htmlspecialchars($u['Fname'] . ' ' . $u['Lname']); ?> — <?php echo htmlspecialchars(date('j M Y, H:i', strtotime($u['Timestamp']))); ?></div>
                <p style="margin-top:0.5rem;"><?php echo nl2br(htmlspecialchars($u['UpdateDesc'])); ?></p>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </section>

        <div style="margin-top:1.25rem;">
          <button onclick="window.history.back()" style="padding:0.6rem 0.9rem;border-radius:10px;border:none;background:#16318c;color:#fff;">Back</button>
        </div>
      </div>
    </main>

    <script src="../assets/js/nav.js"></script>
    <script src="../assets/js/menubar.js"></script>
  </body>
</html>
