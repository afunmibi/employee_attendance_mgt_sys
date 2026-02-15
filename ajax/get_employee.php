<?php
/**
 * Get Employee AJAX
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

Security::startSession();

if (!isLoggedIn() || !hasAnyRole(['admin', 'manager'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

$employeeId = (int)($_GET['id'] ?? 0);

if (!$employeeId) {
    echo json_encode(['error' => 'Invalid employee ID']);
    exit();
}

$db = Database::getInstance();
$employee = $db->fetchOne(
    "SELECT * FROM employees WHERE id = ?",
    [$employeeId],
    'i'
);

if ($employee) {
    echo json_encode($employee);
} else {
    echo json_encode(['error' => 'Employee not found']);
}
