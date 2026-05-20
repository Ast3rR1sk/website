<?php

session_start();
header('Content-Type: application/json');

if (isset($_SESSION['user_type'])) {
    echo json_encode([
        'logged_in' => true,
        'user_type' => $_SESSION['user_type'],
        'user_name' => $_SESSION['user_name'] ?? null
    ]);
} else {
    echo json_encode([
        'logged_in' => false,
        'user_type' => null,
        'user_name' => null
    ]);
}
