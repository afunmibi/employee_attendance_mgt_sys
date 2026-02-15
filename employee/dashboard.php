<?php
/**
 * Employee Dashboard - Enhanced UI/UX
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$employeeId = $_SESSION['employee_id'] ?? null;

// Get employee stats
$today = date('Y-m-d');
$currentMonth = date('Y-m');

$todayStatus = $db->fetchOne(
    "SELECT * FROM attendance WHERE employee_id = ? AND date = ?",
    [$employeeId, $today],
    'is'
);

$monthlyStats = $db->select(
    "SELECT
        COUNT(CASE WHEN status IN ('present', 'late') THEN 1 END) as present_days,
        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days,
        COUNT(CASE WHEN status = 'late' THEN 1 END) as late_days,
        SUM(work_hours) as total_hours
     FROM attendance
     WHERE employee_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?",
    [$employeeId, $currentMonth],
    'is'
)[0] ?? [];

$pendingLeaves = $db->fetchValue(
    "SELECT COUNT(*) FROM leave_requests WHERE employee_id = ? AND status = 'pending'",
    [$employeeId],
    'i'
) ?? 0;

$approvedLeaves = $db->fetchValue(
    "SELECT COUNT(*) FROM leave_requests WHERE employee_id = ? AND status = 'approved'",
    [$employeeId],
    'i'
) ?? 0;

// Get recent attendance
$recentAttendance = $db->select(
    "SELECT * FROM attendance WHERE employee_id = ? ORDER BY date DESC LIMIT 7",
    [$employeeId],
    'i'
) ?? [];

// Get recent leave requests
$recentLeaves = $db->select(
    "SELECT lr.*, lt.name AS leave_type_name
     FROM leave_requests lr
     LEFT JOIN leave_types lt ON lr.leave_type_id = lt.id
     WHERE lr.employee_id = ?
     ORDER BY lr.created_at DESC
     LIMIT 5",
    [$employeeId],
    'i'
) ?? [];
?>

<!-- Welcome Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="card-body text-white p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1">Welcome back, <?php echo $currentUser['first_name']; ?> 👋</h2>
                        <p class="mb-0 opacity-75">Your attendance dashboard - stay on track with your work schedule</p>
                    </div>
                    <div class="text-end">
                        <h4 class="mb-0"><?php echo date('H:i'); ?></h4>
                        <small class="opacity-75"><?php echo date('l, F j'); ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Status Cards -->
<div class="row g-3 mb-4">
    <!-- Today's Status -->
    <div class="col-md-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body text-center">
                <p class="stat-label mb-2">Today's Status</p>
                <?php if ($todayStatus): ?>
                    <?php if ($todayStatus['status'] === 'present'): ?>
                        <div class="stat-icon mx-auto mb-2" style="width: 60px; height: 60px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                        <h5 class="text-success mb-1">Present</h5>
                        <small class="text-muted">Checked in: <?php echo formatTime($todayStatus['check_in']); ?></small>
                    <?php elseif ($todayStatus['status'] === 'late'): ?>
                        <div class="stat-icon mx-auto mb-2" style="width: 60px; height: 60px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                        <h5 class="text-warning mb-1">Late</h5>
                        <small class="text-muted">Checked in: <?php echo formatTime($todayStatus['check_in']); ?></small>
                    <?php elseif ($todayStatus['status'] === 'absent'): ?>
                        <div class="stat-icon mx-auto mb-2" style="width: 60px; height: 60px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-times-circle fa-2x"></i>
                        </div>
                        <h5 class="text-danger mb-1">Absent</h5>
                        <small class="text-muted">Not marked today</small>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="stat-icon mx-auto mb-2" style="width: 60px; height: 60px; background: rgba(107, 114, 128, 0.1); color: #6b7280; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-question-circle fa-2x"></i>
                    </div>
                    <h5 class="text-muted mb-1">Not Marked</h5>
                    <small class="text-muted">Check in now</small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Monthly Present -->
    <div class="col-md-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">Present Days</p>
                <div class="d-flex align-items-end justify-content-between">
                    <div>
                        <h3 class="stat-value mb-0 text-success"><?php echo $monthlyStats['present_days'] ?? 0; ?></h3>
                        <small class="text-muted">This month</small>
                    </div>
                    <div class="stat-icon" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Absent -->
    <div class="col-md-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">Absent Days</p>
                <div class="d-flex align-items-end justify-content-between">
                    <div>
                        <h3 class="stat-value mb-0 text-danger"><?php echo $monthlyStats['absent_days'] ?? 0; ?></h3>
                        <small class="text-muted">This month</small>
                    </div>
                    <div class="stat-icon" style="width: 50px; height: 50px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Leave Balance -->
    <div class="col-md-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm">
            <div class="card-body">
                <p class="stat-label mb-2">Leave Requests</p>
                <div class="d-flex align-items-end justify-content-between">
                    <div>
                        <h3 class="stat-value mb-0" style="color: #f59e0b;">
                            <?php echo $pendingLeaves; ?> 
                            <span class="small text-success ms-1"><?php echo $approvedLeaves; ?></span>
                        </h3>
                        <small class="text-muted">Pending / Approved</small>
                    </div>
                    <div class="stat-icon" style="width: 50px; height: 50px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Row -->
<div class="row g-3 mb-4">
    <!-- Attendance History -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-history text-info me-2"></i>Recent Attendance
                </h6>
                <a href="attendance_history.php" class="text-decoration-none small">View all →</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Work Hours</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentAttendance)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-lg mb-2 d-block"></i>
                                    <small>No attendance records yet</small>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($recentAttendance as $record): ?>
                                <tr>
                                    <td class="ps-3">
                                        <strong><?php echo formatDate($record['date'], 'M d'); ?></strong>
                                        <br><small class="text-muted"><?php echo date('l', strtotime($record['date'])); ?></small>
                                    </td>
                                    <td><small><?php echo $record['check_in'] ? formatTime($record['check_in']) : '-'; ?></small></td>
                                    <td><small><?php echo $record['check_out'] ? formatTime($record['check_out']) : '-'; ?></small></td>
                                    <td><small><?php echo $record['work_hours'] ? number_format($record['work_hours'], 1) . 'h' : '-'; ?></small></td>
                                    <td>
                                        <?php if ($record['status'] === 'present'): ?>
                                            <span class="badge bg-success-light text-success">On Time</span>
                                        <?php elseif ($record['status'] === 'late'): ?>
                                            <span class="badge bg-warning-light text-warning">Late</span>
                                        <?php elseif ($record['status'] === 'absent'): ?>
                                            <span class="badge bg-danger-light text-danger">Absent</span>
                                        <?php elseif ($record['status'] === 'half-day'): ?>
                                            <span class="badge bg-info-light text-info">Half Day</span>
                                        <?php elseif ($record['status'] === 'on-leave'): ?>
                                            <span class="badge bg-purple-light text-purple">Leave</span>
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

    <!-- Leave Requests Summary -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-calendar-plus text-primary me-2"></i>My Leave Requests
                </h6>
                <a href="leave_request.php" class="text-decoration-none small">New →</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($recentLeaves)): ?>
                        <div class="p-3 text-center text-muted">
                            <i class="fas fa-inbox-in text-muted fa-lg mb-2 d-block"></i>
                            <small>No leave requests yet</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentLeaves as $leave): ?>
                        <div class="list-group-item border-0 px-3 py-2" style="background: #fafafa;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 small"><?php echo formatDate($leave['start_date'], 'M d') . ' - ' . formatDate($leave['end_date'], 'M d'); ?></h6>
                                    <small class="text-muted"><?php echo ucfirst($leave['leave_type_name'] ?? 'Leave'); ?></small>
                                </div>
                                <span class="badge <?php 
                                    if ($leave['status'] === 'pending') echo 'bg-warning';
                                    elseif ($leave['status'] === 'approved') echo 'bg-success';
                                    elseif ($leave['status'] === 'rejected') echo 'bg-danger';
                                ?>" style="font-size: 10px;">
                                    <?php echo ucfirst($leave['status']); ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer bg-white border-0">
                <a href="leave_request.php" class="btn btn-primary btn-sm w-100">
                    <i class="fas fa-plus me-1"></i>Request Leave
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
                    <i class="fas fa-lightning-bolt text-warning me-2"></i>Quick Actions
                </h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3 col-sm-6">
                        <a href="checkin.php" class="btn btn-primary w-100 py-3 d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <span class="small">Check In/Out</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="attendance_history.php" class="btn btn-outline-primary w-100 py-3 d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                            <i class="fas fa-calendar-days fa-2x mb-2"></i>
                            <span class="small">View History</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="leave_request.php" class="btn btn-outline-success w-100 py-3 d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                            <i class="fas fa-calendar-check fa-2x mb-2"></i>
                            <span class="small">Request Leave</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <a href="javascript:void(0);" onclick="alert('Profile page coming soon')" class="btn btn-outline-info w-100 py-3 d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                            <i class="fas fa-user fa-3x mb-2"></i>
                            <span class="text-dark">My Profile</span>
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
.bg-info-light { background-color: rgba(59, 130, 246, 0.1); }
.bg-purple-light { background-color: rgba(139, 92, 246, 0.1); }
.text-success-light { color: #10b981; }
.text-warning-light { color: #f59e0b; }
.text-danger-light { color: #ef4444; }
.text-info-light { color: #3b82f6; }
.text-purple { color: #8b5cf6; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
