<?php
/**
 * Dashboard Stats AJAX
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

Security::startSession();

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$db = Database::getInstance();

$stats = [
    'total_employees' => $db->fetchValue("SELECT COUNT(*) FROM employees WHERE status = 'active'"),
    'present_today' => $db->fetchValue("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status IN ('present', 'late')"),
    'absent_today' => $db->fetchValue("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status = 'absent'"),
    'leave_pending' => $db->fetchValue("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'")
];

echo json_encode($stats);
