<?php
/**
 * Extend Session AJAX
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';

header('Content-Type: application/json');

Security::startSession();

if (isLoggedIn()) {
    $_SESSION['last_activity'] = time();
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
}
