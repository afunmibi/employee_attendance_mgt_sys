<?php
/**
 * Main Entry Point / Index
 */

require_once __DIR__ . '/config/environment.php';
require_once __DIR__ . '/includes/Security.php';
require_once __DIR__ . '/includes/functions.php';

Security::startSession();

// Redirect based on login status and role
if (isLoggedIn()) {
    $user = getCurrentUser();
    if ($user && isset($user['role'])) {
        switch ($user['role']) {
            case 'admin':
            case 'manager':
                Security::redirect(APP_URL . '/admin/dashboard.php');
                break;
            case 'employee':
            default:
                Security::redirect(APP_URL . '/employee/dashboard.php');
                break;
        }
    } else {
        // User is logged in but getCurrentUser failed - likely database issue
        Security::redirect(APP_URL . '/auth/login.php?error=db');
    }
} else {
    Security::redirect(APP_URL . '/auth/login.php');
}
