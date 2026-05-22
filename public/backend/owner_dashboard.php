<?php

/**
 * owner_dashboard.php
 *
 * Frontend dashboard for owners. Verifies the owner session and loads
 * the interactive dashboard UI and supporting scripts/styles.
 */

session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    header("Location: login.html");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Owner Dashboard</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">
        <h2>Welcome, <?php echo $_SESSION['user_name']; ?></h2>

        <nav>
            <button onclick="showSection('profile')">Profile</button>
            <button onclick="showSection('password')">Change Password</button>
            <button onclick="showSection('bikes')">My Bikes</button>
            <button onclick="showSection('reports')">My Reports</button>
            <button onclick="logout()">Logout</button>
        </nav>
    </aside>

    <main class="content">

        <div class="profile-picture-box">
            <img id="profilePreview" src="" alt="Profile Picture">
            <input type="file" id="profileImage" accept="image/*">
            <button type="button" onclick="uploadProfileImage()">Upload Picture</button>
        </div>

        <!-- PROFILE SECTION -->
        <section id="profile" class="section active">
            <h2>Your Profile</h2>
            <form id="profileForm">
                <label>First Name</label>
                <input type="text" id="fname" name="fname" required>

                <label>Last Name</label>
                <input type="text" id="lname" name="lname" required>

                <label>Email</label>
                <input type="email" id="email" name="email" required>

                <button type="submit">Save Changes</button>
            </form>
            <div id="profileMessage"></div>
        </section>

        <!-- PASSWORD SECTION -->
        <section id="password" class="section">
            <h2>Change Password</h2>
            <form id="passwordForm">
                <label>Current Password</label>
                <input type="password" name="current_password" required>

                <label>New Password</label>
                <input type="password" name="new_password" required>

                <button type="submit">Update Password</button>
            </form>
            <div id="passwordMessage"></div>
        </section>

        <!-- BIKES SECTION -->
        <section id="bikes" class="section">
            <h2>My Bikes</h2>
            <div id="bikeList"></div>
        </section>

        <!-- REPORTS SECTION -->
        <section id="reports" class="section">
            <h2>My Reports</h2>
            <div id="reportList"></div>
        </section>

    </main>
</div>

<script src="../assets/js/dashboard.js"></script>
</body>
</html>
