<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'bikeregistry');

// Create connection (wrap in try/catch because mysqli may throw an exception)
mysqli_report(MYSQLI_REPORT_OFF);
$conn = null;
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        error_log('DB connection failed: ' . $conn->connect_error);
        $db_connect_error = $conn->connect_error;
    } else {
        // Set charset to UTF-8 only when connected
        $conn->set_charset('utf8');
    }
} catch (mysqli_sql_exception $e) {
    error_log('DB connection exception: ' . $e->getMessage());
    $db_connect_error = $e->getMessage();
    $conn = null;
}

require_once __DIR__ . '/db_handler.php';
?> 
