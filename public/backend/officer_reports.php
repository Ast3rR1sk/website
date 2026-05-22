<?php

/**
 * officer_reports.php
 *
 * Officer-facing page that lists all reports. Verifies officer session
 * and loads client-side scripts which call `officer_reports_api.php`.
 */

session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'officer') {
    header("Location: login.html");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Officer – All Reports</title>
    <link rel="stylesheet" href="../assets/css/officer_reports.css">
</head>
<body>

<div class="container">
    <h1>All Reports</h1>

    <div id="reportsContainer" class="card-list"></div>
</div>

<script>
async function loadReports() {
    const res = await fetch("../backend/officer_reports_api.php");
    const data = await res.json();

    if (!data.success) {
        document.getElementById("reportsContainer").innerHTML = "<p>Error loading reports</p>";
        return;
    }

    const html = data.reports.map(r => `
        <div class="card">
            <h2>${r.Brand} ${r.Model}</h2>
            <p><strong>Owner:</strong> ${r.OwnerName}</p>
            <p><strong>Reported:</strong> ${r.ReportDate}</p>
            <p><strong>Last Seen:</strong> ${r.ReportLatitude}, ${r.ReportLongitude}</p>
            <p><strong>Description:</strong> ${r.Description}</p>
        </div>
    `).join("");

    document.getElementById("reportsContainer").innerHTML = html;
}

loadReports();
</script>

</body>
</html>
