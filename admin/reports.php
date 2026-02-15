<?php
/**
 * Reports Page
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();
requireAnyRole(['admin', 'manager']);

$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();

// Get filter parameters
$reportType = $_GET['type'] ?? 'daily';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$departmentId = $_GET['department_id'] ?? '';
$employeeId = $_GET['employee_id'] ?? '';

// Generate report data based on type
$reportData = [];
$summary = [];

switch ($reportType) {
    case 'daily':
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
        $where = "WHERE a.date BETWEEN ? AND ?";
        $params = [$startDate, $endDate];
        
        if ($departmentId) {
            $where .= " AND e.department_id = ?";
            $params[] = $departmentId;
        }
        
        if ($employeeId) {
            $where .= " AND e.id = ?";
            $params[] = $employeeId;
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
                    SUM(a.work_hours) as total_hours,
                    COUNT(a.id) as total_days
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
        $reportData = $db->select(
            "SELECT d.name as department,
                    COUNT(DISTINCT e.id) as total_employees,
                    COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) as present_days,
                    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_days,
                    ROUND(AVG(CASE WHEN a.status IN ('present', 'late') THEN 1 ELSE 0 END) * 100, 2) as attendance_rate
             FROM departments d
             LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'active'
             LEFT JOIN attendance a ON e.id = a.employee_id AND a.date BETWEEN ? AND ?
             GROUP BY d.id
             ORDER BY attendance_rate DESC",
            [$startDate, $endDate],
            'ss'
        );
        break;
        
    case 'late':
        $reportData = $db->select(
            "SELECT a.date,
                    CONCAT(e.first_name, ' ', e.last_name) as employee_name,
                    e.employee_code,
                    d.name as department,
                    a.check_in,
                    a.notes
             FROM attendance a
             JOIN employees e ON a.employee_id = e.id
             LEFT JOIN departments d ON e.department_id = d.id
             WHERE a.status = 'late'
             AND a.date BETWEEN ? AND ?
             ORDER BY a.date DESC",
            [$startDate, $endDate],
            'ss'
        );
        break;
        
    case 'leave':
        $reportData = $db->select(
            "SELECT lt.name as leave_type,
                    COUNT(*) as total_requests,
                    COUNT(CASE WHEN lr.status = 'approved' THEN 1 END) as approved,
                    COUNT(CASE WHEN lr.status = 'rejected' THEN 1 END) as rejected,
                    COUNT(CASE WHEN lr.status = 'pending' THEN 1 END) as pending,
                    SUM(lr.total_days) as total_days
             FROM leave_requests lr
             JOIN leave_types lt ON lr.leave_type_id = lt.id
             WHERE lr.created_at BETWEEN ? AND ?
             GROUP BY lt.id
             ORDER BY total_requests DESC",
            [$startDate . ' 00:00:00', $endDate . ' 23:59:59'],
            'ss'
        );
        break;
}

// Get departments and employees for filters
$departments = $db->select("SELECT id, name FROM departments ORDER BY name");
$employees = $db->select("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM employees WHERE status = 'active' ORDER BY first_name");
?>

<!-- Report Filters -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <h5 class="mb-0 fw-bold">
            <i class="fas fa-filter text-primary me-2"></i>Report Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Report Type</label>
                <select name="type" class="form-select">
                    <option value="daily" <?php echo $reportType === 'daily' ? 'selected' : ''; ?>>Daily Summary</option>
                    <option value="employee" <?php echo $reportType === 'employee' ? 'selected' : ''; ?>>By Employee</option>
                    <option value="department" <?php echo $reportType === 'department' ? 'selected' : ''; ?>>By Department</option>
                    <option value="late" <?php echo $reportType === 'late' ? 'selected' : ''; ?>>Late Arrivals</option>
                    <option value="leave" <?php echo $reportType === 'leave' ? 'selected' : ''; ?>>Leave Summary</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>">
            </div>
            
            <?php if ($reportType === 'employee'): ?>
            <div class="col-md-2">
                <label class="form-label">Department</label>
                <select name="department_id" class="form-select">
                    <option value="">All</option>
                    <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>" <?php echo $departmentId == $dept['id'] ? 'selected' : ''; ?>>
                        <?php echo $dept['name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Employee</label>
                <select name="employee_id" class="form-select">
                    <option value="">All Employees</option>
                    <?php foreach ($employees as $emp): ?>
                    <option value="<?php echo $emp['id']; ?>" <?php echo $employeeId == $emp['id'] ? 'selected' : ''; ?>>
                        <?php echo $emp['name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Generate
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Export Buttons -->
<div class="mb-4 text-end">
    <button class="btn btn-success" onclick="exportToExcel()">
        <i class="fas fa-file-excel me-2"></i>Export Excel
    </button>
    <button class="btn btn-danger" onclick="exportToPDF()">
        <i class="fas fa-file-pdf me-2"></i>Export PDF
    </button>
    <button class="btn btn-secondary" onclick="window.print()">
        <i class="fas fa-print me-2"></i>Print
    </button>
</div>

<!-- Report Table -->
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold">
            <i class="fas fa-table text-info me-2"></i>
            <?php echo ucfirst($reportType); ?> Report
        </h5>
        <span class="text-muted"><?php echo formatDate($startDate); ?> - <?php echo formatDate($endDate); ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="reportTable">
                <thead class="table-light">
                    <?php switch($reportType):
                        case 'daily': ?>
                        <tr>
                            <th>Date</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Late</th>
                            <th>Half Day</th>
                            <th>On Leave</th>
                            <th>Total</th>
                        </tr>
                        <?php break; ?>
                        
                        <?php case 'employee': ?>
                        <tr>
                            <th>Employee</th>
                            <th>Code</th>
                            <th>Department</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Late</th>
                            <th>Half Day</th>
                            <th>Leave</th>
                            <th>Total Hours</th>
                            <th>Attendance %</th>
                        </tr>
                        <?php break; ?>
                        
                        <?php case 'department': ?>
                        <tr>
                            <th>Department</th>
                            <th>Total Employees</th>
                            <th>Present Days</th>
                            <th>Absent Days</th>
                            <th>Attendance Rate</th>
                        </tr>
                        <?php break; ?>
                        
                        <?php case 'late': ?>
                        <tr>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Code</th>
                            <th>Department</th>
                            <th>Check In Time</th>
                            <th>Notes</th>
                        </tr>
                        <?php break; ?>
                        
                        <?php case 'leave': ?>
                        <tr>
                            <th>Leave Type</th>
                            <th>Total Requests</th>
                            <th>Approved</th>
                            <th>Rejected</th>
                            <th>Pending</th>
                            <th>Total Days</th>
                        </tr>
                        <?php break; ?>
                    <?php endswitch; ?>
                </thead>
                <tbody>
                    <?php if (empty($reportData)): ?>
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2"></i>
                            <p class="mb-0">No data found for the selected criteria</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($reportData as $row): ?>
                        <tr>
                            <?php switch($reportType):
                                case 'daily': ?>
                                <td><?php echo formatDate($row['date']); ?></td>
                                <td class="text-success"><?php echo $row['present']; ?></td>
                                <td class="text-danger"><?php echo $row['absent']; ?></td>
                                <td class="text-warning"><?php echo $row['late']; ?></td>
                                <td class="text-info"><?php echo $row['half_day']; ?></td>
                                <td class="text-primary"><?php echo $row['on_leave']; ?></td>
                                <td class="fw-bold"><?php echo $row['total']; ?></td>
                                <?php break; ?>
                                
                                <?php case 'employee':
                                $attendanceRate = $row['total_days'] > 0 
                                    ? round((($row['present_days'] + $row['half_days'] * 0.5) / $row['total_days']) * 100, 1)
                                    : 0;
                                ?>
                                <td><?php echo $row['employee_name']; ?></td>
                                <td><code><?php echo $row['employee_code']; ?></code></td>
                                <td><?php echo $row['department']; ?></td>
                                <td><?php echo $row['present_days']; ?></td>
                                <td><?php echo $row['absent_days']; ?></td>
                                <td><?php echo $row['late_days']; ?></td>
                                <td><?php echo $row['half_days']; ?></td>
                                <td><?php echo $row['leave_days']; ?></td>
                                <td><?php echo formatNumber($row['total_hours'] ?? 0); ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo $attendanceRate; ?>"></div>
                                        </div>
                                        <span class="small"><?php echo $attendanceRate; ?>%</span>
                                    </div>
                                </td>
                                <?php break; ?>
                                
                                <?php case 'department': ?>
                                <td><?php echo $row['department']; ?></td>
                                <td><?php echo $row['total_employees']; ?></td>
                                <td><?php echo $row['present_days']; ?></td>
                                <td><?php echo $row['absent_days']; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $row['attendance_rate'] >= 90 ? 'success' : ($row['attendance_rate'] >= 75 ? 'warning' : 'danger'); ?>">
                                        <?php echo $row['attendance_rate']; ?>%
                                    </span>
                                </td>
                                <?php break; ?>
                                
                                <?php case 'late': ?>
                                <td><?php echo formatDate($row['date']); ?></td>
                                <td><?php echo $row['employee_name']; ?></td>
                                <td><code><?php echo $row['employee_code']; ?></code></td>
                                <td><?php echo $row['department']; ?></td>
                                <td class="text-warning"><?php echo formatTime($row['check_in']); ?></td>
                                <td><?php echo $row['notes']; ?></td>
                                <?php break; ?>
                                
                                <?php case 'leave': ?>
                                <td><?php echo $row['leave_type']; ?></td>
                                <td><?php echo $row['total_requests']; ?></td>
                                <td class="text-success"><?php echo $row['approved']; ?></td>
                                <td class="text-danger"><?php echo $row['rejected']; ?></td>
                                <td class="text-warning"><?php echo $row['pending']; ?></td>
                                <td><?php echo $row['total_days']; ?></td>
                                <?php break; ?>
                            <?php endswitch; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function exportToExcel() {
    window.location.href = '<?php echo APP_URL; ?>/ajax/export_report.php?format=excel&' + new URLSearchParams(window.location.search);
}

function exportToPDF() {
    window.location.href = '<?php echo APP_URL; ?>/ajax/export_report.php?format=pdf&' + new URLSearchParams(window.location.search);
}

$(document).ready(function() {
    $('#reportTable').DataTable({
        pageLength: 50,
        order: [[0, 'desc']],
        dom: 'Bfrtip',
        buttons: ['copy', 'csv', 'excel', 'pdf']
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>