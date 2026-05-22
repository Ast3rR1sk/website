<?php

/**
 * db_config.php
 *
 * Database configuration and PDO connection.
 *
 * - Loads environment variables via vlucas/phpdotenv.
 * - Defines DB_* constants used across the application.
 * - Creates a configured PDO instance available as `$pdo`.
 *
 * Security note: Detailed exception messages are output here for
 * development; in production they should be logged instead.
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2));
$dotenv->load();

define('DB_HOST', $_ENV['DB_HOST']);
define('DB_USER', $_ENV['DB_USER']);
define('DB_PASS', $_ENV['DB_PASS']);
define('DB_NAME', $_ENV['DB_NAME']);

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

try {
    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // In production you’d usually log this instead of echoing
    die('Database connection failed: ' . $e->getMessage());
}
