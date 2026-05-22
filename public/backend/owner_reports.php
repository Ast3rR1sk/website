<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    header('Location: ../frontend/login.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - Bike Registry</title>

    <link rel="stylesheet" href="../assets/css/all.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Leaflet Map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
</head>

<body>
<header class="site-header">
    <div class="nav-buttons">
        <button class="nav-button" onclick="window.location.href='../frontend/index.html'">Home</button>
        <button class="nav-button" onclick="window.location.href='owner_bikes.php'">My Bikes</button>
    </div>
    <div class="profile-icon" onclick="window.location.href='../frontend/owner_profile.html'">👤</div>
</header>

<main class="main-panel">
    <div class="summary">
        <div>
            <h1>My Reports</h1>
            <p>View and submit reports for your registered bikes.</p>
        </div>
        <div id="currentDate"></div>
    </div>

    <!-- REPORT LIST -->
    <div class="report-card">
        <h2>Submitted Reports</h2>
        <ul class="report-list" id="reportList">
            <li style="color:#64748b;">Loading reports...</li>
        </ul>
    </div>

    <!-- NEW REPORT FORM -->
    <div class="report-card">
        <button class="register-toggle" id="toggleReport">
            Enter New Report
            <span>Click here to submit a new report</span>
        </button>

        <form class="register-form" id="reportForm">
            <div class="form-fields">
                <div class="field">
                    <label>Bike ID</label>
                    <select name="bike_id" id="bikeDropdown">
                        <option value="">Select your bike</option>
                    </select>
                </div>

                <div class="field" style="grid-column: span 2;">
                    <label>Description</label>
                    <textarea name="description" placeholder="Describe the incident..."></textarea>
                </div>

                <!-- MAP PICKER -->
                <div class="field" style="grid-column: span 2;">
                    <label>Last Seen Location</label>

                    <div class="field">
                        <input name="location" placeholder="e.g. Cheltenham Town Centre">
                    </div>

                    <button type="button" id="searchLocationBtn" style="margin-top:0.5rem;">
                        Search Location
                    </button>

                    <div id="map"></div>

                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit">Submit Report</button>
            </div>
        </form>
    </div>
</main>

<script>
document.getElementById("currentDate").textContent =
    new Date().toLocaleDateString("en-GB");

document.getElementById("toggleReport").addEventListener("click", () => {
    const form = document.getElementById("reportForm");
    form.classList.toggle("active");
});

/* -----------------------------
   MAP INITIALISATION
------------------------------*/
let map, marker;

function initMap() {
    map = L.map('map').setView([51.899, -2.078], 13); // Cheltenham default

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19
    }).addTo(map);

    map.on("click", (e) => {
        placeMarker(e.latlng.lat, e.latlng.lng);
    });
}

async function placeMarker(lat, lng) {
    if (marker) map.removeLayer(marker);

    marker = L.marker([lat, lng]).addTo(map);

    document.getElementById("latitude").value = lat;
    document.getElementById("longitude").value = lng;

    // Auto-fill location field
    const locationField = document.querySelector("input[name='location']");
    const readableLocation = await reverseGeocode(lat, lng);
    locationField.value = readableLocation;
}


/* -----------------------------
   SEARCH POSTCODE / W3W
------------------------------*/
document.getElementById("searchLocationBtn").addEventListener("click", async () => {
    const postcode = document.getElementById("postcodeInput").value.trim();
    const w3w = document.getElementById("w3wInput").value.trim();

    if (postcode) {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${postcode}`);
        const data = await res.json();
        if (data.length) {
            placeMarker(data[0].lat, data[0].lon);
            map.setView([data[0].lat, data[0].lon], 16);
        }
    }

    if (w3w) {
        const res = await fetch(`https://api.what3words.com/v3/convert-to-coordinates?words=${w3w}&key=YOUR_W3W_API_KEY`);
        const data = await res.json();
        if (data.coordinates) {
            placeMarker(data.coordinates.lat, data.coordinates.lng);
            map.setView([data.coordinates.lat, data.coordinates.lng], 16);
        }
    }
});

document.addEventListener("DOMContentLoaded", initMap);

/* -----------------------------
   LOAD REPORT LIST
------------------------------*/
async function loadReports() {
    const res = await fetch("owner_reports_api.php");
    const data = await res.json();

    if (!data.success) {
        reportList.innerHTML = `<li style="color:#f43f5e;">${data.message}</li>`;
        return;
    }

    reportList.innerHTML = data.reports.map(r => `
        <li class="report-item" onclick="window.location.href='report_details.php?id=${r.ReportID}'">
            <div class="report-meta">
                <strong>${r.Brand} ${r.Model}</strong>
                <span>${new Date(r.ReportDate).toLocaleDateString("en-GB")}</span>
            </div>
        </li>
    `).join('');
}

loadReports();

async function loadBikeDropdown() {
    const res = await fetch("owner_bikes_list_api.php");
    const data = await res.json();

    if (!data.success) return;

    const dropdown = document.getElementById("bikeDropdown");

    dropdown.innerHTML = `
        <option value="">Select your bike</option>
    `;

    data.bikes.forEach(bike => {
        dropdown.innerHTML += `
            <option value="${bike.BikeID}">
                ${bike.Brand} ${bike.Model}
            </option>
        `;
    });
}

document.addEventListener("DOMContentLoaded", loadBikeDropdown);


document.getElementById("reportForm").addEventListener("submit", async (e) => {
    e.preventDefault();

    const formData = new FormData(document.getElementById("reportForm"));

    const res = await fetch("owner_submit_report_api.php", {
        method: "POST",
        body: formData
    });

    const data = await res.json();

    if (!data.success) {
        alert(data.message);
        return;
    }

    alert("Report submitted successfully!");
    loadReports(); // refresh list
    document.getElementById("reportForm").reset();
});

async function reverseGeocode(lat, lng) {
    try {
        const res = await fetch(
            `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`
        );
        const data = await res.json();

        if (data && data.display_name) {
            return data.display_name;
        }
    } catch (e) {
        console.error("Reverse geocode failed", e);
    }
    return `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
}


</script>

</body>
</html>
