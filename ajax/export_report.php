<?php
/**
 * Export Reports to Excel/PDF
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
$format = $_GET['format'] ?? 'excel'; // excel or pdf
$reportType = $_GET['type'] ?? 'daily';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$departmentId = $_GET['department_id'] ?? '';
$employeeId = $_GET['employee_id'] ?? '';

// Generate report data based on type
$reportData = [];
$title = '';

switch ($reportType) {
    case 'daily':
        $title = 'Daily Attendance Report';
        $reportData = $db->select(
            "SELECT a.date,
                    COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) as present,
                    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
                    COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late,
                    COUNT(CASE WHEN a.status = 'half-day' THEN 1 END) as half_day,
                    COUNT(CASE WHEN a.status = 'on-leave' THEN 1 END) as on_leave,
                    COUNT(*) as total
             FROM attendance a
             WHERE a.date BETWEEN ? AND ?
             GROUP BY a.date
             ORDER BY a.date DESC",
            [$startDate, $endDate],
            'ss'
        );
        break;
        
    case 'employee':
        $title = 'Employee Attendance Report';
        $where = "WHERE a.date BETWEEN ? AND ?";
        $params = [$startDate, $endDate];
        $paramTypes = 'ss';
        
        if ($departmentId) {
            $where .= " AND e.department_id = ?";
            $params[] = $departmentId;
            $paramTypes .= 'i';
        }
        
        if ($employeeId) {
            $where .= " AND e.id = ?";
            $params[] = $employeeId;
            $paramTypes .= 'i';
        }
        
        $reportData = $db->select(
            "SELECT e.employee_code,
                    CONCAT(e.first_name, ' ', e.last_name) as employee_name,
                    d.name as department,
                    COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) as present_days,
                    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_days,
                    COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late_days,
                    COUNT(CASE WHEN a.status = 'half-day' THEN 1 END) as half_days,
                    COUNT(CASE WHEN a.status = 'on-leave' THEN 1 END) as leave_days,
                    SUM(a.work_hours) as total_hours
             FROM employees e
             LEFT JOIN departments d ON e.department_id = d.id
             LEFT JOIN attendance a ON e.id = a.employee_id $where
             WHERE e.status = 'active'
             GROUP BY e.id
             ORDER BY employee_name",
            $params
        );
        break;
        
    case 'department':
        $title = 'Department Attendance Report';
        $reportData = $db->select(
            "SELECT d.name as department,
                    COUNT(DISTINCT e.id) as total_employees,
                    COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) as present,
                    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
                    COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late,
                    COUNT(CASE WHEN a.status = 'half-day' THEN 1 END) as half_day,
                    COUNT(CASE WHEN a.status = 'on-leave' THEN 1 END) as on_leave,
                    ROUND(COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) * 100 / COUNT(*), 2) as attendance_percentage
             FROM departments d
             LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'active'
             LEFT JOIN attendance a ON e.id = a.employee_id AND a.date BETWEEN ? AND ?
             GROUP BY d.id
             ORDER BY d.name",
            [$startDate, $endDate],
            'ss'
        );
        break;
        
    default:
        $reportData = [];
}

if ($format === 'excel') {
    // Export to Excel (CSV format)
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $title) . '_' . date('Y-m-d_His') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // BOM for Excel UTF-8 compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Title and date range
    fputcsv($output, [$title]);
    fputcsv($output, ['From: ' . formatDate($startDate) . ' To: ' . formatDate($endDate)]);
    fputcsv($output, []);
    
    // Headers based on report type
    if ($reportType === 'daily') {
        $headers = ['Date', 'Present', 'Absent', 'Late', 'Half Day', 'On Leave', 'Total'];
        fputcsv($output, $headers);
        
        foreach ($reportData as $row) {
            fputcsv($output, [
                formatDate($row['date']),
                $row['present'],
                $row['absent'],
                $row['late'],
                $row['half_day'],
                $row['on_leave'],
                $row['total']
            ]);
        }
    } elseif ($reportType === 'employee') {
        $headers = ['Employee Code', 'Employee Name', 'Department', 'Present Days', 'Absent Days', 'Late Days', 'Half Days', 'Leave Days', 'Total Hours'];
        fputcsv($output, $headers);
        
        foreach ($reportData as $row) {
            fputcsv($output, [
                $row['employee_code'],
                $row['employee_name'],
                $row['department'] ?? 'N/A',
                $row['present_days'],
                $row['absent_days'],
                $row['late_days'],
                $row['half_days'],
                $row['leave_days'],
                round($row['total_hours'] ?? 0, 2)
            ]);
        }
    } elseif ($reportType === 'department') {
        $headers = ['Department', 'Total Employees', 'Present', 'Absent', 'Late', 'Half Day', 'On Leave', 'Attendance %'];
        fputcsv($output, $headers);
        
        foreach ($reportData as $row) {
            fputcsv($output, [
                $row['department'],
                $row['total_employees'],
                $row['present'],
                $row['absent'],
                $row['late'],
                $row['half_day'],
                $row['on_leave'],
                $row['attendance_percentage'] . '%'
            ]);
        }
    }
    
    fclose($output);
    
} elseif ($format === 'pdf') {
    // PDF export - using HTML table that can be printed as PDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $title) . '_' . date('Y-m-d_His') . '.pdf"');
    
    // Basic HTML to PDF conversion (using inline HTML)
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #333; }
            .date-range { color: #666; margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #1e1b4b; color: white; padding: 12px; text-align: left; }
            td { padding: 10px; border-bottom: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f9fafb; }
        </style>
    </head>
    <body>
        <h1>' . htmlspecialchars($title) . '</h1>
        <div class="date-range">
            <strong>Report Period:</strong> ' . formatDate($startDate) . ' to ' . formatDate($endDate) . '
        </div>
        <table>
            <thead><tr>';
    
    // Add headers
    if ($reportType === 'daily') {
        $headers = ['Date', 'Present', 'Absent', 'Late', 'Half Day', 'On Leave', 'Total'];
    } elseif ($reportType === 'employee') {
        $headers = ['Employee Code', 'Employee Name', 'Department', 'Present Days', 'Absent Days', 'Late Days', 'Half Days', 'Leave Days', 'Total Hours'];
    } else {
        $headers = ['Department', 'Total Employees', 'Present', 'Absent', 'Late', 'Half Day', 'On Leave', 'Attendance %'];
    }
    
    foreach ($headers as $header) {
        $html .= '<th>' . htmlspecialchars($header) . '</th>';
    }
    
    $html .= '</tr></thead><tbody>';
    
    // Add data rows
    foreach ($reportData as $row) {
        $html .= '<tr>';
        if ($reportType === 'daily') {
            $html .= '<td>' . formatDate($row['date']) . '</td>';
            $html .= '<td>' . $row['present'] . '</td>';
            $html .= '<td>' . $row['absent'] . '</td>';
            $html .= '<td>' . $row['late'] . '</td>';
            $html .= '<td>' . $row['half_day'] . '</td>';
            $html .= '<td>' . $row['on_leave'] . '</td>';
            $html .= '<td>' . $row['total'] . '</td>';
        } elseif ($reportType === 'employee') {
            $html .= '<td>' . htmlspecialchars($row['employee_code']) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['employee_name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['department'] ?? 'N/A') . '</td>';
            $html .= '<td>' . $row['present_days'] . '</td>';
            $html .= '<td>' . $row['absent_days'] . '</td>';
            $html .= '<td>' . $row['late_days'] . '</td>';
            $html .= '<td>' . $row['half_days'] . '</td>';
            $html .= '<td>' . $row['leave_days'] . '</td>';
            $html .= '<td>' . round($row['total_hours'] ?? 0, 2) . '</td>';
        } else {
            $html .= '<td>' . htmlspecialchars($row['department']) . '</td>';
            $html .= '<td>' . $row['total_employees'] . '</td>';
            $html .= '<td>' . $row['present'] . '</td>';
            $html .= '<td>' . $row['absent'] . '</td>';
            $html .= '<td>' . $row['late'] . '</td>';
            $html .= '<td>' . $row['half_day'] . '</td>';
            $html .= '<td>' . $row['on_leave'] . '</td>';
            $html .= '<td>' . $row['attendance_percentage'] . '%</td>';
        }
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table>
        <div style="margin-top: 40px; color: #999; font-size: 12px;">
            <p>Generated on ' . date('Y-m-d H:i:s') . '</p>
        </div>
    </body>
    </html>';
    
    echo $html;
}

exit;
?>
