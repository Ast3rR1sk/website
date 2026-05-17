<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$username = htmlspecialchars($_SESSION['username']);
?>

<!DOCTYPE html>
<head>
    <title>Dashboard - Kate's Aquatics</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="stylesheet.css">
    <link href="https://fonts.googleapis.com/css2?family=Odibee+Sans&display=swap" rel="stylesheet">    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <style>
        .dashboard-container {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            color: #e7e9ec;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #726da8;
        }

        .dashboard-header h1 {
            color: #a0d2db;
            font-family: 'Odibee Sans', cursive;
            font-size: 2.5rem;
            margin: 0;
        }

        .logout-btn {
            padding: 0.75rem 1.5rem;
            background-color: #726da8;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.3s;
        }

        .logout-btn:hover {
            background-color: #a0d2db;
            color: #726da8;
        }

        .welcome-message {
            background-color: #2a2a2a;
            padding: 2rem;
            border-radius: 8px;
            border-left: 4px solid #a0d2db;
            margin-bottom: 2rem;
        }

        .welcome-message p {
            font-size: 1.2rem;
            color: #a0d2db;
            margin: 0;
            font-family: 'Poppins', sans-serif;
        }

        .dashboard-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .dashboard-card {
            background-color: #2a2a2a;
            padding: 1.5rem;
            border-radius: 8px;
            border-top: 3px solid #726da8;
            transition: transform 0.3s, border-color 0.3s;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            border-top-color: #a0d2db;
        }

        .dashboard-card h3 {
            color: #a0d2db;
            margin-top: 0;
            font-family: 'Poppins', sans-serif;
        }

        .dashboard-card p {
            color: #cccccc;
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">Kate's Aquatics</div>
        <button id="menubar" class="menu-toggle">&#9776;</button>
        <div id="linkset" class="links">
            <a href="index.html">Home</a>
            <a href="Beginners.html">Beginners</a>
            <a href="Experts.html">Experts</a>
            <a href="Shops.html">Shops</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Dashboard</h1>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="welcome-message">
            <p>Welcome back, <strong><?php echo $username; ?></strong>! 🐠</p>
        </div>

        <div class="dashboard-content">
            <div class="dashboard-card">
                <h3>My Profile</h3>
                <p>View and manage your account information, email, and preferences.</p>
            </div>

            <div class="dashboard-card">
                <h3>My Orders</h3>
                <p>Check the status of your aquatics orders and view past purchases.</p>
            </div>

            <div class="dashboard-card">
                <h3>Favorite Items</h3>
                <p>View your bookmarked items and wishlist from our shop.</p>
            </div>

            <div class="dashboard-card">
                <h3>Learning Path</h3>
                <p>Continue your aquatics learning journey with personalized recommendations.</p>
            </div>
        </div>
    </div>

    <script src="menubar.js"></script>
</body>
</html>
