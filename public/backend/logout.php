<?php

/**
 * logout.php
 *
 * Ends a traditional session-based login by clearing session data
 * and redirecting the user to the login page.
 */

session_start();
session_destroy();
header('Location: ../frontend/login.html');
exit;
