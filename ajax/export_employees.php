<?php
/**
 * Export Employees to CSV
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();

// Check authentication and authorization
if (!isLoggedIn() || !hasAnyRole(['admin', 'manager'])) {
    http_response_code(403);
    exit('Access denied');
}

$db = Database::getInstance();

// Build query with filters (same as employees.php list view)
$whereClause = "WHERE e.status != 'terminated'";
$params = [];
$paramTypes = '';

// Apply filters from GET parameters
if (!empty($_GET['department'])) {
    $whereClause .= " AND e.department_id = ?";
    $params[] = (int)$_GET['department'];
    $paramTypes .= 'i';
}

if (!empty($_GET['status'])) {
    $whereClause .= " AND e.status = ?";
    $params[] = $_GET['status'];
    $paramTypes .= 's';
}

if (!empty($_GET['search'])) {
    $whereClause .= " AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.email LIKE ? OR e.employee_code LIKE ?)";
    $searchTerm = '%' . $_GET['search'] . '%';
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $paramTypes .= 'ssss';
}

// Get all employees matching filters (no pagination for export)
$sql = "SELECT e.id, e.employee_code, e.first_name, e.last_name, e.email, e.phone, 
               d.name as department_name, e.position, e.join_date, e.status,
               (SELECT COUNT(*) FROM attendance a WHERE a.employee_id = e.id AND a.date = CURDATE()) as has_attendance_today,
               (SELECT COUNT(*) FROM attendance a WHERE a.employee_id = e.id AND a.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as attendance_30_days
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        $whereClause
        ORDER BY e.created_at DESC";

$employees = $db->select($sql, $params);

if (!$employees) {
    $employees = [];
}

// Set CSV headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="employees_' . date('Y-m-d_His') . '.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Write BOM for Excel UTF-8 compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV Headers
$headers = [
    'Employee ID',
    'Employee Code',
    'First Name',
    'Last Name',
    'Email',
    'Phone',
    'Department',
    'Position',
    'Join Date',
    'Status',
    'Attendance Today',
    'Attendance (Last 30 Days)'
];

fputcsv($output, $headers);

// Write employee data
foreach ($employees as $employee) {
    fputcsv($output, [
        $employee['id'],
        $employee['employee_code'],
        $employee['first_name'],
        $employee['last_name'],
        $employee['email'],
        $employee['phone'],
        $employee['department_name'] ?? 'N/A',
        $employee['position'],
        formatDate($employee['join_date']),
        ucfirst($employee['status']),
        ($employee['has_attendance_today'] > 0 ? 'Yes' : 'No'),
        $employee['attendance_30_days']
    ]);
}

fclose($output);
exit;
?>
