<?php
/**
 * Employee Details View
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();
requireAnyRole(['admin', 'manager']);

$pageTitle = 'Employee Details';

// Validate employee ID
$db = Database::getInstance();
$employeeId = (int)($_GET['id'] ?? 0);

if (!$employeeId) {
    Security::redirect(APP_URL . '/admin/employees.php');
}

// Get employee details
$employee = $db->fetchOne(
    "SELECT e.*, d.name as department_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE e.id = ?",
    [$employeeId],
    'i'
);

if (!$employee) {
    Security::redirect(APP_URL . '/admin/employees.php');
}

// Now include header AFTER all validation is complete
require_once __DIR__ . '/../includes/header.php';

// Get user account info
$user = $db->fetchOne(
    "SELECT id, username, role, is_active FROM users WHERE employee_id = ?",
    [$employeeId],
    'i'
);

// Get recent attendance (last 7 days)
$recentAttendance = $db->select(
    "SELECT date, status, check_in, check_out, work_hours FROM attendance 
     WHERE employee_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
     ORDER BY date DESC",
    [$employeeId],
    'i'
);

// Get leave requests (pending and approved)
$leaveRequests = $db->select(
    "SELECT lr.*, lt.name as leave_type_name
     FROM leave_requests lr
     JOIN leave_types lt ON lr.leave_type_id = lt.id
     WHERE lr.employee_id = ? AND lr.status IN ('pending', 'approved')
     ORDER BY lr.start_date DESC
     LIMIT 5",
    [$employeeId],
    'i'
);

// Get attendance statistics
$stats = $db->fetchOne(
    "SELECT 
        COUNT(CASE WHEN status IN ('present', 'late') THEN 1 END) as present_days,
        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days,
        COUNT(CASE WHEN status = 'late' THEN 1 END) as late_days,
        COUNT(CASE WHEN status = 'half-day' THEN 1 END) as half_days,
        COUNT(CASE WHEN status = 'on-leave' THEN 1 END) as leave_days,
        ROUND(AVG(work_hours), 2) as avg_work_hours,
        COUNT(*) as total_days
     FROM attendance 
     WHERE employee_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
    [$employeeId],
    'i'
);
?>

<div class="container mt-5">
    <div class="row mb-4">
        <div class="col-12">
            <a href="employees.php" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back to Employees
            </a>
        </div>
    </div>

    <!-- Employee Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <img src="<?php echo APP_URL . ($employee['profile_picture'] ? '/assets/uploads/' . $employee['profile_picture'] : '/assets/images/default-avatar.png'); ?>" 
                                 alt="Profile" class="rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                        </div>
                        <div class="col-md-9">
                            <h2 class="mb-3"><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h2>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <strong class="text-muted">Employee Code:</strong><br>
                                    <code><?php echo htmlspecialchars($employee['employee_code']); ?></code>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong class="text-muted">Status:</strong><br>
                                    <?php echo getStatusBadge($employee['status']); ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong class="text-muted">Email:</strong><br>
                                    <a href="mailto:<?php echo htmlspecialchars($employee['email']); ?>"><?php echo htmlspecialchars($employee['email']); ?></a>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong class="text-muted">Phone:</strong><br>
                                    <?php echo htmlspecialchars($employee['phone'] ?? 'N/A'); ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong class="text-muted">Department:</strong><br>
                                    <?php echo htmlspecialchars($employee['department_name'] ?? 'N/A'); ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong class="text-muted">Position:</strong><br>
                                    <?php echo htmlspecialchars($employee['position']); ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong class="text-muted">Join Date:</strong><br>
                                    <?php echo formatDate($employee['join_date']); ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong class="text-muted">Username:</strong><br>
                                    <?php echo $user ? '<code>' . htmlspecialchars($user['username']) . '</code>' : 'N/A'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-5 fw-bold text-success"><?php echo $stats['present_days'] ?? 0; ?></div>
                    <small class="text-muted">Present Days</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-5 fw-bold text-danger"><?php echo $stats['absent_days'] ?? 0; ?></div>
                    <small class="text-muted">Absent Days</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-5 fw-bold text-warning"><?php echo $stats['late_days'] ?? 0; ?></div>
                    <small class="text-muted">Late Days</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-5 fw-bold text-info"><?php echo $stats['leave_days'] ?? 0; ?></div>
                    <small class="text-muted">Leave Days</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Attendance -->
        <div class="col-lg-6 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Recent Attendance (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <?php if ($recentAttendance): ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr class="border-bottom">
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Check-In</th>
                                        <th>Check-Out</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAttendance as $record): ?>
                                    <tr>
                                        <td><?php echo formatDate($record['date']); ?></td>
                                        <td><?php echo getStatusBadge($record['status']); ?></td>
                                        <td><?php echo formatTime($record['check_in'] ?? ''); ?></td>
                                        <td><?php echo formatTime($record['check_out'] ?? ''); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">No attendance records for the last 7 days.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Leave Requests -->
        <div class="col-lg-6 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Recent Leave Requests</h5>
                </div>
                <div class="card-body">
                    <?php if ($leaveRequests): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($leaveRequests as $leave): ?>
                            <div class="list-group-item px-0 py-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong><?php echo htmlspecialchars($leave['leave_type_name']); ?></strong>
                                        <div class="small text-muted">
                                            <?php echo formatDate($leave['start_date']); ?> to <?php echo formatDate($leave['end_date']); ?>
                                        </div>
                                        <?php if ($leave['reason']): ?>
                                        <div class="small text-muted mt-1">
                                            Reason: <?php echo htmlspecialchars($leave['reason']); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge bg-<?php 
                                        echo match($leave['status']) {
                                            'pending' => 'warning',
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            default => 'secondary'
                                        }; 
                                    ?>">
                                        <?php echo ucfirst($leave['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">No pending or approved leave requests.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Button -->
    <div class="row mb-4">
        <div class="col-12">
            <button class="btn btn-primary" onclick="editEmployee(<?php echo $employee['id']; ?>)">
                <i class="fas fa-edit"></i> Edit Employee
            </button>
            <a href="employees.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<!-- Edit Employee Modal (from employees.php) -->
<div class="modal fade" id="editEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="employees.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="employee_id" id="edit_employee_id">
                <div class="modal-body">
                    <?php echo Security::csrfField(); ?>
                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select name="department_id" id="edit_department_id" class="form-select" required>
                            <option value="">Select Department</option>
                            <?php 
                            $departments = $db->select("SELECT id, name FROM departments ORDER BY name");
                            foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Position</label>
                        <input type="text" name="position" id="edit_position" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="terminated">Terminated</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editEmployee(employeeId) {
    fetch('<?php echo APP_URL; ?>/ajax/get_employee.php?id=' + employeeId)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_employee_id').value = data.id;
            document.getElementById('edit_first_name').value = data.first_name;
            document.getElementById('edit_last_name').value = data.last_name;
            document.getElementById('edit_email').value = data.email;
            document.getElementById('edit_phone').value = data.phone;
            document.getElementById('edit_department_id').value = data.department_id;
            document.getElementById('edit_position').value = data.position;
            document.getElementById('edit_status').value = data.status;
            
            new bootstrap.Modal(document.getElementById('editEmployeeModal')).show();
        });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
