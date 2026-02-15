<?php
/**
 * Admin Dashboard - Enhanced UI/UX
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();
requireAnyRole(['admin', 'manager']);

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();

// Get summary statistics
$stats = [
    'total_employees' => $db->fetchValue("SELECT COUNT(*) FROM employees WHERE status = 'active'") ?? 0,
    'present_today' => $db->fetchValue("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status IN ('present', 'late')") ?? 0,
    'absent_today' => $db->fetchValue("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status = 'absent'") ?? 0,
    'late_today' => $db->fetchValue("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status = 'late'") ?? 0,
    'leave_pending' => $db->fetchValue("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'") ?? 0,
    'leave_approved' => $db->fetchValue("SELECT COUNT(*) FROM leave_requests WHERE status = 'approved'") ?? 0
];

// Calculate attendance percentage
$attendance_percentage = $stats['total_employees'] > 0 ? round(($stats['present_today'] / $stats['total_employees']) * 100, 1) : 0;

// Get recent attendance
$recentAttendance = $db->select(
    "SELECT a.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, d.name as department_name
     FROM attendance a
     JOIN employees e ON a.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE a.date = CURDATE()
     ORDER BY a.check_in DESC
     LIMIT 8"
) ?? [];

// Get pending leave requests
$pendingLeaves = $db->select(
    "SELECT lr.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, d.name as department_name
     FROM leave_requests lr
     JOIN employees e ON lr.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE lr.status = 'pending'
     ORDER BY lr.created_at DESC
     LIMIT 5"
) ?? [];

// Get department-wise attendance for chart
$deptStats = $db->select(
    "SELECT d.name,
            COUNT(DISTINCT e.id) as total_employees,
            COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) as present,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent
     FROM departments d
     LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'active'
     LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = CURDATE()
     GROUP BY d.id, d.name"
) ?? [];

// Get monthly trend
$monthlyTrend = $db->select(
    "SELECT DATE_FORMAT(date, '%Y-%m-%d') as day,
            COUNT(CASE WHEN status IN ('present', 'late') THEN 1 END) as present,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent
     FROM attendance
     WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY date
     ORDER BY date"
) ?? [];
?>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);">
            <div class="card-body text-white p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1">Welcome back, <?php echo $currentUser['first_name']; ?>!</h2>
                        <p class="mb-0 opacity-75">Here's your attendance summary for today</p>
                    </div>
                    <div class="text-end">
                        <h4 class="mb-0"><?php echo date('H:i'); ?></h4>
                        <small class="opacity-75"><?php echo date('l, F j, Y'); ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Key Statistics -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="stat-label mb-2">Total Employees</p>
                        <h3 class="stat-value mb-0"><?php echo $stats['total_employees']; ?></h3>
                    </div>
                    <div class="stat-icon" style="background: rgba(79, 70, 229, 0.1); color: #4f46e5;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <a href="employees.php" class="text-decoration-none text-primary small">View all →</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="stat-label mb-2">Present Today</p>
                        <h3 class="stat-value mb-0 text-success"><?php echo $stats['present_today']; ?></h3>
                        <small class="text-success"><i class="fas fa-arrow-up"></i> <?php echo $attendance_percentage; ?>%</small>
                    </div>
                    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="stat-label mb-2">Absent Today</p>
                        <h3 class="stat-value mb-0 text-danger"><?php echo $stats['absent_today']; ?></h3>
                        <small class="text-muted">Need action</small>
                    </div>
                    <div class="stat-icon" style="background: rgba(239, 68, 68, 0.1); color: #ef4444;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="stat-label mb-2">Pending Leaves</p>
                        <h3 class="stat-value mb-0 text-warning"><?php echo $stats['leave_pending']; ?></h3>
                        <small class="text-muted">Needs review</small>
                    </div>
                    <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-3 mb-4">
    <!-- Department Chart -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-building text-primary me-2"></i>Department-wise Attendance
                </h6>
                <span class="badge bg-light text-dark small">Today</span>
            </div>
            <div class="card-body">
                <canvas id="deptChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Monthly Trend Chart -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-chart-line text-success me-2"></i>Monthly Trend
                </h6>
                <span class="badge bg-light text-dark small">Last 30 Days</span>
            </div>
            <div class="card-body">
                <canvas id="trendChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Content Section -->
<div class="row g-3 mb-4">
    <!-- Today's Attendance -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-list text-info me-2"></i>Today's Attendance Check-ins
                </h6>
                <a href="mark_attendance.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i>Mark
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Employee</th>
                                <th>Department</th>
                                <th>Check In</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentAttendance)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-lg mb-2 d-block"></i>
                                    No attendance records yet
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($recentAttendance as $record): ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle me-2" style="width: 32px; height: 32px; background: linear-gradient(135deg, #4f46e5, #7c3aed); display: flex; align-items: center; justify-content: center; color: white; font-size: 0.75rem; font-weight: bold;">
                                                <?php echo strtoupper(substr($record['employee_name'], 0, 1)); ?>
                                            </div>
                                            <span class="small fw-500"><?php echo $record['employee_name']; ?></span>
                                        </div>
                                    </td>
                                    <td><small class="text-muted"><?php echo $record['department_name'] ?? 'N/A'; ?></small></td>
                                    <td><small><?php echo $record['check_in'] ? formatTime($record['check_in']) : '-'; ?></small></td>
                                    <td>
                                        <?php if ($record['status'] === 'present'): ?>
                                            <span class="badge bg-success-light text-success">Ontime</span>
                                        <?php elseif ($record['status'] === 'late'): ?>
                                            <span class="badge bg-warning-light text-warning">Late</span>
                                        <?php elseif ($record['status'] === 'absent'): ?>
                                            <span class="badge bg-danger-light text-danger">Absent</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Leave Requests -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-calendar-check text-warning me-2"></i>Pending Leaves
                </h6>
                <a href="leave_management.php" class="text-decoration-none small">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($pendingLeaves)): ?>
                        <div class="p-3 text-center text-muted">
                            <i class="fas fa-check-circle text-success fa-lg mb-2 d-block"></i>
                            <small>All leave requests processed</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingLeaves as $leave): ?>
                        <a href="leave_management.php#leave-<?php echo $leave['id']; ?>" class="list-group-item list-group-item-action border-0 px-3 py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1 small"><?php echo $leave['employee_name']; ?></h6>
                                    <small class="text-muted"><?php echo formatDate($leave['start_date']); ?> to <?php echo formatDate($leave['end_date']); ?></small>
                                </div>
                                <span class="badge bg-warning">Pending</span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer bg-white border-0">
                <a href="leave_management.php" class="btn btn-outline-primary btn-sm w-100">
                    <i class="fas fa-arrow-right me-1"></i>Review All
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-bolt text-warning me-2"></i>Quick Actions
                </h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3 col-sm-6">
                        <a href="mark_attendance.php" class="btn btn-outline-primary w-100 py-3 text-center d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                            <i class="fas fa-clipboard-check fa-2x mb-2"></i>
                            <span class="small">Mark Attendance</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="employees.php?action=add" class="btn btn-outline-success w-100 py-3 text-center d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                            <i class="fas fa-user-plus fa-2x mb-2"></i>
                            <span class="small">Add Employee</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="reports.php" class="btn btn-outline-info w-100 py-3 text-center d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                            <i class="fas fa-file-alt fa-2x mb-2"></i>
                            <span class="small">Generate Reports</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="leave_management.php" class="btn btn-outline-warning w-100 py-3 text-center d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                            <i class="fas fa-calendar-check fa-2x mb-2"></i>
                            <span class="small">Manage Leaves</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.bg-success-light { background-color: rgba(16, 185, 129, 0.1); }
.bg-warning-light { background-color: rgba(245, 158, 11, 0.1); }
.bg-danger-light { background-color: rgba(239, 68, 68, 0.1); }
.text-success-light { color: #10b981; }
.text-warning-light { color: #f59e0b; }
.text-danger-light { color: #ef4444; }
</style>

<script>
// Department Chart
const deptCtx = document.getElementById('deptChart');
if (deptCtx) {
    new Chart(deptCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_column($deptStats, 'name') ?: []); ?>,
            datasets: [
                {
                    label: 'Present',
                    data: <?php echo json_encode(array_column($deptStats, 'present') ?: []); ?>,
                    backgroundColor: 'rgba(16, 185, 129, 0.8)',
                    borderColor: 'rgba(16, 185, 129, 1)',
                    borderWidth: 0,
                    borderRadius: 4
                },
                {
                    label: 'Absent',
                    data: <?php echo json_encode(array_column($deptStats, 'absent') ?: []); ?>,
                    backgroundColor: 'rgba(239, 68, 68, 0.8)',
                    borderColor: 'rgba(239, 68, 68, 1)',
                    borderWidth: 0,
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        font: {
                            size: 12
                        }
                    }
                }
            }
        }
    });
}

// Monthly Trend Chart
const trendCtx = document.getElementById('trendChart');
if (trendCtx) {
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($monthlyTrend, 'day') ?: []); ?>,
            datasets: [
                {
                    label: 'Present',
                    data: <?php echo json_encode(array_column($monthlyTrend, 'present') ?: []); ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#10b981'
                },
                {
                    label: 'Absent',
                    data: <?php echo json_encode(array_column($monthlyTrend, 'absent') ?: []); ?>,
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.4,
                    fill: false,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#ef4444'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        font: {
                            size: 12
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Real-time updates
function updateDashboard() {
    fetch('<?php echo APP_URL; ?>/ajax/dashboard_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data) {
                document.querySelectorAll('[data-stat]').forEach(el => {
                    const stat = el.dataset.stat;
                    if (data[stat] !== undefined) {
                        el.textContent = data[stat];
                    }
                });
            }
        })
        .catch(error => console.error('Error updating dashboard:', error));
}

// Update every 30 seconds
setInterval(updateDashboard, 30000);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
