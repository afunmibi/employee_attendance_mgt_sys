<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Auth.php';

Security::startSession();

// Logout user
Auth::logout();

// Redirect to login
header('Location: login.php?logout=1');
exit();
