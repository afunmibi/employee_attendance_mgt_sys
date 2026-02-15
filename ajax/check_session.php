<?php
/**
 * Check Session AJAX
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';

header('Content-Type: application/json');

Security::startSession();

$remaining = SESSION_LIFETIME;
if (isset($_SESSION['last_activity'])) {
    $remaining = SESSION_LIFETIME - (time() - $_SESSION['last_activity']);
}

echo json_encode(['remaining' => $remaining]);
